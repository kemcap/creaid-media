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
const discountData={version:'discount-test',discounts:{combination:[0,4,5,6,7,8],seoSocial:4,volume:[0,2,4],halfYear:10,year:20},services:[
{id:'web',name:'Webdesign',cycle:'Einmalig',main:true,combo:true,volume:false,advance:false,packages:[{id:'p0',name:'Kompakt',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:null}]},
{id:'seo',name:'SEO & GEO',cycle:'Monatlich',main:true,combo:true,volume:true,advance:true,packages:[{id:'p0',name:'Kompakt',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:0},{id:'p1',name:'Plus',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:1},{id:'p2',name:'Premium',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:2}]},
{id:'social',name:'Social Media',cycle:'Monatlich',main:true,combo:true,volume:true,advance:true,packages:[{id:'p0',name:'Kompakt',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:0},{id:'p1',name:'Plus',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:1},{id:'p2',name:'Premium',calculator:true,role:'base',priceCents:10000,priceMode:'fixed',showPrice:true,includes:[],volumeTier:2}]}
]};
const discountItems=flatten(discountData),discountIndex=indexOf(discountItems),discountSelection=new Map([[key('web','p0'),1],[key('seo','p2'),1],[key('social','p1'),1]]);
const monthlyPreview=previewQuote(discountData,discountSelection,discountIndex,'monthly'),halfPreview=previewQuote(discountData,discountSelection,discountIndex,'halfYear'),yearPreview=previewQuote(discountData,discountSelection,discountIndex,'year');
globalThis.results={priceLabels:[priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}}),priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:''}}),priceLabel({priceCents:9500,priceMode:'from',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}})],length:items.length,valid:validateSelection(sel,idx),included:[...includedKeys(sel,idx)],withoutBase:validateSelection(new Map([[key('extra','x'),3]]),idx),badQuantity:validateSelection(new Map([[key('base','a'),1],[key('extra','x'),6]]),idx),visible:canShowAddon(items[2],sel,idx),hidden:canShowAddon(items[2],new Map(),idx),request:requestItems(sel,idx),lockedValid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),8]]),idx),lockedInvalid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),3]]),idx),defaultLocked:defaultPackageQuantity(items.find(p=>p.id==='locked')),totals:quoteTotals({totals:{oneTimeCents:10000,prepaidCents:0,monthlyRemainderCents:7500,yearlyCents:0,dueNowCents:17500},payment:{label:'Monatlich',months:1}}),discounts:{monthlyDue:monthlyPreview.totals.dueNowCents,monthlySavings:monthlyPreview.totals.savingsCents,halfDue:halfPreview.totals.dueNowCents,halfSavings:halfPreview.totals.savingsCents,yearDue:yearPreview.totals.dueNowCents,yearSavings:yearPreview.totals.savingsCents,volumeRate:packageVolumeRate(discountIndex.get(key('seo','p2')),discountData),advance:discountIndex.get(key('seo','p2')).advance}};
`,ctx);
const r=JSON.parse(JSON.stringify(ctx.results));
assert.ok(r.priceLabels[0].includes('/ Artikel'));assert.ok(r.priceLabels[1].includes('/ Einheit'));assert.ok(r.priceLabels[2].includes('ab ')&&r.priceLabels[2].includes('/ Artikel'));assert.equal(r.length,4);assert.deepEqual(r.valid,[]);assert.deepEqual(r.included,['["incl","i"]']);assert.ok(r.withoutBase.length>0);assert.ok(r.badQuantity.length>0);assert.equal(r.visible,true);assert.equal(r.hidden,false);assert.deepEqual(r.request,[{serviceId:'base',packageId:'a',quantity:1},{serviceId:'extra',packageId:'x',quantity:3}]);assert.deepEqual(r.lockedValid,[]);assert.ok(r.lockedInvalid.length>0);assert.equal(r.defaultLocked,8);assert.match(r.totals[0].label,/100,00/);assert.match(r.totals[1].label,/75,00/);assert.match(r.totals[2].label,/175,00/);assert.deepEqual(r.discounts,{monthlyDue:27100,monthlySavings:2900,halfDue:104540,halfSavings:25460,yearDue:178460,yearSavings:71540,volumeRate:4,advance:true});
new vm.Script(code);assert.match(page,/noindex,follow/);assert.doesNotMatch(page,/innerHTML\s*=/);assert.match(page,/function renderPaymentOptions/);assert.match(page,/Live-Vorschau/);assert.match(page,/Zahlungsweise/);console.log('Configurator selection, dependencies, included modules, quantities, live preview, discounts, payment terms and JS syntax passed.');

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
