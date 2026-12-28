// Final multilingual production artifact: keep all pre-existing German QA,
// then extend the exact normal/cache build and verify before its digest.
import assert from 'node:assert/strict';
import {mkdtempSync,cpSync,mkdirSync,readFileSync,writeFileSync,rmSync,existsSync,renameSync} from 'node:fs';
import {join,resolve} from 'node:path';
import {execFileSync} from 'node:child_process';
import {releaseConfig} from './multilingual-release-policy.mjs';
import {pairs} from './multilingual.mjs';
if(!releaseConfig.enabled){console.log('Multilingual production disabled.');process.exit(0)}
const repo=process.cwd(),temp=mkdtempSync(join(repo,'.locale-release-'));
const env={...process.env,CREAID_MULTILINGUAL_RELEASE:'1',CREAID_MULTILINGUAL_REHEARSAL:'0'};
const run=(p,cwd=temp)=>execFileSync(process.execPath,[resolve(repo,p)],{cwd,stdio:'inherit',env});
const read=p=>readFileSync(p,'utf8');
function strip(html){
 return html.replace(/    <nav class="cm-language-picker"[^>]*>[\s\S]*?<\/nav>\n/g,'').replace(/  <link rel="alternate" hreflang="[^"]+" href="[^"]+">\n/g,'');
}
try{
 assert.ok(existsSync('dist/.htaccess')&&existsSync('preview-cache-package/site/.htaccess'),'Run verified German build first');
 execFileSync('npm',['run','build'],{cwd:repo,stdio:'inherit',env:{...process.env,CREAID_MULTILINGUAL_PREVIEW:'1'}});
 cpSync('dist-multilingual-preview',join(temp,'dist'),{recursive:true,errorOnExist:true,force:false});
 mkdirSync(join(temp,'src'),{recursive:true});
 cpSync('src/_data',join(temp,'src/_data'),{recursive:true});
 mkdirSync(join(temp,'docs/multilingual'),{recursive:true});
 mkdirSync(join(temp,'public'),{recursive:true});
 cpSync('public/googlebe886e4ffe949365.html',join(temp,'public/googlebe886e4ffe949365.html'));
 for(const f of ['docs/CreAid-Media-Style-Guide.html','docs/sitemap-kandidat-nach-freigabe.xml','docs/multilingual/sitemap-candidate.xml'])cpSync(f,join(temp,f));
 execFileSync('python3',[resolve(repo,'scripts/optimize-preview-images.py')],{cwd:temp,stdio:'inherit'});
 run('.github/scripts/prepare-ionos.mjs');
 run('.github/scripts/prepare-preview-cache.mjs');
 run('.github/scripts/prepare-production-indexing.mjs');
 run('.github/scripts/prepare-multilingual-indexing.mjs');
 for(const dir of ['dist','preview-cache-package/site']){
   for(const key of Object.keys(pairs)){
     const path=key+'.html';
     assert.equal(strip(read(join(temp,dir,path))),read(join(repo,dir,path)),'German production HTML changed beyond picker and hreflang: '+dir+'/'+path);
   }
 }
 run('scripts/check-multilingual-production.mjs');
 execFileSync('python3',[resolve(repo,'scripts/test-production-hosts.py')],{cwd:temp,stdio:'inherit'});
 // No server interaction. Replace the runner's artifacts only after every test.
 for(const p of ['dist','preview-cache-package','ionos-deploy-manifest.json']){
   rmSync(join(repo,p),{recursive:true,force:true});renameSync(join(temp,p),join(repo,p));
 }
 console.log('Verified multilingual production artifact ready for existing digest and uploader; no deployment in this step.');
}finally{rmSync(temp,{recursive:true,force:true})}
