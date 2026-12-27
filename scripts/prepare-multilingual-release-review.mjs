// Offline-only IONOS language release review. No credentials, network or writes to dist.
import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {existsSync,lstatSync,mkdirSync,readdirSync,readFileSync,writeFileSync} from 'node:fs';
import {join,dirname} from 'node:path';
import {pairs,previewPairs,seoCandidateKeys,germanOnlySeoCandidateKeys,publicUrl,localeAlternates} from './multilingual.mjs';
const root='dist-multilingual-preview',out='multilingual-release-review';
const tag='name="robots" content="noindex,nofollow,noarchive"';
const eligible=new Set(seoCandidateKeys());
const hash=b=>createHash('sha256').update(b).digest('hex');
const allowed=/^(tr|en)\/(?:[a-z0-9-]+\/)*index\.html$/;
const rows=previewPairs().map(({key,lang,href})=>({key,lang,url:publicUrl(key,lang),path:href.slice(1)+'index.html',futureIndexable:eligible.has(key)}));
assert.equal(rows.length,244);
assert.equal(new Set(rows.map(r=>r.path)).size,244);
assert.ok(!existsSync(out),'Review output must be a new directory');
function readRegular(path){const s=lstatSync(path);assert.ok(s.isFile()&&!s.isSymbolicLink(),'Unsafe file '+path);return readFileSync(path);}
function scan(dir,prefix=''){
 const paths=[];
 for(const e of readdirSync(dir,{withFileTypes:true})){
  const relative=prefix+e.name;
  assert.ok(!e.isSymbolicLink(),'Symlink '+relative);
  if(e.isDirectory())paths.push(...scan(join(dir,e.name),relative+'/'));
  else{assert.ok(e.isFile(),'Unexpected file '+relative);paths.push(relative);}
 }
 return paths;
}
assert.deepEqual(['tr','en'].flatMap(lang=>scan(join(root,lang),lang+'/')).sort(),rows.map(r=>r.path).sort(),'Unexpected files in language tree');
for(const r of rows){
 assert.match(r.path,allowed);
 const bytes=readRegular(join(root,r.path)),html=bytes.toString('utf8');
 assert.equal(html.split(tag).length,2,'Missing noindex '+r.path);
 assert.ok(html.includes('rel="canonical" href="'+r.url+'"'),'Canonical mismatch '+r.path);
 assert.ok(html.includes('<html lang="'+r.lang+'">'));
 assert.doesNotMatch(html,/<a\b[^>]*\bhref=["'](?:https:\/\/creaid-media\.de)?\/angebot\/?(?:[?#][^"']*)?["']/i,'Calculator entry point '+r.path);
 r.sha256=hash(bytes);r.bytes=bytes.length;
 // Language pages are review-only; do not generate public HTML here.
}
const shared=Object.keys(pairs).map(key=>{
 const file=key+'.html',de=readRegular(join('dist',file)),preview=readRegular(join(root,file));
 const links=localeAlternates(key);
 return {key,path:file,url:publicUrl(key,'de'),standardSha256:hash(de),reviewSha256:hash(preview),futureAlternates:links};
});
const xml=readRegular('docs/multilingual/sitemap-candidate.xml');
const locs=[...xml.toString('utf8').matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]);
assert.deepEqual(locs.slice().sort(),[...eligible].flatMap(key=>['de','tr','en'].map(l=>publicUrl(key,l))).concat(germanOnlySeoCandidateKeys().map(key=>publicUrl(key,'de'))).sort());
const protectedFiles=['/intern/','/angebot/','/api/','/.creaid-','/assets/demos/'];
const manifest={schemaVersion:1,mode:'offline-review-only',deployable:false,indexingActivated:false,origin:'https://creaid-media.de',languageRoutes:rows,germanRouteReview:shared,protectedPrefixes:protectedFiles,futureSitemap:{urls:locs.length,sha256:hash(xml)},requiredBeforeActivation:['Legal approval and truthful consent policy for TR/EN','Visual and language review','Integrate nested allowlist in verified production artifact and uploader','Integrate normal/cache output, routing, host and sitemap verification','Explicit release approval']};
mkdirSync(out);
for(const r of rows){const target=join(out,'site',r.path);mkdirSync(dirname(target),{recursive:true});writeFileSync(target,readRegular(join(root,r.path)));}
// These files are evidence, not server configuration; don't emit .htaccess or sitemap.xml.
writeFileSync(join(out,'review-manifest.json'),JSON.stringify(manifest,null,2)+'\n');
writeFileSync(join(out,'future-sitemap.review.xml'),xml);
writeFileSync(join(out,'README.txt'),'REVIEW ONLY – DO NOT DEPLOY. All HTML remains noindex. Shared assets and German production pages are intentionally not bundled. The future sitemap is not active. No server changes performed.\n');
assert.equal(scan(join(out,'site')).length,244);
for(const r of rows)assert.equal(hash(readRegular(join(out,'site',r.path))),r.sha256);
console.log('Multilingual IONOS offline review: '+rows.length+' protected nested HTML files, '+shared.length+' German comparison entries, '+locs.length+' future sitemap URLs. Deployment disabled.');
