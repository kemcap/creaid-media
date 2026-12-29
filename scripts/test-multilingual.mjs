import assert from 'node:assert/strict';
import {existsSync,readFileSync} from 'node:fs';
import {join} from 'node:path';
import {pairs,publicUrl,localeHref,localeLinkText,localeLanguage,localeOg,localeSwitchHref,localeSwitchLinks,localeCanonical,previewPairs,localeAlternates,seoCandidateKeys,germanOnlySeoCandidateKeys,localeStructuredData,localizeRenderedPageLinks,omitLocalizedCalculator} from './multilingual.mjs';
const read=p=>readFileSync(p,'utf8');
// Keep strict byte-for-byte checks while printing useful bounded context.
function normalizeGlobalStyles(html) {
  const globalLine = /^  <link rel="stylesheet" href="\/assets\/(?:global-styles|audit|global-shell|hero-balance|ux-phase1|content-phase3|qa-phase4|heading-semantics|brand-motion)\.css">$/;
  const lines = html.split('\n');
  const normalized = [];
  for (let i = 0; i < lines.length;) {
    if (!globalLine.test(lines[i])) { normalized.push(lines[i++]); continue; }
    while (i < lines.length && globalLine.test(lines[i])) i++;
    while (i < lines.length && lines[i].trim() === '') i++;
    normalized.push('__GLOBAL_STYLES_BUNDLE__');
  }
  return normalized.join('\n');
}
function assertSameHtml(actual, expected, label) {
  if (actual === expected) return;
  let at = 0;
  const limit = Math.min(actual.length, expected.length);
  while (at < limit && actual[at] === expected[at]) at++;
  assert.fail(label + ' at offset ' + at + '\nActual: ' + JSON.stringify(actual.slice(Math.max(0,at-80),at+180)) + '\nExpected: ' + JSON.stringify(expected.slice(Math.max(0,at-80),at+180)));
}

const routes=JSON.parse(read('src/_data/routes.json'));
assert.equal(Object.keys(pairs).length,Object.keys(routes).length);
for(const [key,path] of Object.entries(routes)){assert.equal(pairs[key].de,path,key);assert.ok(Object.hasOwn(pairs[key],'tr')&&Object.hasOwn(pairs[key],'en'));}
const active=previewPairs();
assert.equal(new Set(active.map(p=>p.href)).size,active.length);
assert.ok(active.every(p=>/^\/(?:tr|en)\/(?:[a-z0-9-]+\/)*$/.test(p.href)));

// Phase 3 consolidated translation coverage gate.
const coverage=JSON.parse(read('docs/multilingual/phase-3-coverage.json'));
assert.equal(coverage.scope,244);
assert.equal(active.length,coverage.scope,'Incomplete localized route inventory');
assert.equal(Object.keys(coverage.routes).length,Object.keys(routes).length);
for(const pair of active){
  const status=coverage.routes[pair.key]?.[pair.lang];
  assert.ok(['body-translated','shell-translated'].includes(status),'Pending or unknown translation: '+pair.key+' '+pair.lang);
  assert.ok(existsSync('src'+pair.href+'index.njk')||existsSync('src'+pair.href.replace(/\/$/,'')+'.njk'),'Missing localized source: '+pair.href);
}

