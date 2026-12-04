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
const addon={id:'x',name:'Zusatz',calculator:true,role:'addon',priceCents:2500,showPrice:true,priceMode:'quantity',billingMode:'unit',quantity:{min:2,max:5,defaultQuantity:3,customerSelectable:true,unit:'Stück'},includes:[],requires:[['base','a']],requiresAny:[],excludes:[]};
const locked={...addon,id:'locked',quantity:{min:1,max:null,defaultQuantity:8,customerSelectable:false,unit:'Artikel'}};
const data={services:[{id:'base',name:'Basisleistung',cycle:'Einmalig',packages:[base,{...base,id:'private',calculator:false}]},{id:'incl',name:'Inklusiv',cycle:'Einmalig',packages:[included]},{id:'extra',name:'Erweiterung',cycle:'Monatlich',packages:[addon]},{id:'locked',name:'Interne Menge',cycle:'Einmalig',packages:[locked]}]};
const items=flatten(data),idx=indexOf(items),sel=new Map([[key('base','a'),1],[key('extra','x'),3]]);
globalThis.results={priceLabels:[priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}}),priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:''}}),priceLabel({priceCents:9500,priceMode:'from',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}})],length:items.length,valid:validateSelection(sel,idx),included:[...includedKeys(sel,idx)],withoutBase:validateSelection(new Map([[key('extra','x'),3]]),idx),badQuantity:validateSelection(new Map([[key('base','a'),1],[key('extra','x'),6]]),idx),visible:canShowAddon(items[2],sel,idx),hidden:canShowAddon(items[2],new Map(),idx),request:requestItems(sel,idx),lockedValid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),8]]),idx),lockedInvalid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),3]]),idx),defaultLocked:defaultPackageQuantity(items.find(p=>p.id==='locked')),totals:quoteTotals({lines:[{cycle:'Einmalig',priceCents:10000,priceMode:'from'},{cycle:'Einmalig',priceCents:null,priceMode:'request'},{cycle:'Monatlich',priceCents:7500,priceMode:'fixed'}],knownSubtotalCents:{Einmalig:10000,Monatlich:7500,Jährlich:0}})};
`,ctx);
const r=JSON.parse(JSON.stringify(ctx.results));
assert.ok(r.priceLabels[0].includes('/ Artikel'));assert.ok(r.priceLabels[1].includes('/ Einheit'));assert.ok(r.priceLabels[2].includes('ab ')&&r.priceLabels[2].includes('/ Artikel'));assert.equal(r.length,4);assert.deepEqual(r.valid,[]);assert.deepEqual(r.included,['["incl","i"]']);assert.ok(r.withoutBase.length>0);assert.ok(r.badQuantity.length>0);assert.equal(r.visible,true);assert.equal(r.hidden,false);assert.deepEqual(r.request,[{serviceId:'base',packageId:'a',quantity:1},{serviceId:'extra',packageId:'x',quantity:3}]);assert.deepEqual(r.lockedValid,[]);assert.ok(r.lockedInvalid.length>0);assert.equal(r.defaultLocked,8);assert.match(r.totals[0].label,/Bekannt: ab.*offen/);assert.match(r.totals[1].label,/75,00/);
new vm.Script(code);assert.match(page,/noindex,follow/);assert.doesNotMatch(page,/innerHTML\s*=/);console.log('Configurator selection, dependencies, included modules, quantities, hidden packages, price display and JS syntax passed.');

const pdfSource=code.slice(code.indexOf('function buildPdf(q,customer={})'),code.indexOf('function downloadPdf(bytes)'));
const sampleIndex=new Map([
 ['["web","plus"]',{serviceName:'Webdesign',description:'Professionelle Unternehmenswebsite mit klarer Nutzerführung.',features:['Responsive Gestaltung','SEO-Grundoptimierung','Kontaktformular']}],
 ['["seo","article"]',{serviceName:'SEO & Content',description:'Redaktionell geprüfter SEO-Artikel.',features:['Keyword-Zuordnung','Meta-Daten','Interne Verlinkung']}]
]);
const sampleQuote={version:'2026-12-05-A',complete:false,lowerBound:true,knownSubtotalCents:{Einmalig:149000,Monatlich:0,Jährlich:0},lines:[
 {serviceId:'web',packageId:'plus',name:'Webdesign Plus',quantity:1,unit:'',cycle:'Einmalig',included:false,priceCents:149000,priceMode:'fixed'},
 {serviceId:'seo',packageId:'article',name:'SEO-Artikel',quantity:1,unit:'Artikel',cycle:'Monatlich',included:false,priceCents:null,priceMode:'request'}
]};
const pdfContext=vm.createContext({
 Uint8Array,Intl,Date,index:sampleIndex,key:(a,b)=>JSON.stringify([a,b]),
 money:n=>new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(n/100),
 quoteTotals:q=>[{cycle:'Einmalig',label:'1.490,00 €'},{cycle:'Monatlich',label:'Auf Anfrage'}]
});
vm.runInContext(pdfSource+'\nglobalThis.pdf=buildPdf('+JSON.stringify(sampleQuote)+','+JSON.stringify({name:'Max Mustermann',company:'Muster GmbH',email:'max@example.de'})+');',pdfContext);
const pdf=Buffer.from(pdfContext.pdf).toString('latin1');
assert.ok(pdf.startsWith('%PDF-1.4'));
assert.ok(pdf.includes('CreAid'));
assert.ok(pdf.includes('Erste Hilfe für Ihre Marke'));
assert.ok(pdf.includes('1.490,00'));
assert.ok(pdf.includes('AUF ANFRAGE'));
assert.ok(pdf.includes('Muster GmbH'));
assert.ok(pdf.includes('max@example.de'));
assert.ok(pdf.includes('SEO-Grundoptimierung'));
assert.ok(pdf.includes('keine Bestellung'));
const start=Number(pdf.match(/startxref\n(\d+)/)[1]);assert.equal(pdf.slice(start,start+4),'xref');
const manyQuote={...sampleQuote,complete:true,lowerBound:false,lines:Array.from({length:24},(_,i)=>({serviceId:'web',packageId:'plus',name:'Webdesign Plus Leistungsposition '+(i+1),quantity:1,unit:'',cycle:'Einmalig',included:false,priceCents:10000,priceMode:'fixed'}))};
vm.runInContext('globalThis.multi=buildPdf('+JSON.stringify(manyQuote)+',{});',pdfContext);
const multi=Buffer.from(pdfContext.multi).toString('latin1');
assert.ok((multi.match(/\/Type \/Page /g)||[]).length>1,'Long selections must paginate.');
assert.match(page,/\/api\/contact\.php/);
console.log('Branded PDF content, customer details, pricing labels, xref and multi-page pagination checked.');
