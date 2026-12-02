import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {join,resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {chromium} from 'playwright';

export async function checkHomeApproach(page,base,out='qa-results'){
  mkdirSync(out,{recursive:true});
  await page.context().addInitScript(()=>{try{if(!localStorage.getItem('creaid-consent-v1'))localStorage.setItem('creaid-consent-v1',JSON.stringify({version:1,analytics:false,time:Date.now()}));}catch{}});
  const pageErrors=[];
  page.on('pageerror',error=>{pageErrors.push(error.message);console.error('Browser error:',error.message)});
  const section=page.locator('#ansatz');
  const inline=section.locator('.method-inline-image');
  const stack=section.locator('.method-visual-image');
  const cards=section.locator('.method-card');
  for(const [width,height] of [[1920,1080],[1440,900],[1024,768],[390,844],[320,568],[768,1024]]){
    await page.setViewportSize({width,height});
    await page.emulateMedia({reducedMotion:'no-preference'});
    const response=await page.goto(base+'/',{waitUntil:'load'});
    assert.ok(response?.ok(),'Homepage response');
    await page.evaluate(()=>document.fonts.ready);
    try{
      await page.waitForFunction(()=>document.querySelector('#ansatz').classList.contains('cm-method-animated'));
      await page.waitForFunction(()=>document.querySelector('#ansatz .method-visual-image').style.opacity==='1');
    }catch(error){console.error('Approach initialization',width,height,pageErrors);throw error;}
    assert.deepEqual(pageErrors,[],'No browser runtime errors');
    assert.equal(await cards.count(),3);
    assert.deepEqual(await cards.locator('h3').allTextContents(),['Diagnose.','Konzept.','Umsetzung.']);
    assert.equal(await section.locator('.method-inline-image:visible').count(),0);
    assert.equal(await stack.count(),3);
    const position=async f=>page.evaluate(async f=>{
      const t=document.querySelector('#ansatz'),s=t.querySelector('.motion-stage');
      const top=parseFloat(getComputedStyle(s).top)||0;
      const y=scrollY+t.getBoundingClientRect().top-top+f*(t.offsetHeight-s.offsetHeight);
      window.scrollTo({top:y,behavior:'instant'});
      await new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r)));
    },f);
    for(const [progress,count] of [[.22,1],[.46,2],[.74,3],[.46,2],[.22,1],[.86,3]]){
      await position(progress);
      try{
        await page.waitForFunction(n=>[...document.querySelectorAll('#ansatz .method-visual-image')].filter(x=>Number(x.style.opacity)>.99).length===n,count,{timeout:5000});
      }catch(error){
        console.log('Approach scroll diagnostic',width,height,progress,count,await section.evaluate(t=>{const s=t.querySelector('.motion-stage');return {scrollY,trackTop:t.getBoundingClientRect().top,trackHeight:t.offsetHeight,stageHeight:s.offsetHeight,stickyTop:getComputedStyle(s).top,position:getComputedStyle(s).position,opacity:[...t.querySelectorAll('.method-visual-image')].map(x=>x.style.opacity)}}));throw error;
      }
      const state=await section.evaluate(el=>{
        const rect=e=>{const r=e.getBoundingClientRect();return {x:r.x,y:r.y,w:r.width,h:r.height,right:r.right,bottom:r.bottom}};
        const images=[...el.querySelectorAll('.method-visual-image')].map(e=>({...rect(e),opacity:Number(e.style.opacity),z:Number(getComputedStyle(e).zIndex),hidden:e.getAttribute('aria-hidden')}));
        const cards=[...el.querySelectorAll('.method-card')].map(e=>({...rect(e),opacity:Number(getComputedStyle(e).opacity)}));
        const heading=rect(el.querySelector('.method-heading')),line=rect(el.querySelector('.method-line')),stage=rect(el.querySelector('.motion-stage'));
        return {images,cards,heading,line,stage,top:parseFloat(getComputedStyle(el.querySelector('.motion-stage')).top)||0,columns:getComputedStyle(el.querySelector('.method-cards')).gridTemplateColumns.split(' ').length};
      });
      assert.equal(state.columns,width>900?3:1,'Original desktop columns / compact mobile rows');
      assert.ok(Math.abs(state.stage.y-state.top)<3,'Scene is actually pinned');
      assert.ok(state.images.slice(0,count).every(i=>i.opacity>.99&&i.hidden==='false'&&i.bottom<=state.line.y+2),'Earlier prints remain visible above lower progress line');
      assert.ok(state.images.slice(count).every(i=>i.opacity<.01),'Later prints not yet revealed');
      assert.ok(state.cards.slice(0,count).every(c=>c.opacity>.99),'Revealed cards stay visible');
      assert.ok(state.cards.slice(count).every(c=>c.opacity<.15),'Future cards not yet revealed');
      for(let i=1;i<count;i++){
        const a=state.images[i-1],b=state.images[i];
        assert.ok(b.z>a.z&&Math.min(a.right,b.right)>Math.max(a.x,b.x)&&Math.min(a.bottom,b.bottom)>Math.max(a.y,b.y),'Prints truly overlap in offset z-order');
        assert.ok(Math.abs(b.x-a.x)+Math.abs(b.y-a.y)>3,'Print edges visibly offset');
      }
      if(width>900){
        assert.ok(state.images[0].x>=state.heading.right-1,'Stack stays beside heading');
        const size=await stack.first().evaluate(e=>e.offsetWidth);
        const minimum=width>=1920?410:width>=1440?330:235;
        assert.ok(size>=minimum,'Desktop artwork must be visibly larger: '+size+'px at '+width+'×'+height);
        assert.ok(state.images.slice(0,count).every(i=>i.x>=state.stage.x&&i.right<=state.stage.right&&i.y>=state.stage.y),'Artwork stays within stage');
      }
      assert.ok(state.cards.every(c=>c.bottom<=state.stage.bottom-10),'Lower card area is not clipped');
      for(const img of (await stack.all()).slice(0,count)){await img.evaluate(e=>e.decode());assert.ok(await img.evaluate(e=>e.naturalWidth===1000&&e.naturalHeight===1000),'Desktop/mobile image decoded');}
      if(progress===.22||progress===.46||progress===.74)await page.screenshot({path:join(out,'approach-'+width+'-'+count+'.png'),animations:'disabled'});
    }
  }
  await page.setViewportSize({width:390,height:844});
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(base+'/',{waitUntil:'load'});
  await page.waitForFunction(()=>!document.querySelector('#ansatz').classList.contains('cm-method-animated'));
  assert.equal(await section.locator('.method-inline-image:visible').count(),3);
  assert.equal(await section.locator('.method-visual').isVisible(),false);
  for(const img of await inline.all()){await img.scrollIntoViewIfNeeded();await img.evaluate(e=>e.decode());assert.ok(await img.evaluate(e=>e.naturalWidth===1000&&e.alt.length>0&&e.getBoundingClientRect().width<=innerWidth));}
  await section.screenshot({path:join(out,'approach-reduced-motion.png'),animations:'disabled'});
  console.log('PASS: original lower grid, mobile pinned cards, cumulative overlap, reverse scroll, image decode and reduced motion');
}
if(process.argv[1]&&fileURLToPath(import.meta.url)===resolve(process.argv[1])){
  const browser=await chromium.launch({headless:true});
  try{const page=await browser.newPage();await checkHomeApproach(page,process.env.CREAID_QA_URL||'http://127.0.0.1:8080',process.env.CREAID_QA_OUTPUT||'qa-results');}
  finally{await browser.close();}
}