assert.equal(localeLanguage(undefined),'de');
assert.equal(localeOg('tr'),'tr_TR');
assert.equal(localeOg('en'),'en_GB');
assert.equal(localeHref('/webdesign?ref=1#top','tr'),'/tr/web-tasarim/?ref=1#top');
assert.equal(localeHref('/webdesign?ref=1#top','en'),'/en/web-design/?ref=1#top');
assert.equal(localeHref('/webdesign','de'),'/webdesign');
assert.equal(localeHref('/unmapped-test-path','tr'),'/unmapped-test-path');
assert.equal(localeLinkText('Kontakt','/unmapped-test-path','tr'),'İletişim (DE)');
assert.equal(localeLinkText('Kontakt','/unmapped-test-path','en'),'Contact (DE)');
assert.equal(localeLinkText('Webdesign und Entwicklung','/webdesign','tr'),'Web Tasarım ve Geliştirme');
assert.equal(localeLinkText('Webdesign und Entwicklung','/webdesign','en'),'Web Design & Development');
assert.equal(localeSwitchHref('webdesign','tr'),'/webdesign');
assert.equal(localeSwitchHref('unmapped-test-key','de'),null);
assert.deepEqual(localeSwitchLinks('webdesign','en').map(x=>x.lang),['de','tr']);
assert.equal(localeCanonical('https://creaid-media.de/webdesign','webdesign','de'),'https://creaid-media.de/webdesign');
assert.equal(publicUrl('index','tr'),'https://creaid-media.de/tr/');
assert.equal(publicUrl('index','en'),'https://creaid-media.de/en/');
assert.equal(publicUrl('webdesign','tr',{turkishOrigin:'https://example.com.tr'}),'https://example.com.tr/web-tasarim/');
assert.equal(publicUrl('webdesign','en',{englishOrigin:'https://example.com'}),'https://example.com/web-design/');
assert.throws(()=>publicUrl('webdesign','tr',{turkishOrigin:'http://example.com.tr'}));
assert.equal(publicUrl('unmapped-test-key','tr'),null);
assert.equal(publicUrl('unmapped-test-key','en'),null);

const seoKeys=seoCandidateKeys();
assert.equal(seoKeys.length,118,'Unexpected release candidate route count');
assert.equal(new Set(seoKeys).size,seoKeys.length);
const germanOnly=germanOnlySeoCandidateKeys();
assert.deepEqual(germanOnly,['webdesign-fotografen','fallstudie-bauart','fallstudie-gala-show','fallstudie-harika-seyler','fallstudie-pixeldreams']);
assert.deepEqual(localeAlternates('webdesign-fotografen'),[]);
assert.equal(publicUrl('webdesign-fotografen','tr'),null);
assert.equal(publicUrl('webdesign-fotografen','en'),null);
const candidateXml=read('docs/multilingual/sitemap-candidate.xml');
const xmlEscape=s=>s.replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;').replaceAll('>','&gt;');
const expectedXml='<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">\n'+seoKeys.flatMap(key=>['de','tr','en'].map(lang=>'  <url>\n    <loc>'+xmlEscape(publicUrl(key,lang))+'</loc>\n'+localeAlternates(key).map(a=>'    <xhtml:link rel="alternate" hreflang="'+a.lang+'" href="'+xmlEscape(a.href)+'"/>').join('\n')+'\n  </url>')).concat(germanOnly.map(key=>'  <url>\n    <loc>'+xmlEscape(publicUrl(key,'de'))+'</loc>\n  </url>')).join('\n')+'\n</urlset>\n';
assert.equal(candidateXml,expectedXml,'Multilingual sitemap candidate differs from canonical route groups');
for(const key of Object.keys(routes)){
  const alts=localeAlternates(key);
  assert.equal(alts.length,seoKeys.includes(key)?4:0);
  if(alts.length){assert.deepEqual(alts.map(a=>a.lang),['de','tr','en','x-default']);assert.equal(alts[3].href,publicUrl(key,'de'));}
}
function alternateMarkup(key){return localeAlternates(key).map(a=>'  <link rel="alternate" hreflang="'+a.lang+'" href="'+a.href+'">\n').join('');}
function assertAlternates(html,key){
  const actual=[...html.matchAll(/  <link rel="alternate" hreflang="[^"]+" href="[^"]+">\n/g)].map(m=>m[0]).join('');
  assert.equal(actual,alternateMarkup(key),'Unexpected hreflang group '+key);
  return actual ? html.replace(actual,'') : html;
}


