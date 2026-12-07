// Add the locale policy after the unchanged, independently protected German
// production-indexing step. The release switch is still locked to rehearsal.
import assert from 'node:assert/strict';
import {readFileSync,writeFileSync} from 'node:fs';
import {join} from 'node:path';
import {multilingualRelease,verifyLocaleTree,localeProductionHTML,rehearsalSitemap} from '../../scripts/multilingual-release-policy.mjs';
import {previewPairs} from '../../scripts/multilingual.mjs';
assert.equal(multilingualRelease,true,'Explicit language policy required');
const dirs=['dist','preview-cache-package/site'];
let expectedXml=null;
for(const dir of dirs){
 const rules=readFileSync(join(dir,'.htaccess'),'utf8');
 assert.ok(rules.includes('# CREAID PRODUCTION INDEXING')&&rules.includes('# BEGIN CREAID LOCALE ROUTES'));
 const de=readFileSync(join(dir,'sitemap.xml'),'utf8');
 const deIndexable=new Set([...de.matchAll(/<loc>([^<]+)<\/loc>/g)].map(m=>{const url=new URL(m[1]);assert.equal(url.origin,'https://creaid-media.de');return url.pathname}));
 const sitemap=rehearsalSitemap(deIndexable);
 if(expectedXml===null)expectedXml=sitemap;else assert.equal(sitemap,expectedXml);
 verifyLocaleTree(dir);
 for(const {key,lang,href} of previewPairs()){
   const file=join(dir,href.slice(1)+'index.html');
   writeFileSync(file,localeProductionHTML(readFileSync(file,'utf8'),key,lang));
 }
 writeFileSync(join(dir,'sitemap.xml'),sitemap);
}
console.log('Extended unchanged German indexing policy with multilingual rehearsal only.');
