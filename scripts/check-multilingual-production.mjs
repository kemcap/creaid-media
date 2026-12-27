// Verify both actual production build modes, or every live canonical page.
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {pairs,languages,previewPairs,publicUrl,localeAlternates,localeSwitchLinks,seoCandidateKeys,germanOnlySeoCandidateKeys} from './multilingual.mjs';
const origin='https://creaid-media.de',germanOnly=germanOnlySeoCandidateKeys(),eligible=new Set([...seoCandidateKeys(),...germanOnly]);
const rows=Object.keys(pairs).flatMap(key=>languages.filter(lang=>pairs[key][lang]).map(lang=>({key,lang,url:publicUrl(key,lang),file:lang==='de'?key+'.html':lang+pairs[key][lang]+'index.html'})));
const urls=rows.filter(r=>eligible.has(r.key)).map(r=>r.url).sort();
const read=p=>readFileSync(p,'utf8');
function verifySitemap(xml){
 assert.deepEqual([...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort(),urls,'Sitemap URL set');
 for(const r of rows.filter(r=>eligible.has(r.key))){
   const block=[...xml.matchAll(/<url>[\s\S]*?<\/url>/g)].map(m=>m[0]).find(b=>b.includes('<loc>'+r.url+'</loc>'));
   assert.ok(block);
   assert.deepEqual([...block.matchAll(/<xhtml:link rel="alternate" hreflang="([^"]+)" href="([^"]+)"\/>/g)].map(m=>({lang:m[1],href:m[2]})),localeAlternates(r.key));
 }
}
function page(html,r,header=''){
 assert.ok(html.includes('<html lang="'+r.lang+'">'),r.file);
 assert.ok(html.includes('rel="canonical" href="'+r.url+'"'),r.file);
 assert.ok(html.includes('name="robots" content="'+(eligible.has(r.key)?'index,follow':'noindex,nofollow,noarchive')+'"'),r.file);
 if(eligible.has(r.key))assert.doesNotMatch(header,/noindex/i);
 assert.ok(html.includes('<span data-creaid-preview-notice hidden></span>'),r.file);
 assert.deepEqual([...html.matchAll(/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/g)].map(m=>({lang:m[1],href:m[2]})),localeAlternates(r.key));
 const picker=html.match(/<nav class="cm-language-picker"[^>]*>[\s\S]*?<\/nav>/)?.[0];
 assert.ok(picker,r.file+' picker missing');
 assert.ok(picker.includes('lang="'+r.lang+'" aria-current="true"'));
 for(const link of localeSwitchLinks(r.key,r.lang))assert.ok(picker.includes('href="'+link.href+'" lang="'+link.lang+'" hreflang="'+link.lang+'"'));
 if(r.lang!=='de'){
   assert.doesNotMatch(html,/<a\b[^>]*\bhref=["'](?:https:\/\/creaid-media\.de)?\/angebot\/?(?:[?#][^"']*)?["']/i,r.file);
   assert.doesNotMatch(html,/<script\b[^>]*\bsrc=["'][^"']*tracking-engine(?:\.sha256-[a-f0-9]+)?\.js/i,r.file);
 }
}
assert.equal(rows.length,366+germanOnly.length);assert.equal(urls.length,354+germanOnly.length);
if(process.argv.includes('--live')){
 const request=url=>fetch(url,{redirect:'manual',headers:{'User-Agent':'CreAid-Multilingual-QA/1.0'},signal:AbortSignal.timeout(30000)});
 const s=await request(origin+'/sitemap.xml');assert.equal(s.status,200);verifySitemap(await s.text());
 for(let i=0;i<rows.length;i+=8)await Promise.all(rows.slice(i,i+8).map(async r=>{
   const response=await request(r.url);assert.equal(response.status,200,r.url);page(await response.text(),r,response.headers.get('x-robots-tag')||'');
 }));
 for(const r of previewPairs().filter(p=>p.key==='index'||p.key==='webdesign')){
   for(const p of [r.href.slice(0,-1),r.href+'index.html']){
     const res=await request(origin+p+'?qa=1');assert.equal(res.status,301,p);
     assert.equal(new URL(res.headers.get('location'),origin).href,origin+r.href+'?qa=1');
   }
 }
 console.log('Live multilingual verification passed: '+rows.length+' canonical pages and '+urls.length+' sitemap entries.');
}else{
 const m=JSON.parse(read('ionos-deploy-manifest.json'));
 assert.equal(m.pages.length,rows.length);
 assert.deepEqual(m.localeRoutes,Object.fromEntries(previewPairs().map(p=>[p.href.slice(1)+'index.html',p.href])));
 for(const dir of ['dist','preview-cache-package/site']){
   for(const r of rows)page(read(join(dir,r.file)),r);
   verifySitemap(read(join(dir,'sitemap.xml')));
   const rules=read(join(dir,'.htaccess'));
   assert.ok(rules.includes("expr=%{HTTP_HOST} != 'creaid-media.de'"));
 }
 console.log('Actual multilingual production artifact verified: '+rows.length+' pages per build, '+urls.length+' sitemap entries.');
}
