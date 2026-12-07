import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const page=readFileSync('backend/pricing-manager/configurator.html','utf8');
const code=page.split('<script>')[1].split('</script>')[0];
const pure=code.split('// Pure selection helpers above')[0];
const ctx=vm.createContext({Intl,Map,Set,Math,Object});
vm.runInContext(pure+String.raw`
const base={id:'a',name:'Basis',calculator:true,role:'base',priceCents:10000,showPrice:true,priceMode:'fixed',billingMode:'flat',includes:[['incl','i']],requires:[],requiresAny:[],excludes:[]};
const second={...base,id:'b',name:'Zweite Hauptleistung',priceCents:20000,includes:[]};
const included={id:'i',name:'Enthalten',calculator:true,role:'base',priceCents:3000,showPrice:true,priceMode:'fixed',billingMode:'flat',includes:[],requires:[],requiresAny:[],excludes:[]};
const addon={id:'x',name:'Zusatz',calculator:true,role:'addon',priceCents:2500,showPrice:true,priceMode:'quantity',billingMode:'unit',quantity:{min:2,max:5,defaultQuantity:3,customerSelectable:true,unit:'Stück'},includes:[],requires:[['base','a']],requiresAny:[],excludes:[]};
const locked={...addon,id:'locked',quantity:{min:1,max:null,defaultQuantity:8,customerSelectable:false,unit:'Artikel'}};
const catalog={version:'test-v1',discounts:{packageBooking:{combination:[0,4,5,6,7,8]}},services:[
 {id:'base',name:'Basisleistung',cycle:'Einmalig',main:true,combo:true,packages:[base]},
 {id:'base2',name:'Zweite Hauptleistung',cycle:'Einmalig',main:true,combo:true,packages:[second]},
 {id:'incl',name:'Inklusiv',cycle:'Einmalig',main:false,combo:false,packages:[included]},
 {id:'extra',name:'Erweiterung',cycle:'Monatlich',main:false,combo:false,packages:[addon]},
 {id:'locked',name:'Interne Menge',cycle:'Einmalig',main:false,combo:false,packages:[locked]}
]};
const items=flatten(catalog),idx=indexOf(items);
const selected=new Map([[key('base','a'),1],[key('base2','b'),1],[key('extra','x'),3]]);
const preview=previewQuote(selected,idx,catalog);
const one=previewQuote(new Map([[key('base','a'),1]]),idx,catalog);
const recurring={...base,includes:[],priceCents:20000,volumeTier:2};
const extended={...catalog,discounts:{...catalog.discounts,additional:{volume:[0,2,4],seoSocial:4,halfYear:10,year:20}},services:[
 ...catalog.services,
 {id:'seo',name:'SEO',cycle:'Monatlich',advance:true,packages:[recurring]},
 {id:'social',name:'Social',cycle:'Monatlich',advance:false,packages:[{...recurring,priceCents:10000,volumeTier:1}]}
]};
const extIndex=indexOf(flatten(extended));
const extItems=new Map([...selected,[key('seo','a'),1],[key('social','a'),1]]);
const half=previewQuote(extItems,extIndex,extended,'halfYear');
const annual=previewQuote(extItems,extIndex,extended,'year');
const monthly=previewQuote(extItems,extIndex,extended);
globalThis.results={
 priceLabels:[
  priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}}),
  priceLabel({priceCents:9500,priceMode:'quantity',billingMode:'unit',showPrice:true,quantity:{unit:''}}),
  priceLabel({priceCents:9500,priceMode:'from',billingMode:'unit',showPrice:true,quantity:{unit:'Artikel'}})
 ],
 unitInfo:[
  averageUnitInfo({serviceId:'seo',serviceName:'SEO & GEO',priceCents:15600,priceMode:'fixed',billingMode:'flat',showPrice:true,features:['4 Blogartikel pro Monat']}),
  averageUnitInfo({serviceId:'social',serviceName:'Social Media',priceCents:35200,priceMode:'fixed',billingMode:'flat',showPrice:true,features:['8 Posts und 8 Stories pro Monat','Reporting']}),
  averageUnitInfo({serviceId:'social',serviceName:'Social Media',priceCents:45600,priceMode:'fixed',billingMode:'flat',showPrice:true,features:['12 Posts und 12 Stories pro Monat','2 Reels aus bereitgestelltem Material']})
 ],
 length:items.length,valid:validateSelection(selected,idx),included:[...includedKeys(selected,idx)],
 withoutBase:validateSelection(new Map([[key('extra','x'),3]]),idx),
 badQuantity:validateSelection(new Map([[key('base','a'),1],[key('extra','x'),6]]),idx),
 visible:canShowAddon(items[3],selected,idx),hidden:canShowAddon(items[3],new Map(),idx),
 request:requestItems(selected,idx),
 lockedValid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),8]]),idx),
 lockedInvalid:validateSelection(new Map([[key('base','a'),1],[key('locked','locked'),3]]),idx),
 defaultLocked:defaultPackageQuantity(items.find(p=>p.id==='locked')),
 totals:quoteTotals({lines:[{cycle:'Einmalig',priceCents:9600,priceMode:'from'},{cycle:'Einmalig',priceCents:null,priceMode:'request'},{cycle:'Monatlich',priceCents:7500,priceMode:'fixed'}],knownSubtotalCents:{Einmalig:9600,Monatlich:7500,Jährlich:0}}),
 preview,one,monthly,half,annual,halfTotals:quoteTotals(half),
 canPrepay:canPrepay(extItems,extIndex,extended),
 unavailablePrepay:canPrepay(extItems,extIndex,{...extended,discounts:null})
};
`,ctx);
const r=JSON.parse(JSON.stringify(ctx.results));
assert.ok(r.priceLabels[0].includes('/ Artikel'));
assert.ok(r.priceLabels[1].includes('/ Einheit'));
assert.ok(r.priceLabels[2].includes('ab ')&&r.priceLabels[2].includes('/ Artikel'));
assert.ok(r.unitInfo[0].label.includes('39,00')&&r.unitInfo[0].label.includes('Blogartikel'));
assert.ok(r.unitInfo[1].label.includes('22,00')&&r.unitInfo[1].label.includes('Post/Story'));
assert.ok(r.unitInfo[2].label.includes('19,00')&&r.unitInfo[2].extras[0].includes('2 Reels'));
assert.equal(r.length,5);
assert.deepEqual(r.valid,[]);
assert.deepEqual(r.included,['["incl","i"]']);
assert.ok(r.withoutBase.length>0);
assert.ok(r.badQuantity.length>0);
assert.equal(r.visible,true);
assert.equal(r.hidden,false);
assert.deepEqual(r.request,[{serviceId:'base',packageId:'a',quantity:1},{serviceId:'base2',packageId:'b',quantity:1},{serviceId:'extra',packageId:'x',quantity:3}]);
assert.deepEqual(r.lockedValid,[]);
assert.ok(r.lockedInvalid.length>0);
assert.equal(r.defaultLocked,8);
assert.match(r.totals[0].label,/Bekannt: ab.*offen/);
assert.match(r.totals[1].label,/75,00/);
assert.equal(r.preview.packageBooking.eligibleCount,2);
assert.equal(r.preview.packageBooking.rate,4);
assert.equal(r.preview.packageBooking.savingsCents,1200);
assert.equal(r.preview.grossSubtotalCents.Einmalig,30000);
assert.equal(r.preview.knownSubtotalCents.Einmalig,28800);
assert.equal(r.preview.knownSubtotalCents.Monatlich,7500);
assert.equal(r.preview.discountCents.Einmalig,1200);
assert.equal(r.preview.lines.find(x=>x.serviceId==='extra').discountCents,0);
assert.equal(r.one.packageBooking.rate,0);
assert.equal(r.one.packageBooking.nextRate,4);
assert.equal(r.one.discountsApplied,false);
assert.equal(r.monthly.knownSubtotalCents.Monatlich,35300);
assert.equal(r.half.knownSubtotalCents.Einmalig,28800);
assert.equal(r.half.knownSubtotalCents.Monatlich,16900);
assert.deepEqual(r.half.lines.find(l=>l.serviceId==='seo').discountParts.map(d=>[d.type,d.amountCents]),[
 ['volume',4800],['seoSocial',4800],['prepayment',11040]
]);
assert.equal(r.half.lines.find(l=>l.serviceId==='seo').priceCents,99360);
assert.equal(r.annual.lines.find(l=>l.serviceId==='seo').priceCents,176640);
assert.equal(r.half.packageBooking.savingsCents,1200);
assert.equal(r.halfTotals.find(t=>t.cycle==='Halbjährliche Vorauszahlung')?.label,moneyForTest(99360));
assert.equal(r.canPrepay,true);
assert.equal(r.unavailablePrepay,false);
new vm.Script(code);
assert.match(page,/noindex,follow/);
assert.doesNotMatch(page,/innerHTML\s*=/);
assert.match(page,/function previewQuote/);
assert.match(page,/Paketbuchungsrabatt/);
assert.match(page,/brand-logo/);
assert.match(page,/\/assets\/signatur\/logo-wordmark\.png/);
assert.match(page,/Paketbuchungsrabatt bei Kombination/);
assert.match(page,/\/assets\/creaid-media-logo\.webp/);
assert.match(page,/font-family:Ubuntu/);
assert.match(page,/window\.print\(\)/);
assert.match(page,/PDF erstellen \/ speichern/);
assert.doesNotMatch(page,/function buildPdf/);
assert.doesNotMatch(page,/function downloadPdf/);
assert.match(page,/unitMode\(p\)\)metaParts\.push/);
console.log('Configurator dependencies, quantities, instant totals, approved discounts, payment intervals, Ubuntu print layout and JavaScript syntax passed.');
function moneyForTest(cents){return new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(cents/100);}
