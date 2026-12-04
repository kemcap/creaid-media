import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';
const page=readFileSync('backend/pricing-manager/configurator.html','utf8');
const code=page.split('<script>')[1].split('</script>')[0];
const pure=code.split('// Pure selection helpers above')[0];
const ctx=vm.createContext({Intl,Map,Set});
vm.runInContext(pure+String.raw`
const base={id:'a',name:'Basis',calculator:true,role:'base',priceCents:10000,showPrice:true,priceMode:'fixed',includes:[['incl','i']],requires:[],requiresAny:[],excludes:[]};
const included={id:'i',name:'Enthalten',calculator:true,role:'base',priceCents:3000,showPrice:true,priceMode:'fixed',includes:[],requires:[],requiresAny:[],excludes:[]};
const addon={id:'x',name:'Zusatz',calculator:true,role:'addon',priceCents:2500,showPrice:true,priceMode:'quantity',quantity:{min:2,max:5,unit:'Stück'},includes:[],requires:[['base','a']],requiresAny:[],excludes:[]};
const data={services:[{id:'base',name:'Basisleistung',cycle:'Einmalig',packages:[base,{...base,id:'private',calculator:false}]},{id:'incl',name:'Inklusiv',cycle:'Einmalig',packages:[included]},{id:'extra',name:'Erweiterung',cycle:'Monatlich',packages:[addon]}]};
const items=flatten(data),idx=indexOf(items),sel=new Map([[key('base','a'),1],[key('extra','x'),3]]);
globalThis.results={priceLabels:[priceLabel({priceCents:9500,priceMode:'quantity',showPrice:true,quantity:{unit:'Artikel'}}),priceLabel({priceCents:9500,priceMode:'quantity',showPrice:true,quantity:{unit:''}})],length:items.length,valid:validateSelection(sel,idx),included:[...includedKeys(sel,idx)],withoutBase:validateSelection(new Map([[key('extra','x'),3]]),idx),badQuantity:validateSelection(new Map([[key('base','a'),1],[key('extra','x'),6]]),idx),visible:canShowAddon(items[2],sel,idx),hidden:canShowAddon(items[2],new Map(),idx),request:requestItems(sel,idx),totals:quoteTotals({lines:[{cycle:'Einmalig',priceCents:10000,priceMode:'from'},{cycle:'Einmalig',priceCents:null,priceMode:'request'},{cycle:'Monatlich',priceCents:7500,priceMode:'fixed'}],knownSubtotalCents:{Einmalig:10000,Monatlich:7500,Jährlich:0}})};
`,ctx);
const r=JSON.parse(JSON.stringify(ctx.results));
assert.ok(r.priceLabels[0].includes('/ Artikel'));assert.ok(r.priceLabels[1].includes('/ Einheit'));assert.equal(r.length,3);assert.deepEqual(r.valid,[]);assert.deepEqual(r.included,['["incl","i"]']);assert.ok(r.withoutBase.length>0);assert.ok(r.badQuantity.length>0);assert.equal(r.visible,true);assert.equal(r.hidden,false);assert.deepEqual(r.request,[{serviceId:'base',packageId:'a',quantity:1},{serviceId:'extra',packageId:'x',quantity:3}]);assert.match(r.totals[0].label,/Bekannt: ab.*offen/);assert.match(r.totals[1].label,/75,00/);
new vm.Script(code);assert.match(page,/noindex,follow/);assert.doesNotMatch(page,/innerHTML\s*=/);console.log('Configurator selection, dependencies, included modules, quantities, hidden packages, price display and JS syntax passed.');

const pdfSource=code.slice(code.indexOf('function buildPdf(q)'),code.indexOf('function downloadPdf(bytes)'));
const pdfContext=vm.createContext({Uint8Array,quoteText:()=> 'Unverbindliche Kalkulation\nWebdesign (Plus) – 1.490,00 €\nAuf Anfrage'});
vm.runInContext(pdfSource+'\nglobalThis.pdf=buildPdf({});',pdfContext);
const pdf=Buffer.from(pdfContext.pdf).toString('latin1');
assert.ok(pdf.startsWith('%PDF-1.4'));
assert.ok(pdf.includes('1.490,00'));
assert.ok(pdf.includes('Auf Anfrage'));
const start=Number(pdf.match(/startxref\n(\d+)/)[1]);assert.equal(pdf.slice(start,start+4),'xref');
assert.match(page,/\/api\/contact\.php/);
console.log('PDF structure and contact submission integration checked.');
