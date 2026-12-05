import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const data=JSON.parse(readFileSync('src/_data/pricing.json','utf8'));
const bindingData=JSON.parse(readFileSync('src/_data/pricingBindings.json','utf8'));
const pages={webdesign:['webdesign','seo'],'webdesign-handwerker':['seo'],'webdesign-aerzte':['praxis'],'webdesign-immobilienmakler':['immo'],'google-ads-social-media':['ads','monthlyAds'],'performance-optimization-3':['conversion'],'upgrades-wartung':['maintenance']};
for(const [page,keys] of Object.entries(pages)){
 const html=readFileSync('dist/'+page+'.html','utf8');
 const ids=[...html.matchAll(/id="(cm-pricing-title[^"]*)"/g)].map(m=>m[1]);
 assert.equal(new Set(ids).size,ids.length,page+' duplicate pricing ID');
 assert.equal(ids.length,keys.length+(page==='webdesign'?1:0),page+' heading count');
 assert.equal((html.match(/class="cm-pricing__details"/g)||[]).length,keys.reduce((n,k)=>n+data.groups[k].packages.length,0),page);
 for(const k of keys)for(const p of data.groups[k].packages){assert.ok(html.includes(p.name),page+' '+p.name);assert.ok(html.includes(p.displayPrice),page+' '+p.displayPrice);assert.ok(html.includes('paket='+encodeURIComponent(p.name)),page+' CTA');}
 assert.ok(html.includes('/assets/pricing.css'));
 if(page==='webdesign'){assert.equal((html.match(/class="cm-pricing__module"/g)||[]).length,11);for(const g of data.modules)for(const m of g.items){assert.ok(html.includes('paket='+encodeURIComponent(m.name)));assert.ok(html.includes(m.displayPrice));}}
}
const amounts={seo:'199,349,649',praxis:'1490,2290,3490',immo:'1490,2290,3490',webdesign:'1490,2290,3490',conversion:'690,1290,2190',ads:'890,1390,1990',monthlyAds:'390,690,1090',maintenance:'99,299'};
for(const [key,expected] of Object.entries(amounts))assert.equal(data.groups[key].packages.map(x=>x.price).join(','),expected);
assert.equal(data.modules.flatMap(g=>g.items).map(m=>m.price).join(','),'79,79,129,99,149,99,149,149,199,39,');

const expectedBindings={
 webdesign:[['web','web:package:0'],['web','web:package:1'],['web','web:package:2']],
 conversion:[['conversion','conversion:package:0'],['conversion','conversion:package:1'],['conversion','conversion:package:2']],
 ads:[['ads-setup','ads-setup:package:0'],['ads-setup','ads-setup:package:1'],['ads-setup','ads-setup:package:2']],
 monthlyAds:[['ads-care','ads-care:package:0'],['ads-care','ads-care:package:1'],['ads-care','ads-care:package:2']],
 maintenance:[['maintenance','maintenance:package:0'],['maintenance-year','maintenance-year:package:0']]
};
for(const [group,expected] of Object.entries(expectedBindings)){
 const groupMap=bindingData.groups[data.groups[group].heading]||{};
 assert.deepEqual(data.groups[group].packages.map(p=>{const b=groupMap[p.name];return [b?.serviceId,b?.packageId]}),expected,group+' Pricing Manager bindings');
}
assert.ok(!bindingData.groups['SEO-Blogpakete für mehr Anfragen'],'SEO blog packages must remain unmapped until package scope is confirmed');
const moduleBindings={
 'WhatsApp-Button mit Direktverlinkung':['whatsapp','whatsapp:package:0'],
 'Hinweis-Popup':['popup','popup:package:0'],
 'Öffnungszeiten-/Verfügbarkeitsmodul':['hours','hours:package:0'],
 'Google Maps-Einbindung':['maps','maps:package:0'],
 'Google Business Profil-Einrichtung':['gbp','gbp:package:0'],
 'FAQ-Bereich':['faq','faq:package:0'],
 'Teamseite (allgemein)':['team','team:package:0'],
 'Teamseite-Upgrade auf Einzelprofile':['team-upgrade','team-upgrade:package:0'],
 'Blogbereich':['blog-setup','blog-setup:package:0'],
 'Blog-Erweiterung':['blog-extra','blog-extra:package:0'],
 'Mehrsprachigkeit':['languages','languages:package:0']
};
const modules=new Map(data.modules.flatMap(g=>g.items.map(m=>[m.name,m])));
for(const [name,[serviceId,packageId]] of Object.entries(moduleBindings)){
 const b=bindingData.modules[name];
 assert.deepEqual([b?.serviceId,b?.packageId],[serviceId,packageId],name+' Pricing Manager binding');
 assert.ok(modules.has(name),name+' static module exists');
}
const table=readFileSync('src/_includes/partials/pricing-table.njk','utf8');
const moduleTable=readFileSync('src/_includes/partials/pricing-modules.njk','utf8');
const base=readFileSync('src/_includes/layouts/base.njk','utf8');
const live=readFileSync('src/assets/pricing-live.js','utf8');
const config=readFileSync('eleventy.config.js','utf8');
assert.match(table,/data-live-price/);
assert.match(moduleTable,/data-live-price/);
assert.match(base,/pricing-live\.js/);
assert.match(config,/src\/assets/);
assert.doesNotMatch(table,/package\.manager/);
assert.doesNotMatch(moduleTable,/module\.manager/);
assert.match(live,/\/intern\/pricing\/catalog\.php/);
assert.match(live,/localhost.*127\.0\.0\.1.*::1/);
assert.match(live,/catalog\?\.schemaVersion !== 3/);
assert.equal(readFileSync('dist/assets/pricing-live.js','utf8'),live,'live pricing asset is copied to the build');
for(const [page,keys] of Object.entries(pages)){
 const html=readFileSync('dist/'+page+'.html','utf8');
 if(keys.some(k=>Object.hasOwn(expectedBindings,k)))assert.match(html,/data-pricing-service=/,page+' live binding markup');
}
assert.match(readFileSync('dist/webdesign.html','utf8'),/data-pricing-service="whatsapp"/);
console.log('PASS: Pricing Manager bindings, approved website-only sync, static fallbacks and pricing markup');
console.log('PASS: 9 package sections, 26 package cards, 11 modules, exact source prices, unique heading IDs and package CTA');
const calculatorCtaCounts={
 webdesign:1,
 'webdesign-handwerker':0,
 'webdesign-aerzte':1,
 'webdesign-immobilienmakler':1,
 'google-ads-social-media':1,
 'performance-optimization-3':1,
 'upgrades-wartung':1
};
for(const [page,expected] of Object.entries(calculatorCtaCounts)){
 const html=readFileSync('dist/'+page+'.html','utf8');
 assert.equal((html.match(/class="cm-pricing__calculator"/g)||[]).length,expected,page+' project calculator CTA count');
}
