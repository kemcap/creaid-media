import assert from 'node:assert/strict';
import {mkdirSync,writeFileSync} from 'node:fs';
import {chromium,firefox,webkit} from 'playwright';
import {pairs,previewPairs,localeSwitchLinks,germanOnlySeoCandidateKeys} from './multilingual.mjs';
const base=process.env.CREAID_MULTILINGUAL_QA_URL||'http://127.0.0.1:8082';
const out=process.env.CREAID_MULTILINGUAL_QA_OUTPUT||'qa-multilingual';
mkdirSync(out,{recursive:true});
const errors=[],results=[],routeResults=[];
const href=(key,lang)=>lang==='de'?pairs[key].de:'/'+lang+pairs[key][lang];
const all=Object.keys(pairs).flatMap(key=>['de','tr','en'].filter(lang=>pairs[key][lang]).map(lang=>({key,lang,path:href(key,lang)})));
const known=new Set(all.map(x=>x.path));
const samples=['index','webdesign','branding','marketing','ki-automatisierung','onlineshops-ecommerce','seo-content-marketing','webdesign-handwerker','kontakt','referenzen','blog','google-ads-aber-keine-anfragen','archiv-seo','cookie-einstellungen'];
// Verify the complete route inventory using real HTTP responses, including noindex headers.
for(let i=0;i<all.length;i+=12){
 await Promise.all(all.slice(i,i+12).map(async r=>{
  try{
   const res=await fetch(base+r.path,{redirect:'manual'});
   const body=await res.text();
   const ok=res.ok&&body.includes('<html lang="'+r.lang+'">')&&/noindex/i.test(res.headers.get('x-robots-tag')||'');
   routeResults.push({...r,status:res.status,ok});
   if(!ok)errors.push('Route '+r.path+' HTTP '+res.status+' or invalid language/robots header');
  }catch(e){errors.push('Route '+r.path+' '+e.message);}
 }));
}
async function inspect(page,key,lang,engine,size){
 const path=href(key,lang),id=engine+'-'+size.width+'x'+size.height+'-'+lang+'-'+key;
 const failures=[],blocked=[];
 const onError=e=>failures.push('JS '+e.message);
 const onResponse=r=>{if(r.url().startsWith(base+'/')&&r.status()>=400)failures.push('HTTP '+r.status()+' '+r.url());};
 const onRequest=r=>{if(/^https?:/.test(r.url())&&!r.url().startsWith(base+'/'))blocked.push(r.url());};
 page.on('pageerror',onError);page.on('response',onResponse);page.on('request',onRequest);
 try{
  await page.setViewportSize(size);
  const res=await page.goto(base+path,{waitUntil:'load',timeout:30000});
  assert.ok(res?.ok());
  await page.evaluate(async()=>{await document.fonts.ready;await new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r)));});
  const info=await page.evaluate(()=>{
   const main=document.querySelector('main'),h=main?.querySelector('h1');
   return {lang:document.documentElement.lang,h1:document.querySelectorAll('h1').length,header:document.querySelectorAll('#cm-global-header').length,footer:document.querySelectorAll('#cm-global-footer').length,h1Text:h?.textContent?.trim(),width:document.documentElement.scrollWidth,viewport:innerWidth,links:[...document.querySelectorAll('a[href]')].map(a=>({href:a.getAttribute('href'),text:a.textContent.trim().slice(0,100)})),brokenImages:[...document.images].filter(i=>i.complete&&i.naturalWidth===0&&i.getAttribute('src')).map(i=>i.getAttribute('src'))};
  });
  if(info.lang!==lang||info.h1!==1||!info.h1Text||info.header!==1||info.footer!==1)failures.push('Invalid page structure');
  if(info.width>info.viewport+2)failures.push('Horizontal overflow: '+info.width+' > '+info.viewport);
  if(info.brokenImages.length)failures.push('Broken images: '+info.brokenImages.join(', '));
  const unknownLinks=info.links.filter(a=>{if(!a.href?.startsWith('/')||a.href.startsWith('//'))return false;const p=a.href.split(/[?#]/)[0];return /^\/(?:tr|en)(?:\/|$)/.test(p)&&!known.has(p);});
  if(unknownLinks.length)failures.push('Unknown localised links: '+JSON.stringify(unknownLinks));
  if(lang!=='de'&&blocked.some(u=>/google-analytics|googletagmanager/.test(u)))failures.push('Unexpected tracking request');
  const picker=page.locator('.cm-language-picker');
  assert.equal(await picker.count(),1,'Language picker missing');
  assert.equal(await picker.isVisible(),true,'Language picker must be visible outside menu');
  assert.equal(await picker.locator('[aria-current=true]').textContent(),lang.toUpperCase());
  const switches=localeSwitchLinks(key,lang);
  assert.equal(await picker.locator('a').count(),switches.length);
  for(const link of switches)assert.equal(await picker.locator('a[hreflang="'+link.lang+'"]').getAttribute('href'),link.href);
  const dropdownItem=switches.length?picker.locator('a').first():picker.locator('.cm-language-active-row');
  const trigger=picker.locator('summary');
  assert.equal(await trigger.isVisible(),true);
  assert.equal(await dropdownItem.isVisible(),false,'Closed dropdown must be hidden');
  await trigger.click();
  assert.equal(await dropdownItem.isVisible(),true,'Language dropdown did not open');
  const bounds=await picker.locator('.cm-language-dropdown').boundingBox();
  assert.ok(bounds && bounds.x>=0 && bounds.x+bounds.width<=size.width+1,'Dropdown outside viewport');
  await page.keyboard.press('Escape');
  assert.equal(await dropdownItem.isVisible(),false,'Escape did not close language dropdown');
  if(size.width===390){
   const toggle=page.locator('#cm-menu-toggle');
   if(await toggle.isVisible()){
    await toggle.click();
    assert.equal(await toggle.getAttribute('aria-expanded'),'true','Mobile menu did not open');
    await toggle.click();
    assert.equal(await toggle.getAttribute('aria-expanded'),'false','Mobile menu did not close');
   }
  }
  if(key==='index'||key==='webdesign'||key==='kontakt'||key==='blog'||key==='referenzen')await page.screenshot({path:out+'/'+id+'.png',animations:'disabled',timeout:15000});
  results.push({id,path,failures,blocked,unknownLinks,info:{...info,links:undefined}});
 }catch(e){failures.push(e.message);results.push({id,path,failures,blocked});}
 finally{page.off('pageerror',onError);page.off('response',onResponse);page.off('request',onRequest);}
 errors.push(...failures.map(e=>id+': '+e));
}
async function features(browser,lang){
 const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
 await context.route('**/*',route=>route.request().url().startsWith(base+'/')?route.continue():route.abort());
 const page=await context.newPage();
 try{
  await page.goto(base+href('kontakt',lang)+'?service=Webdesign%20%26%20Entwicklung');
  const form=page.locator('#agencyEnquiry');
  await form.waitFor({state:'visible'});
  assert.equal(await form.locator('[name=service]').inputValue(),'Webdesign & Entwicklung');
  await form.locator('[name=name]').fill('QA Test');
  await form.locator('[name=email]').fill('qa@example.invalid');
  await form.locator('[name=message]').fill('Isolated preview test');
  assert.equal(await form.evaluate(f=>f.checkValidity()),true);
  // Do not submit to live endpoints or open a mail client.
  await page.goto(base+href('cookie-einstellungen',lang));
  await page.locator('[data-creaid-consent-open]').click();
  const panel=page.locator('#creaid-consent-host').locator('#panel');
  await panel.waitFor({state:'visible'});
  await panel.locator('[data-choice=deny]').click();
  const read=()=>page.evaluate(()=>JSON.parse(localStorage.getItem('creaid-localized-preview-consent-v1')));
  assert.equal((await read()).analytics,false);
  await page.reload();
  await page.locator('[data-creaid-consent-open]').click();
  await panel.locator('[data-choice=all]').click();
  assert.equal((await read()).analytics,true);
  await page.locator('[data-creaid-consent-open]').click();
  await panel.locator('[data-choice=deny]').click();
  assert.equal((await read()).analytics,false);
  results.push({id:'features-'+lang,ok:true});
 }catch(e){errors.push('Features '+lang+': '+e.message);results.push({id:'features-'+lang,ok:false,error:e.message});}
 finally{await context.close();}
}

async function languagePreferences(browser){
  const origin='https://creaid-media.de';
  for(const [locale,expected] of [['tr-TR','/tr/'],['en-US','/en/'],['de-DE','/'],['fr-FR','/']]){
    const context=await browser.newContext({locale,viewport:{width:390,height:844},reducedMotion:'reduce'});
    // Serve the isolated preview under the production origin without real external requests.
    await context.route('**/*',async route=>{
      const url=new URL(route.request().url());
      if(url.origin!==origin)return route.abort();
      try{
        const response=await route.fetch({url:base+url.pathname+url.search});
        await route.fulfill({response});
      }catch{return route.abort()}
    });
    const page=await context.newPage();
    try{
      await page.goto(origin+'/?utm_source=language-test');
      await page.waitForURL(url=>url.pathname===expected&&url.search==='?utm_source=language-test');
      assert.equal(await page.locator('html').getAttribute('lang'),expected==='/'?'de':expected.slice(1,-1));
      // Direct deep links retain their own language regardless of browser preference.
      await page.goto(origin+href('webdesign','en'));
      assert.equal(new URL(page.url()).pathname,href('webdesign','en'));
      await page.locator('.cm-language-trigger').click();
      await page.locator('.cm-language-switch[hreflang=de]').click();
      await page.waitForURL(origin+href('webdesign','de'));
      assert.equal(await page.evaluate(()=>localStorage.getItem('creaid-language-preference-v1')),'de');
      await page.goto(origin+'/');
      await page.waitForLoadState('load');
      assert.equal(new URL(page.url()).pathname,'/');
      results.push({id:'browser-language-'+locale,ok:true});
    }catch(e){errors.push('Browser language '+locale+': '+e.message);results.push({id:'browser-language-'+locale,ok:false,error:e.message});}
    finally{await context.close();}
  }
}

for(const [engine,launcher] of [['chromium',chromium],['firefox',firefox],['webkit',webkit]]){
 const browser=await launcher.launch({headless:true});
 try{
  const context=await browser.newContext({reducedMotion:'reduce'});
  // All browser traffic stays in the local, non-indexable QA server.
  await context.route('**/*',route=>route.request().url().startsWith(base+'/')?route.continue():route.abort());
  const page=await context.newPage();
  for(const size of [{width:390,height:844},{width:1440,height:900}]){
   for(const lang of ['de','tr','en'])for(const key of [...(engine==='chromium'?samples:['index','webdesign','kontakt','blog','referenzen']),...(lang==='de'?germanOnlySeoCandidateKeys():[])])await inspect(page,key,lang,engine,size);
  }
  await context.close();
  if(engine==='chromium'){for(const lang of ['tr','en'])await features(browser,lang);await languagePreferences(browser);}
 }finally{await browser.close();}
}
writeFileSync(out+'/report.json',JSON.stringify({routes:routeResults,results,errors},null,2));
console.log('HTTP route checks: '+routeResults.length+'; browser results: '+results.length+'; errors: '+errors.length);
if(errors.length){console.error(errors.join('\n'));process.exitCode=1;}
