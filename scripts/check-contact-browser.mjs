import assert from 'node:assert/strict';
import {chromium} from 'playwright';
const browser=await chromium.launch({headless:true});
const base='http://127.0.0.1:8080',origin=process.env.CREAID_CONTACT_TEST_ORIGIN||'https://vorschau.creaid-media.de';
const context=await browser.newContext({reducedMotion:'reduce',viewport:{width:1440,height:900}});
let calls=0, challengeLoads=0, mode='unavailable', last;
try{
 await context.route('**/*',async route=>{
  const url=new URL(route.request().url());
  if(url.hostname==='challenges.cloudflare.com'){
   challengeLoads++;
   await route.fulfill({contentType:'application/javascript',body:`
    window.turnstile={render:(_selector,options)=>{
     window.verifyTestChallenge=()=>options.callback('local-browser-test-token');
     return 'local-browser-test-widget';
    },reset:()=>{}};
    window.creaidTurnstileLoaded();
   `});
   return;
  }
  if(url.origin!==origin){await route.abort();return;}
  if(url.pathname==='/api/contact.php'){
   calls++;last=route.request().postDataJSON();
   await new Promise(r=>setTimeout(r,400));
   if(mode==='network'){await route.abort();return;}
   const responses={
    accepted:{code:200,body:{ok:true,status:'accepted'}},
    duplicate:{code:200,body:{ok:true,status:'accepted',duplicate:true}},
    pending:{code:409,body:{ok:false,status:'in_progress'}},
    limit:{code:429,body:{ok:false,status:'rate_limit'}},
    invalid:{code:422,body:{ok:false,status:'invalid_fields'}}
   };
   const response=responses[mode]??{code:503,body:{ok:false,status:'unavailable'}};
   await route.fulfill({status:response.code,contentType:'application/json',body:JSON.stringify(response.body)});return;
  }
  const res=await route.fetch({url:base+url.pathname+url.search,maxRedirects:0});
  await route.fulfill({response:res});
 });
 const page=await context.newPage();
 await page.goto(origin+'/kontakt?service=Webdesign%20%26%20Entwicklung');
 await page.evaluate(()=>{
  window.testLeads=0;
  window.CreAidTracking={...window.CreAidTracking,trackLead:()=>window.testLeads++};
 });
 const form=page.locator('#agencyEnquiry'),status=page.locator('#aFormMessage'),fallback=page.locator('#aFormFallback'),submit=form.locator('button[type=submit]');
 const feedback=page.locator('#aContactFeedback'),loader=feedback.locator('.cm-contact-loader');
 await form.waitFor({state:'visible'});
 assert.equal(challengeLoads,0,'Turnstile must not load during the initial page visit');
 assert.equal(await page.evaluate(()=>typeof window.verifyTestChallenge),'undefined');
 assert.equal(await submit.isDisabled(),true);
 assert.equal(await submit.isVisible(),true,'The disabled submit control reserves the CAPTCHA slot before loading');
 assert.equal(await form.locator('#aTurnstile').isVisible(),false,'The empty CAPTCHA widget stays hidden while deferred');
 await form.locator('#aSubmitSlot').scrollIntoViewIfNeeded();
 await page.waitForFunction(()=>typeof window.verifyTestChallenge==='function');
 assert.equal(challengeLoads,1,'Turnstile loads once the protected form approaches the viewport');
 assert.equal(await form.locator('#aTurnstile').isVisible(),true);
 const verifyChallenge=()=>page.evaluate(()=>window.verifyTestChallenge());
 assert.equal(await form.locator('[name=service]').inputValue(),'Webdesign & Entwicklung');
 assert.equal(await fallback.isVisible(),false);
 await form.locator('[name=name]').fill('QA Kontakt');
 await form.locator('[name=email]').fill('qa@example.invalid');
 await form.locator('[name=message]').fill('Isolierter Test ohne E-Mail-Versand');
 assert.equal(await submit.isDisabled(),true);
 assert.equal(calls,0);
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await form.evaluate(el=>el.dispatchEvent(new Event('submit',{cancelable:true})));
 assert.equal(await submit.isDisabled(),true);
 assert.equal(await loader.isVisible(),true);
 assert.equal(await status.textContent(),'Anfrage wird gesendet\nIhre Daten werden sicher übermittelt.');
 assert.equal(await loader.locator('.cm-bounce-motion').evaluate(e=>getComputedStyle(e).animationName),'none');
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('nicht bestätigt'));
 assert.equal(await loader.isVisible(),false);
 assert.equal(calls,1);
 assert.equal(last.website,'');
 assert.equal(last.service,'Webdesign & Entwicklung');
 assert.equal(last.turnstile_token,'local-browser-test-token');
 assert.equal(await fallback.isVisible(),true);
 assert.match(await fallback.getAttribute('href'),/^mailto:info@creaid-media\.de/);
 assert.equal(await form.locator('[name=message]').inputValue(),'Isolierter Test ohne E-Mail-Versand');
 mode='invalid';
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('Angaben'));
 assert.equal(await fallback.isVisible(),false);
 mode='limit';
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('Zu viele'));
 assert.equal(await fallback.isVisible(),true);
 mode='network';
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('doppelte'));
 assert.equal(await fallback.isVisible(),true);
 mode='accepted';
 await verifyChallenge();
 await page.emulateMedia({reducedMotion:'no-preference'});
 await form.evaluate(el=>{window.contactFeedbackStart=performance.now();el.requestSubmit()});
 assert.equal(await loader.isVisible(),true);
 assert.equal(await loader.locator('.cm-bounce-motion').evaluate(e=>getComputedStyle(e).animationName),'cm-bounce-jump');
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('erfolgreich'));
 assert.ok(await page.evaluate(()=>performance.now()-window.contactFeedbackStart)>=1490,'Successful feedback lasts at least 1.5s');
 assert.equal(await feedback.getAttribute('data-state'),'success');
 assert.equal(await loader.isVisible(),false);
 assert.match(await status.textContent(),/Anfrage erfolgreich versendet/);
 assert.equal(await form.locator('[name=message]').inputValue(),'');
 assert.equal(await fallback.isVisible(),false);
 assert.equal(calls,5);
 assert.equal(await page.evaluate(()=>window.testLeads),1);
 await form.locator('[name=name]').fill('QA Kontakt');
 await form.locator('[name=email]').fill('qa@example.invalid');
 await form.locator('[name=message]').fill('Isolierter Test ohne E-Mail-Versand');
 mode='pending';
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('bereits verarbeitet'));
 assert.equal(await form.locator('[name=message]').inputValue(),'Isolierter Test ohne E-Mail-Versand');
 assert.equal(await fallback.isVisible(),false);
 mode='duplicate';
 await verifyChallenge();
 await form.evaluate(el=>el.requestSubmit());
 await page.waitForFunction(()=>document.querySelector('#aFormMessage').textContent.includes('erfolgreich'));
 assert.equal(await page.evaluate(()=>window.testLeads),1);
 assert.equal(calls,7);
 console.log('Contact submission browser scenarios passed. Every endpoint response was mocked; no live requests or email sent.');
}finally{await context.close();await browser.close();}
