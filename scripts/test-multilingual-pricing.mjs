import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';
const source=readFileSync('src/assets/pricing-live.js','utf8');
const packages=[
 {id:'fixed',website:true,showPrice:true,priceCents:149000,priceMode:'fixed'},
 {id:'from',website:true,showPrice:true,priceCents:79000,priceMode:'from'},
 {id:'request',website:true,showPrice:false,priceCents:null,priceMode:'request'},
 {id:'quantity',website:true,showPrice:true,priceCents:3900,priceMode:'quantity',quantity:{unit:'Artikel'}},
 {id:'hidden',website:false,showPrice:true,priceCents:1000,priceMode:'fixed'}
];
async function run(lang,hostname='qa.example.invalid'){
 let calls=0,removed=false;
 const root={lang,dataset:{},classList:{remove(key){if(key==='pricing-live-pending')removed=true;}}};
 const nodes=packages.map(p=>{const card={hidden:false};return {dataset:{pricingService:'s',pricingPackage:p.id},textContent:'editorial fallback',card,closest(selector){return selector.includes('.cm-pricing__card')?card:null;}}});
 const context={document:{documentElement:root,querySelectorAll:()=>nodes},window:{location:{hostname},setTimeout,clearTimeout},Intl,AbortController,Map,fetch:async(url,options)=>{calls++;assert.equal(url,'/intern/pricing/catalog.php');assert.equal(options.method,'GET');return {ok:true,json:async()=>({available:true,catalog:{schemaVersion:3,version:'mock-v1',services:[{id:'s',packages}]}})}}};
 vm.runInNewContext(source,context);
 for(let i=0;i<20&&!removed;i++)await new Promise(r=>setTimeout(r,0));
 assert.ok(removed,'Prices not revealed');
 return {calls,nodes,root};
}
for(const [lang,locale,request,from,unit] of [['de','de-DE','Auf Anfrage','ab ','Artikel'],['tr','tr-TR','Teklif üzerine',null,'yazı'],['en','en-GB','On request','from ','article']]){
 const {calls,nodes,root}=await run(lang);
 const money=c=>new Intl.NumberFormat(locale,{style:'currency',currency:'EUR',minimumFractionDigits:0,maximumFractionDigits:2}).format(c/100);
 assert.equal(calls,1);
 assert.equal(nodes[0].textContent,money(149000));
 assert.equal(nodes[1].textContent,lang==='tr'?money(79000)+'’dan başlayan':from+money(79000));
 assert.equal(nodes[2].textContent,request);
 assert.equal(nodes[3].textContent,money(3900)+' / '+unit);
 assert.equal(nodes[4].card.hidden,true);
 assert.equal(root.dataset.creaidPricingVersion,'mock-v1');
}
const local=await run('tr','127.0.0.1');
assert.equal(local.calls,0);
assert.equal(local.nodes[0].textContent,'editorial fallback');
console.log('Live pricing: DE/TR/EN EUR formatting, request/from/unit labels, visibility, version and local preview isolation passed with mock catalog.');
