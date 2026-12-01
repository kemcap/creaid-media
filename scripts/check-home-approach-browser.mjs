import assert from 'node:assert/strict';
import {mkdirSync} from 'node:fs';
import {join,resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {chromium} from 'playwright';

export async function checkHomeApproach(page,base,out='qa-results'){
  mkdirSync(out,{recursive:true});
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.setViewportSize({width:390,height:844});
  const response=await page.goto(base+'/',{waitUntil:'load'});
  assert.ok(response?.ok(),'Homepage response');
  await page.evaluate(()=>document.fonts.ready);
  const section=page.locator('#ansatz');
  const inline=section.locator('.method-inline-image');
  const stack=section.locator('.method-visual-image');
  const cards=section.locator('.method-card');
  assert.equal(await cards.count(),3);
  assert.deepEqual(await cards.locator('h3').allTextContents(),['Diagnose.','Konzept.','Umsetzung.']);
  assert.equal(await inline.count(),3);
  for(const img of await inline.all()){
    await img.scrollIntoViewIfNeeded();
    await img.evaluate(e=>e.decode());
    assert.ok(await img.evaluate(e=>e.naturalWidth===1000&&e.naturalHeight===1000&&e.alt.length>0&&e.getBoundingClientRect().width<=innerWidth),'Mobile image loaded, square, accessible and fits');
  }
  assert.equal(await section.locator('.method-visual').isVisible(),false);
  await section.screenshot({path:join(out,'approach-mobile.png'),animations:'disabled'});
  for(const [width,height] of [[1440,900],[1024,768]]){
    await page.setViewportSize({width,height});
    await page.emulateMedia({reducedMotion:'no-preference'});
    await page.waitForFunction(()=>document.querySelector('#ansatz').classList.contains('cm-method-animated'));
    assert.equal(await section.locator('.method-inline-image:visible').count(),0);
    assert.equal(await stack.count(),3);
    for(const [progress,count] of [[.14,1],[.48,2],[.74,3],[.48,2],[.14,1],[.86,3]]){
      await page.evaluate(f=>{const t=document.querySelector('#ansatz'),s=t.querySelector('.motion-stage');window.scrollTo({top:scrollY+t.getBoundingClientRect().top+f*(t.offsetHeight-s.offsetHeight),behavior:'instant'});},progress);
      await page.waitForFunction(n=>[...document.querySelectorAll('#ansatz .method-visual-image')].filter(x=>Number(x.style.opacity)>.99).length===n,count);
      const state=await section.evaluate(el=>{
        const rect=e=>{const r=e.getBoundingClientRect();return {x:r.x,y:r.y,w:r.width,h:r.height,right:r.right,bottom:r.bottom}};
        const images=[...el.querySelectorAll('.method-visual-image')].map(e=>({...rect(e),opacity:Number(e.style.opacity),z:Number(getComputedStyle(e).zIndex),hidden:e.getAttribute('aria-hidden')}));
        const cards=[...el.querySelectorAll('.method-card')].map(rect);
        const heading=rect(el.querySelector('.method-heading')),line=rect(el.querySelector('.method-line')),stage=rect(el.querySelector('.motion-stage'));
        return {images,cards,heading,line,stage,columns:getComputedStyle(el.querySelector('.method-cards')).gridTemplateColumns.split(' ').length};
      });
      assert.equal(state.columns,3,'Original three-column lower area');
      assert.ok(state.cards[0].x<state.cards[1].x&&state.cards[1].x<state.cards[2].x,'Original left-to-right card order');
      assert.ok(state.images.slice(0,count).every(i=>i.opacity>.99&&i.hidden==='false'&&i.bottom<=state.line.y+1),'Earlier prints remain visible above lower progress line');
      assert.ok(state.images.slice(count).every(i=>i.opacity<.01),'Later prints not yet revealed');
      for(let i=1;i<count;i++){
        const a=state.images[i-1],b=state.images[i];
        assert.ok(b.z>a.z&&b.x>a.x&&b.y>a.y&&Math.min(a.right,b.right)>Math.max(a.x,b.x)&&Math.min(a.bottom,b.bottom)>Math.max(a.y,b.y),'Prints truly overlap in offset z-order');
      }
      assert.ok(state.images[0].x>=state.heading.right-1,'Stack stays beside heading');
      assert.ok(state.cards.every(c=>c.bottom<=state.stage.bottom-10),'Lower card area is not clipped');
      for(const img of (await stack.all()).slice(0,count)){await img.evaluate(e=>e.decode());assert.ok(await img.evaluate(e=>e.naturalWidth===1000&&e.naturalHeight===1000),'Desktop image decoded');}
      if(progress===.14||progress===.48||progress===.74)await section.locator('.motion-stage').screenshot({path:join(out,'approach-'+width+'-'+count+'.png'),animations:'disabled'});
    }
  }
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.waitForFunction(()=>!document.querySelector('#ansatz').classList.contains('cm-method-animated'));
  assert.equal(await section.locator('.method-inline-image:visible').count(),3);
  assert.equal(await section.locator('.method-visual').isVisible(),false);
  console.log('PASS: original lower grid, cumulative overlap, reverse scroll, image decode, mobile and reduced motion');
}
if(process.argv[1]&&fileURLToPath(import.meta.url)===resolve(process.argv[1])){
  const browser=await chromium.launch({headless:true});
  try{const page=await browser.newPage();await checkHomeApproach(page,process.env.CREAID_QA_URL||'http://127.0.0.1:8080',process.env.CREAID_QA_OUTPUT||'qa-results');}
  finally{await browser.close();}
}