const sourcePages=JSON.parse(read('src/_data/pages.json'));
for(const key of Object.keys(routes)){
  for(const lang of ['tr','en']){
    const meta={title:'Local title | CreAid-Media',description:'Local description',shareImage:'https://creaid-media.de/assets/example.webp'};
    const raw=localeStructuredData(meta,key,lang,sourcePages[key]);
    if(!seoKeys.includes(key)){assert.equal(raw,'');continue;}
    const schema=JSON.parse(raw);
    assert.equal(schema.url,publicUrl(key,lang));
    assert.equal(schema.inLanguage,lang);
    assert.equal(schema.description,meta.description);
    assert.equal(schema.headline||schema.name,'Local title');
    assert.ok(schema['@id'].startsWith(schema.url+'#'));
  }
}
assert.equal(localeStructuredData({structuredData:'original'},'index','de',{}),'original');


const keywordMap=JSON.parse(read('docs/multilingual/phase-4-keyword-map.json'));
assert.deepEqual(Object.keys(keywordMap.routes).sort(),Object.keys(routes).sort());
for(const lang of ['tr','en']){
  const selected=Object.values(keywordMap.routes).map(row=>row[lang]?.keyword).filter(Boolean);
  assert.equal(selected.length,seoKeys.length);
  assert.equal(new Set(selected).size,selected.length,'Duplicate primary keyword: '+lang);
}
const anchorSample='<a href="/webdesign?x=1#top">A</a><a href="/webdesign" hreflang="de">DE</a><a href="/angebot/">Offer</a><a href="#top">Top</a><script>const a = \'<a href="/webdesign">X</a>\';</script>';
assert.equal(localizeRenderedPageLinks(anchorSample,'en'),anchorSample.replace('href="/webdesign?x=1#top"','href="/en/web-design/?x=1#top"'));
assert.equal(localizeRenderedPageLinks(anchorSample,'de'),anchorSample);

