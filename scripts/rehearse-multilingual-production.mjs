// Rehearse the complete normal/cache production transformation in a disposable
// local directory. Never publish or export the simulated indexable HTML.
import assert from 'node:assert/strict';
import {mkdtempSync,cpSync,mkdirSync,readFileSync,writeFileSync,rmSync,existsSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,resolve} from 'node:path';
import {execFileSync} from 'node:child_process';
import {pairs,previewPairs,seoCandidateKeys,germanOnlySeoCandidateKeys,publicUrl,localeAlternates} from './multilingual.mjs';
const repo=process.cwd(),temp=mkdtempSync(join(tmpdir(),'creaid-release-rehearsal-'));
const read=p=>readFileSync(p,'utf8');
const tag='name="robots" content="noindex,nofollow,noarchive"';
const active='name="robots" content="index,follow"';
const langPaths=Object.fromEntries(previewPairs().map(p=>[p.href.slice(1)+'index.html',p.href]));
const germanOnly=germanOnlySeoCandidateKeys();
const eligible=new Set([...seoCandidateKeys(),...germanOnly]);
const pageCount=366+germanOnly.length,sitemapCount=354+germanOnly.length;
const report={mode:'local-rehearsal-only',deploymentAllowed:false,normal:null,cache:null};
const esc=s=>s.replaceAll('.','\\.');
const run=p=>execFileSync(process.execPath,[resolve(repo,p)],{cwd:temp,stdio:'inherit',env:{...process.env,CREAID_MULTILINGUAL_RELEASE:'1',CREAID_MULTILINGUAL_REHEARSAL:'1'}});
try{
  cpSync('dist-multilingual-preview',join(temp,'dist'),{recursive:true,errorOnExist:true,force:false});
  mkdirSync(join(temp,'src'),{recursive:true});
  cpSync('src/_data',join(temp,'src/_data'),{recursive:true});
  mkdirSync(join(temp,'docs'),{recursive:true});
  for(const f of ['docs/CreAid-Media-Style-Guide.html','docs/sitemap-kandidat-nach-freigabe.xml'])cpSync(f,join(temp,f));
  mkdirSync(join(temp,'docs/multilingual'),{recursive:true});
  cpSync('docs/multilingual/sitemap-candidate.xml',join(temp,'docs/multilingual/sitemap-candidate.xml'));
  run('.github/scripts/prepare-ionos.mjs');
  const manifest=JSON.parse(read(join(temp,'ionos-deploy-manifest.json')));
  assert.equal(manifest.pages.length,pageCount);
  assert.equal(new Set(manifest.pages).size,pageCount);
  assert.deepEqual(manifest.localeRoutes,langPaths);
  run('.github/scripts/prepare-preview-cache.mjs');
  run('.github/scripts/prepare-production-indexing.mjs');
  run('.github/scripts/prepare-multilingual-indexing.mjs');
  const xml=read('docs/multilingual/sitemap-candidate.xml');
  const future=[...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort();
  assert.equal(future.length,sitemapCount);
  for(const [mode,dir] of [['normal','dist'],['cache','preview-cache-package/site']]){
    const root=join(temp,dir);
    assert.deepEqual([...read(join(root,'sitemap.xml')).matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort(),future);
    const indexed=previewPairs().filter(({href})=>read(join(root,href.slice(1)+'index.html')).includes(active)).length;
    const excluded=244-indexed;
    for(const key of Object.keys(pairs)){
      for(const lang of ['de','tr','en'].filter(lang=>pairs[key][lang])){
        const file=lang==='de'?key+'.html':lang+pairs[key][lang]+'index.html';
        const html=read(join(root,file));
        assert.ok(html.includes(eligible.has(key)?active:tag),'Wrong simulated policy: '+file);
        assert.ok(html.includes('<span data-creaid-preview-notice hidden></span>'),'Release footer marker '+file);
        assert.ok(html.includes('rel="canonical" href="'+publicUrl(key,lang)+'"'));
        const actual=[...html.matchAll(/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/g)].map(m=>({lang:m[1],href:m[2]}));
        assert.deepEqual(actual,localeAlternates(key),'Nonreciprocal alternates: '+file);
      }
    }
    assert.deepEqual([...read(join(root,'sitemap.xml')).matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort(),future);
    const policy=read(join(root,'.htaccess'));
    assert.ok(policy.includes("expr=%{HTTP_HOST} != 'creaid-media.de'"));
    assert.ok(policy.includes('# BEGIN CREAID CANONICAL HOST'));
    assert.ok(policy.includes('# BEGIN CREAID LOCALE ROUTES'));
    assert.equal((policy.match(/^RewriteRule \^\(\?:tr\|en\)/gm)||[]).length,0,'Wildcard locale scope forbidden');
    assert.equal(indexed,236);assert.equal(excluded,8);
    report[mode]={pages:pageCount,localeIndexedInSimulation:indexed,localeExcluded:excluded,sitemapUrls:future.length};
  }
  assert.ok(!existsSync('dist/tr')&&!existsSync('dist/en'),'German normal output changed');
  mkdirSync('qa-multilingual',{recursive:true});
  writeFileSync('qa-multilingual/production-rehearsal.json',JSON.stringify(report,null,2)+'\n');
  console.log('Production rehearsal passed: both build variants, '+pageCount+' pages each, '+sitemapCount+' proposed indexable URLs; no deployment.');
}finally{rmSync(temp,{recursive:true,force:true});}
