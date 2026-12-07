// Rehearse the complete normal/cache production transformation in a disposable
// local directory. Never publish or export the simulated indexable HTML.
import assert from 'node:assert/strict';
import {mkdtempSync,cpSync,mkdirSync,readFileSync,writeFileSync,rmSync,existsSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,resolve} from 'node:path';
import {execFileSync} from 'node:child_process';
import {pairs,previewPairs,seoCandidateKeys,publicUrl,localeAlternates} from './multilingual.mjs';
const repo=process.cwd(),temp=mkdtempSync(join(tmpdir(),'creaid-release-rehearsal-'));
const read=p=>readFileSync(p,'utf8');
const tag='name="robots" content="noindex,nofollow,noarchive"';
const active='name="robots" content="index,follow"';
const langPaths=Object.fromEntries(previewPairs().map(p=>[p.href.slice(1)+'index.html',p.href]));
const eligible=new Set(seoCandidateKeys());
const report={mode:'local-rehearsal-only',deploymentAllowed:false,normal:null,cache:null};
const esc=s=>s.replaceAll('.','\\.');
const run=p=>execFileSync(process.execPath,[resolve(repo,p)],{cwd:temp,stdio:'inherit',env:{...process.env,CREAID_MULTILINGUAL_RELEASE:'0'}});
try{
  cpSync('dist-multilingual-preview',join(temp,'dist'),{recursive:true,errorOnExist:true,force:false});
  mkdirSync(join(temp,'src'),{recursive:true});
  cpSync('src/_data',join(temp,'src/_data'),{recursive:true});
  mkdirSync(join(temp,'docs'),{recursive:true});
  for(const f of ['docs/CreAid-Media-Style-Guide.html','docs/sitemap-kandidat-nach-freigabe.xml'])cpSync(f,join(temp,f));
  run('.github/scripts/prepare-ionos.mjs');
  const manifestPath=join(temp,'ionos-deploy-manifest.json');
  const original=JSON.parse(read(manifestPath));
  assert.equal(original.pages.length,Object.keys(pairs).length);
  assert.equal(Object.keys(langPaths).length,244);
  const manifest={...original,pages:[...original.pages,...Object.keys(langPaths)],localeRoutes:langPaths};
  assert.equal(new Set(manifest.pages).size,366);
  writeFileSync(manifestPath,JSON.stringify(manifest,null,2));
  // Explicit canonical redirects for the 244 exact nested pages; the root
  // German rewrite and aliases are otherwise untouched.
  const ht=join(temp,'dist/.htaccess');
  const rules=read(ht);
  const marker='RewriteRule ^\\.creaid- [F,END]';
  assert.equal(rules.split(marker).length,2);
  const nested=Object.entries(langPaths).flatMap(([file,path])=>[
    'RewriteCond %{THE_REQUEST} \\s/+'+esc(file)+'(?:[?\\s])',
    'RewriteRule ^'+esc(file)+'$ '+path+' [R=301,END,NE]',
    'RewriteCond %{THE_REQUEST} \\s/+'+esc(path.slice(1,-1))+'(?:[?\\s])',
    'RewriteRule ^'+esc(path.slice(1,-1))+'$ '+path+' [R=301,END,NE]',
    'RewriteRule ^'+esc(path.slice(1))+'$ /'+file+' [END]'
  ]).join('\n');
  writeFileSync(ht,rules.replace(marker,marker+'\n# BEGIN CREAID LOCALE ROUTES\n'+nested+'\n# END CREAID LOCALE ROUTES'));
  run('.github/scripts/prepare-preview-cache.mjs');
  run('.github/scripts/prepare-production-indexing.mjs');
  const xml=read('docs/multilingual/sitemap-candidate.xml');
  const future=[...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort();
  assert.equal(future.length,354);
  for(const [mode,dir] of [['normal','dist'],['cache','preview-cache-package/site']]){
    const root=join(temp,dir);
    const oldSitemap=read(join(root,'sitemap.xml'));
    const actualDE=[...oldSitemap.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort();
    const expectedDE=[...eligible].map(key=>publicUrl(key,'de')).sort();
    assert.deepEqual(actualDE,expectedDE,'German release policy diverged; reconcile before release.');
    let indexed=0,excluded=0;
    for(const {key,lang,href} of previewPairs()){
      const file=join(root,href.slice(1)+'index.html');
      let html=read(file);
      assert.equal(html.split(tag).length,2);
      assert.ok(html.includes('rel="canonical" href="'+publicUrl(key,lang)+'"'));
      // Simulate only the future robots policy. Legal/consent review is not
      // waived; the temporary directory is always deleted.
      if(eligible.has(key)){html=html.replace(tag,active);indexed++;}else excluded++;
      writeFileSync(file,html);
    }
    for(const key of Object.keys(pairs)){
      for(const lang of ['de','tr','en']){
        const file=lang==='de'?key+'.html':lang+pairs[key][lang]+'index.html';
        const html=read(join(root,file));
        assert.ok(html.includes(eligible.has(key)?active:tag),'Wrong simulated policy: '+file);
        assert.ok(html.includes('rel="canonical" href="'+publicUrl(key,lang)+'"'));
        const actual=[...html.matchAll(/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/g)].map(m=>({lang:m[1],href:m[2]}));
        assert.deepEqual(actual,localeAlternates(key),'Nonreciprocal alternates: '+file);
      }
    }
    writeFileSync(join(root,'sitemap.xml'),xml);
    assert.deepEqual([...read(join(root,'sitemap.xml')).matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>m[1]).sort(),future);
    const policy=read(join(root,'.htaccess'));
    assert.ok(policy.includes("expr=%{HTTP_HOST} != 'creaid-media.de'"));
    assert.ok(policy.includes('# BEGIN CREAID CANONICAL HOST'));
    assert.ok(policy.includes('# BEGIN CREAID LOCALE ROUTES'));
    assert.equal((policy.match(/^RewriteRule \^\(\?:tr\|en\)/gm)||[]).length,0,'Wildcard locale scope forbidden');
    assert.equal(indexed,236);assert.equal(excluded,8);
    report[mode]={pages:366,localeIndexedInSimulation:indexed,localeExcluded:excluded,sitemapUrls:future.length};
  }
  assert.ok(!existsSync('dist/tr')&&!existsSync('dist/en'),'German normal output changed');
  mkdirSync('qa-multilingual',{recursive:true});
  writeFileSync('qa-multilingual/production-rehearsal.json',JSON.stringify(report,null,2)+'\n');
  console.log('Production rehearsal passed: both build variants, 366 pages each, 354 proposed indexable URLs; no deployment.');
}finally{rmSync(temp,{recursive:true,force:true});}
