import assert from 'node:assert/strict';
import {existsSync,readFileSync} from 'node:fs';
import {join} from 'node:path';
import {pairs,publicUrl,localeHref,localeLinkText,localeLanguage,localeOg,localeSwitchHref,localeCanonical,previewPairs} from './multilingual.mjs';
const read=p=>readFileSync(p,'utf8');
const routes=JSON.parse(read('src/_data/routes.json'));
assert.equal(Object.keys(pairs).length,Object.keys(routes).length);
for(const [key,path] of Object.entries(routes))assert.equal(pairs[key].de,path,key);
const active=previewPairs();
assert.equal(new Set(active.map(p=>p.href)).size,active.length);
assert.ok(active.every(p=>/^\/tr\/(?:[a-z0-9-]+\/)*$/.test(p.href)));
assert.equal(localeLanguage(undefined),'de');
assert.equal(localeOg('tr'),'tr_TR');
assert.equal(localeHref('/webdesign?ref=1#top','tr'),'/tr/web-tasarim/?ref=1#top');
assert.equal(localeHref('/webdesign','de'),'/webdesign');
assert.equal(localeHref('/kontakt','tr'),'/kontakt');
assert.equal(localeLinkText('Kontakt','/kontakt','tr'),'İletişim (DE)');
assert.equal(localeLinkText('Webdesign und Entwicklung','/webdesign','tr'),'Web Tasarım ve Geliştirme');
assert.equal(localeSwitchHref('webdesign','tr'),'/webdesign');
assert.equal(localeSwitchHref('kontakt','de'),null);
assert.equal(localeCanonical('https://creaid-media.de/webdesign','webdesign','de'),'https://creaid-media.de/webdesign');
assert.equal(publicUrl('index','tr'),'https://creaid-media.de/tr/');
assert.equal(publicUrl('webdesign','tr',{turkishOrigin:'https://example.com.tr'}),'https://example.com.tr/web-tasarim/');
assert.throws(()=>publicUrl('webdesign','tr',{turkishOrigin:'http://example.com.tr'}));
assert.equal(publicUrl('kontakt','tr'),null);
if(process.argv.includes('--built')){
  const baseline=process.env.CREAID_DE_BASELINE_DIST;
  assert.ok(baseline,'Set CREAID_DE_BASELINE_DIST');
  assert.ok(!existsSync('dist/tr'),'TR must not exist in the default build');
  for(const key of Object.keys(routes)){
    const name=key+'.html';
    const normal=read(join('dist',name));
    assert.equal(normal,read(join(baseline,name)),'German baseline changed: '+name);
    const preview=read(join('dist-tr-preview',name));
    const switches=[...preview.matchAll(/<a class="cm-header__link cm-language-switch"[^>]*>[^<]*<\/a>\n/g)];
    const expected=pairs[key].tr?1:0;
    assert.equal(switches.length,expected,'Unexpected DE switch count '+key);
    const without=preview.replace(/      <a class="cm-header__link cm-language-switch"[^>]*>[^<]*<\/a>\n/g,'');
    assert.equal(without,normal,'German preview changed beyond switch: '+name);
  }
  for(const pair of active){
    const html=read('dist-tr-preview'+pair.href+'index.html');
    assert.match(html,/<html lang="tr">/);
    assert.match(html,/name="robots" content="noindex,nofollow,noarchive"/);
    assert.ok(html.includes('rel="canonical" href="'+publicUrl(pair.key,'tr')+'"'));
    assert.match(html,/property="og:locale" content="tr_TR"/);
    assert.match(html,/cm-language-switch/);
    assert.ok(html.includes('href="'+pairs[pair.key].de+'" lang="de" hreflang="de"'));
    assert.match(html,/Web Tasarım/);
    assert.ok(!html.includes('tracking-engine.js'));
  }
}
console.log('Multilingual checks passed: '+Object.keys(pairs).length+' mapped DE routes, '+active.length+' isolated TR pilots.');
