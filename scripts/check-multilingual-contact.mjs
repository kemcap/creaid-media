import assert from 'node:assert/strict';
import {chromium} from 'playwright';
import {pairs} from './multilingual.mjs';
const base=process.env.CREAID_MULTILINGUAL_QA_URL||'http://127.0.0.1:8082';
const origin='https://creaid-media.de';
const browser=await chromium.launch({headless:true});
try{
 for(const lang of ['tr','en']){
  const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
  let calls=0,challengeLoads=0,last,mode='invalid';
  try{
   await context.route('**/*',async route=>{
    const url=new URL(route.request().url());
    if(url.hostname==='challenges.cloudflare.com'){
     challengeLoads++;
     await new Promise(r=>setTimeout(r,120));
     await route.fulfill({contentType:'application/javascript',body:"window.turnstile={render:(_,options)=>{window.qaVerify=()=>options.callback('local-mock-token');return 'qa-widget'},reset:()=>{}};window.creaidTurnstileLoaded();"});return;
    }
    if(url.origin!==origin){await route.abort();return;}
    if(url.pathname==='/api/contact.php'){
     calls++;last=route.request().postDataJSON();
     await route.fulfill({status:mode==='accepted'?200:422,contentType:'application/json',body:JSON.stringify(mode==='accepted'?{ok:true,status:'accepted'}:{ok:false,status:'invalid_fields'})});return;
    }
    const response=await route.fetch({url:base+url.pathname+url.search,maxRedirects:0});
    await route.fulfill({response});
   });
   const page=await context.newPage();
   await page.goto(origin+'/'+lang+pairs.kontakt[lang]+'?service=Webdesign%20%26%20Entwicklung');
   const form=page.locator('#agencyEnquiry'),submit=form.locator('button[type=submit]');
   await form.waitFor({state:'visible'});
   assert.equal(challengeLoads,0,'Localized Turnstile must stay unloaded before the form is approached');
   assert.equal(await submit.isDisabled(),true);
   await form.locator('#aSubmitSlot').scrollIntoViewIfNeeded();
   const loadingText=lang==='tr'?'Güvenlik kontrolü yükleniyor …':'Loading security check …';
   await page.waitForFunction(expected=>document.querySelector('#aFormMessage').textContent===expected,loadingText);
   await page.waitForFunction(()=>typeof window.qaVerify==='function');
   assert.equal(challengeLoads,1,'Localized Turnstile loads once the form approaches the viewport');
   assert.equal(await form.locator('[name=service]').inputValue(),'Webdesign & Entwicklung');
   assert.equal(await submit.isDisabled(),true);
   await form.locator('[name=name]').fill('QA Test');
   await form.locator('[name=email]').fill('qa@example.invalid');
   await form.locator('[name=message]').fill('Isolated mock only');
   await page.evaluate(()=>window.qaVerify());
   await form.evaluate(f=>f.requestSubmit());
   const invalid=lang==='tr'?"Bilgilerinizi kontrol edin. Mesajınız gönderilmedi.":"Please check your details. Your message was not sent.";
   await page.waitForFunction(s=>document.querySelector('#aFormMessage').textContent.toLowerCase().includes(s.toLowerCase()),invalid);
   assert.equal(calls,1);assert.equal(last.turnstile_token,'local-mock-token');assert.equal(last.website,'');
   assert.equal(await form.locator('[name=message]').inputValue(),'Isolated mock only');
   mode='accepted';
   await page.evaluate(()=>window.qaVerify());
   await form.evaluate(f=>f.requestSubmit());
   await page.waitForFunction(()=>document.querySelector('#aContactFeedback').dataset.state==='success');
   assert.equal(calls,2);
   assert.equal(await form.locator('[name=message]').inputValue(),'');
   assert.match(await page.locator('#aFormMessage').textContent(),lang==='tr'?/başarıyla gönderildi/:/successfully/i);
   console.log('Mocked hosted contact '+lang+' passed');
  }finally{await context.close();}
 }
}finally{await browser.close();}
