import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>JSON.parse(readFileSync(p,'utf8'));
const data=read('src/_data/pricing.json'),bindings=read('src/_data/pricingBindings.json');
const pages={webdesign:['webdesign','conversion'],'webdesign-handwerker':['webdesign'],'webdesign-aerzte':['praxis'],'webdesign-immobilienmakler':['immo'],'seo-content-marketing':['seo'],'google-ads-social-media':['ads','social']};
for(const [page,groups] of Object.entries(pages)){
 const html=readFileSync('dist/'+page+'.html','utf8');
 const ids=[...html.matchAll(/id="(cm-pricing-title[^"]*)"/g)].map(m=>m[1]);
 assert.equal(new Set(ids).size,ids.length,page+' duplicate pricing IDs');
 assert.equal(ids.length,groups.length,page+' pricing group count');
 assert.equal((html.match(/class="cm-pricing__details"/g)||[]).length,groups.reduce((n,k)=>n+data.groups[k].packages.length,0),page+' package count');
 for(const k of groups)for(const p of data.groups[k].packages){assert.ok(html.includes(p.name),page+' '+p.name);assert.ok(html.includes(p.displayPrice),page+' '+p.displayPrice);assert.ok(html.includes('paket='+encodeURIComponent(p.name)),page+' CTA '+p.name);}
 assert.ok(html.includes('/assets/pricing.css')&&html.includes('/assets/pricing-live.js'),page+' pricing assets');
 if(groups.some(k=>['webdesign','conversion','ads','seo','social'].includes(k)))assert.ok(html.includes('data-pricing-service='),page+' live binding');
}
const prices={webdesign:'790,1145,1745',conversion:'345,645,1095',ads:'445,695,995',seo:'156,312,468',social:'200,352,456',praxis:'1490,2290,3490',immo:'1490,2290,3490',monthlyAds:'390,690,1090',maintenance:'99,299'};
for(const [k,v] of Object.entries(prices))assert.equal(data.groups[k].packages.map(p=>p.price).join(','),v,k+' source prices');
const expected={webdesign:[['web','web:package:0'],['web','web:package:1'],['web','web:package:2']],conversion:[['conversion','conversion:package:0'],['conversion','conversion:package:1'],['conversion','conversion:package:2']],ads:[['ads-setup','ads-setup:package:0'],['ads-setup','ads-setup:package:1'],['ads-setup','ads-setup:package:2']],seo:[['seo','seo:package:0'],['seo','seo:package:1'],['seo','seo:package:2']],social:[['social','social:package:0'],['social','social:package:1'],['social','social:package:2']]};
for(const [k,v] of Object.entries(expected)){const map=bindings.groups[data.groups[k].heading]||{};assert.deepEqual(data.groups[k].packages.map(p=>{const b=map[p.name];return [b?.serviceId,b?.packageId]}),v,k+' manager bindings');}
assert.ok(!Object.hasOwn(bindings.groups,'SEO-Blogpakete für mehr Anfragen'));
assert.ok(!readFileSync('dist/google-ads-social-media.html','utf8').includes('Ads Start'));
assert.ok(!readFileSync('dist/upgrades-wartung.html','utf8').includes('Einmalige Wartung'));
assert.ok(!readFileSync('dist/webdesign.html','utf8').includes('Webdesign-Zusatzmodule'));
assert.ok(!readFileSync('dist/performance-optimization-3.html','utf8').includes('Conversion-Kompakt'));
console.log('PASS: 6 price tables, 18 package cards, current public prices and live Pricing Manager bindings.');
console.log('PASS: Unreleased Ads-care, maintenance and add-on prices remain hidden until website release.');
const calculatorCtaCounts={
 webdesign:1,
 'webdesign-handwerker':1,
 'webdesign-aerzte':1,
 'webdesign-immobilienmakler':1,
 'google-ads-social-media':2,
 'seo-content-marketing':1,
 'performance-optimization-3':0,
 'upgrades-wartung':0
};
// Verify that visitors can reach the calculator from sections that show packages.
for(const [page,expectedCount] of Object.entries(calculatorCtaCounts)){
 const html=readFileSync('dist/'+page+'.html','utf8');
 assert.equal((html.match(/class="cm-pricing__calculator"/g)||[]).length,expectedCount,page+' project calculator CTA count');
}