const calcExample='<div class="hero-actions"><a href="/kontakt">Contact</a><a href="/angebot/">Estimate</a></div>';
assert.equal(omitLocalizedCalculator(calcExample,'en'),'<div class="hero-actions"><a href="/kontakt">Contact</a></div>');
assert.equal(omitLocalizedCalculator(calcExample,'de'),calcExample);
assert.equal(omitLocalizedCalculator('<div class="cm-pricing__calculator"><div class="cm-pricing__calculator-copy"><p>Estimate</p></div><a href="/angebot/">Estimate</a></div>','tr'),'');
if(process.argv.includes('--built')){
  const baseline=process.env.CREAID_DE_BASELINE_DIST;
  assert.ok(baseline,'Set CREAID_DE_BASELINE_DIST');
  for(const lang of ['tr','en'])assert.ok(!existsSync('dist/'+lang),'Localized drafts must not exist in default build');
  // Reviewed German addition: four case studies and the five pages that link to them.
  // Applies only while the baseline predates the case studies; afterwards every page is compared again.
  const addsCaseStudies=!existsSync(join(baseline,'fallstudie-bauart.html'));
  const caseStudyChanges=new Set(addsCaseStudies?['fallstudie-bauart','fallstudie-gala-show','fallstudie-harika-seyler','fallstudie-pixeldreams','referenzen','webdesign','webdesign-handwerker','webdesign-fotografen','seo-content-marketing']:[]);
  for(const key of Object.keys(routes)){
    const name=key+'.html';
    const normal=read(join('dist',name));
    const baselineHtml=caseStudyChanges.has(key)?normal:read(join(baseline,name));
    // The approved local-language preference disclosure is the sole German content addition.
    const preferenceDisclosure="<p>Bei einer ausdrücklich gewählten Website-Sprache speichern wir das Sprachkürzel (de, tr oder en) lokal in Ihrem Browser unter dem Schlüssel creaid-language-preference-v1, damit Ihre Auswahl bei einem späteren Besuch berücksichtigt wird. Die Einstellung verbleibt auf Ihrem Gerät, bis Sie sie ändern oder den lokalen Website-Speicher löschen. Die automatische Sprachauswahl auf der Startseite nutzt die Browsersprache; es erfolgt keine Standortbestimmung oder Übermittlung dieser Einstellung an Dritte.</p>";
    if(key==='datenschutz'&&!baselineHtml.includes(preferenceDisclosure)){
      assert.ok(normal.includes(preferenceDisclosure),'Missing local preference disclosure');
      assertSameHtml(normalizeGlobalStyles(normal.replace(preferenceDisclosure,'')),normalizeGlobalStyles(baselineHtml),'German privacy baseline changed beyond language disclosure and approved CSS bundle');
    }else assertSameHtml(normalizeGlobalStyles(normal),normalizeGlobalStyles(baselineHtml),'German baseline changed beyond approved CSS bundle: '+name);
    const preview=read(join('dist-multilingual-preview',name));
    const switches=[...preview.matchAll(/<a class="cm-header__link cm-language-switch"[^>]*>[^<]*<\/a>\n/g)];
    const expected=localeSwitchLinks(key,'de').length;
    assert.equal(switches.length,expected,'Unexpected DE switch count '+key);
    assert.ok(preview.includes('<span class="cm-language-current" lang="de" aria-current="true">DE</span>'));
    const without=preview.replace(/    <nav class="cm-language-picker"[^>]*>[\s\S]*?<\/nav>\n/g,'');
    assert.ok(!normal.includes('<link rel="alternate" hreflang='),'Standard German build must not expose hreflang '+key);
    assertSameHtml(assertAlternates(without,key),normal,'German preview changed beyond approved switch and hreflang: '+name);
  }
  for(const pair of active){
    const html=read('dist-multilingual-preview'+pair.href+'index.html');
    assert.ok(html.includes('<html lang="'+pair.lang+'">'));
    assert.match(html,/name="robots" content="noindex,nofollow,noarchive"/);
    assert.ok(html.includes('rel="canonical" href="'+publicUrl(pair.key,pair.lang)+'"'));
    assert.ok(html.includes('property="og:locale" content="'+localeOg(pair.lang)+'"'));
    for(const link of localeSwitchLinks(pair.key,pair.lang))assert.ok(html.includes('href="'+link.href+'" lang="'+link.lang+'" hreflang="'+link.lang+'"'));
    assert.equal([...html.matchAll(/class="cm-header__link cm-language-switch"/g)].length,localeSwitchLinks(pair.key,pair.lang).length);
    assert.ok(html.includes('<span class="cm-language-current" lang="'+pair.lang+'" aria-current="true">'+pair.lang.toUpperCase()+'</span>'));
    assert.ok(!html.includes('tracking-engine.js'));
    assertAlternates(html,pair.key);
    assert.doesNotMatch(html,/<a\b[^>]*\bhref=["'](?:https:\/\/creaid-media\.de)?\/angebot\/?(?:[?#][^"']*)?["']/i,'Parked calculator link: '+pair.href);
    assert.equal(localizeRenderedPageLinks(html,pair.lang),html,'Unlocalised mapped page anchor: '+pair.href);
    const schemas=[...html.matchAll(/<script type="application\/ld\+json" data-creaid-localized-schema>([\s\S]*?)<\/script>/g)];
    assert.equal(schemas.length,seoKeys.includes(pair.key)?1:0,'Localized schema count: '+pair.href);
    if(schemas.length){
      const schema=JSON.parse(schemas[0][1]);
      assert.equal(schema.url,publicUrl(pair.key,pair.lang));
      assert.equal(schema.inLanguage,pair.lang);
      assert.ok(schema.name||schema.headline);
      assert.ok(schema.description);
    }
  }
}
console.log('Multilingual checks passed: '+Object.keys(pairs).length+' mapped DE routes, '+active.length+' isolated localized routes.');
