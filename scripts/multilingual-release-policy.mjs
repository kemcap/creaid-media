// Shared deployment preparation. No remote access. Public activation remains
// explicitly locked pending legal, visual and production verification gates.
import assert from 'node:assert/strict';
import {readFileSync,readdirSync,lstatSync} from 'node:fs';
import {join} from 'node:path';
import {pairs,previewPairs,seoCandidateKeys,germanOnlySeoCandidateKeys,publicUrl,localeAlternates} from './multilingual.mjs';
export const multilingualRelease=process.env.CREAID_MULTILINGUAL_RELEASE==='1';
export const releaseConfig=JSON.parse(readFileSync(new URL('../src/_data/languageRelease.json',import.meta.url),'utf8'));
if(multilingualRelease&&process.env.CREAID_MULTILINGUAL_REHEARSAL!=='1'){
 assert.equal(releaseConfig.enabled,true,'Language publication not enabled');
 assert.equal(releaseConfig.origin,'https://creaid-media.de');
 assert.deepEqual(releaseConfig.prefixes,['/tr/','/en/']);
 assert.equal(releaseConfig.optionalTracking,false);
 assert.equal(releaseConfig.calculator,false);
}
export const localePaths=()=>Object.fromEntries(previewPairs().map(p=>[p.href.slice(1)+'index.html',p.href]));
const protectedMeta='name="robots" content="noindex,nofollow,noarchive"';
const esc=s=>s.replaceAll('.','\\.');
export function verifyLocaleTree(root){
 const walk=(dir,prefix)=>readdirSync(dir,{withFileTypes:true}).flatMap(e=>{
   const p=join(dir,e.name),rel=prefix+e.name;
   assert.ok(!e.isSymbolicLink(),'Unsafe symlink: '+rel);
   if(e.isDirectory())return walk(p,rel+'/');
   assert.ok(e.isFile()&&lstatSync(p).isFile(),'Unsafe entry: '+rel);
   return [rel];
 });
 const map=localePaths();
 assert.equal(Object.keys(map).length,244);
 assert.deepEqual(['tr','en'].flatMap(l=>walk(join(root,l),l+'/')).sort(),Object.keys(map).sort());
 for(const {key,lang,href} of previewPairs()){
   const html=readFileSync(join(root,href.slice(1)+'index.html'),'utf8');
   assert.equal(html.split(protectedMeta).length,2);
   assert.ok(html.includes('<html lang="'+lang+'">'));
   assert.ok(html.includes('rel="canonical" href="'+publicUrl(key,lang)+'"'));
 }
 return map;
}
export function localeRewriteRules(map){
 return ['# BEGIN CREAID LOCALE ROUTES',...Object.entries(map).flatMap(([file,path])=>{
   assert.match(file,/^(?:tr|en)\/(?:[a-z0-9-]+\/)*index\.html$/);
   assert.equal('/'+file,path+'index.html');
   return [
    'RewriteCond %{THE_REQUEST} \\s/+'+esc(file)+'(?:[?\\s])',
    'RewriteRule ^'+esc(file)+'$ '+path+' [R=301,END,NE]',
    'RewriteCond %{THE_REQUEST} \\s/+'+esc(path.slice(1,-1))+'(?:[?\\s])',
    'RewriteRule ^'+esc(path.slice(1,-1))+'$ '+path+' [R=301,END,NE]',
    'RewriteRule ^'+esc(path.slice(1))+'$ /'+file+' [END]'
   ];
 }),'# END CREAID LOCALE ROUTES'];
}
export function rehearsalSitemap(deIndexable){
 const eligible=new Set(seoCandidateKeys());
 const germanOnly=germanOnlySeoCandidateKeys();
 assert.deepEqual([...deIndexable].sort(),[...eligible,...germanOnly].map(k=>pairs[k].de).sort(),'DE index policy differs from locale inventory');
 const xml=readFileSync('docs/multilingual/sitemap-candidate.xml','utf8');
 const actual=[...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort();
 assert.deepEqual(actual,[...eligible].flatMap(k=>['de','tr','en'].map(l=>publicUrl(k,l))).concat(germanOnly.map(k=>publicUrl(k,'de'))).sort());
 return xml;
}
export function localeProductionHTML(html,key,lang){
 assert.equal(html.split(protectedMeta).length,2);
 const links=[...html.matchAll(/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/g)].map(m=>({lang:m[1],href:m[2]}));
 assert.deepEqual(links,localeAlternates(key));
 assert.ok(html.includes('rel="canonical" href="'+publicUrl(key,lang)+'"'));
 assert.equal((html.match(/<span data-creaid-preview-notice>[^<]*<\/span>/g)||[]).length,1);
 html=html.replace(/<span data-creaid-preview-notice>[^<]*<\/span>/,'<span data-creaid-preview-notice hidden></span>');
 return seoCandidateKeys().includes(key)?html.replace(protectedMeta,'name="robots" content="index,follow"'):html;
}
