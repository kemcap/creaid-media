import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const source=readFileSync(new URL('../public/assets/adaptive-scroll.js',import.meta.url),'utf8');
function harness(){
  let clock=0;
  const events={},media={matches:false};
  const window={innerHeight:900,matchMedia:()=>media,addEventListener:(n,f,o)=>(events[n]??=[]).push({handler:f,options:o})};
  runInNewContext(source,{window,performance:{now:()=>clock}});
  return {controller:window.CreAidAdaptiveScroll,media,events,
    time:t=>clock=t,emit:(name,event)=>events[name][0].handler(event)};
}
const h=harness(),a=h.controller,node={};
assert.equal(a.progress(node,0,'soft').value,0);
h.time(20);h.emit('wheel',{deltaMode:1,deltaY:3});
let previous=0,at430=0;
for(let t=36;t<=1100;t+=16){
  h.time(t);const p=a.progress(node,1,'soft');
  assert.ok(p.value>=previous&&p.value<=1,'Monotonic forward easing without overshoot');
  assert.ok(p.value-previous<.25,'No abrupt frame jump');
  if(t===452){at430=p.value;assert.ok(p.value<1&&p.value>.9,'Tail stays continuous beyond old cutoff');}
  previous=p.value;
}
assert.ok(at430>0);
assert.equal(previous,1,'Tail settles exactly');
h.time(1120);h.emit('wheel',{deltaMode:1,deltaY:-3});
for(let t=1136;t<=2224;t+=16){
  h.time(t);const p=a.progress(node,.2,'soft');
  assert.ok(p.value<=previous&&p.value>=.2,'Reverse easing without overshoot');
  assert.ok(previous-p.value<.25,'No abrupt reverse step');previous=p.value;
}
assert.equal(previous,.2);
h.time(2240);h.emit('wheel',{deltaMode:0,deltaY:4});
const trackpad=a.progress(node,.5,'soft');assert.ok(trackpad.value>.2&&trackpad.value<.5);
h.time(2260);h.emit('keydown',{key:'PageDown'});assert.equal(a.progress(node,.8,'soft').value,.8);
h.time(3000);h.emit('pointerdown',{pointerType:'touch'});assert.equal(a.progress(node,.4,'soft').value,.4);
h.media.matches=true;assert.equal(a.progress(node,.6,'soft').value,.6);
assert.ok(h.events.wheel[0].options.passive);
const legacy=harness(),n={};legacy.controller.progress(n,0);
legacy.time(20);legacy.emit('wheel',{deltaMode:1,deltaY:3});
legacy.time(36);assert.ok(legacy.controller.progress(n,1).pending);
legacy.time(452);assert.equal(legacy.controller.progress(n,1).value,1,'Legacy profile remains unchanged');
console.log('PASS: bounded soft tail, reversal, high-resolution input, native touch/keyboard and reduced motion; legacy profile unchanged.');
