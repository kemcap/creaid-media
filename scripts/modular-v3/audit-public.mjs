import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { writeFile } from 'node:fs/promises';
import { DomUtils, parseDocument } from 'htmlparser2';
import { languages, localeAlternates, pairs, publicUrl, seoCandidateKeys, germanOnlySeoCandidateKeys } from '../multilingual.mjs';

const production = 'https://creaid-media.de';
const preview = 'https://vorschau.creaid-media.de';
const [origin, output] = process.argv.slice(2);
assert.ok([production, preview].includes(origin) && output,
  'Usage: node scripts/modular-v3/audit-public.mjs <production or preview origin> <new report.json>');

const indexable = new Set([...seoCandidateKeys(), ...germanOnlySeoCandidateKeys()]);
const routes = Object.keys(pairs).flatMap(key => languages.filter(lang => pairs[key][lang]).map(lang => {
  const canonical = publicUrl(key, lang);
  assert.ok(canonical, key + ' missing ' + lang);
  return { key, lang, canonical, path: new URL(canonical).pathname };
}));
assert.equal(new Set(routes.map(route => route.path)).size, routes.length);
const expectedSitemap = routes.filter(route => indexable.has(route.key)).map(route => route.canonical).sort();
assert.equal(expectedSitemap.length, seoCandidateKeys().length * languages.length + germanOnlySeoCandidateKeys().length);

async function get(path) {
  let failure;
  for (let attempt = 0; attempt < 3; attempt++) {
    try {
      const response = await fetch(origin + path, {
        redirect: 'manual',
        headers: { 'Accept-Language': 'de-DE,de;q=0.9', 'User-Agent': 'CreAid-Release-QA/1.0' },
        signal: AbortSignal.timeout(20000),
      });
      if (![429, 502, 503, 504].includes(response.status)) return response;
      await response.body?.cancel();
      failure = new Error('HTTP ' + response.status);
    } catch (error) {
      failure = error;
    }
    await new Promise(resolve => setTimeout(resolve, 750 * (attempt + 1)));
  }
  throw failure;
}

async function inspect({ key, lang, canonical, path }) {
  const response = await get(path);
  const bytes = Buffer.from(await response.arrayBuffer());
  const html = bytes.toString('utf8');
  assert.equal(response.status, 200, 'canonical HTTP status');
  assert.match(response.headers.get('content-type') || '', /^text\/html\b/i);
  assert.doesNotMatch(html, /<!--\s*#(?:include|set|if)\b|\[an error occurred while processing this directive\]/i);
  const document = parseDocument(html);
  const tags = (tag, predicate = () => true) =>
    DomUtils.findAll(node => node.name === tag && predicate(node.attribs), document.children);
  const attributes = (tag, attr, value, field) => tags(tag, a => a[attr] === value).map(n => n.attribs[field]);
  assert.deepEqual(tags('html').map(n => n.attribs.lang), [lang], 'HTML language');
  assert.deepEqual(attributes('link', 'rel', 'canonical', 'href'), [canonical], 'canonical');
  const robots = attributes('meta', 'name', 'robots', 'content');
  assert.deepEqual(robots, [indexable.has(key) ? 'index,follow' : 'noindex,nofollow,noarchive'], 'meta robots');
  const robotsHeader = response.headers.get('x-robots-tag') || '';
  if (origin === preview) assert.match(robotsHeader, /\bnoindex\b/i);
  else if (indexable.has(key)) assert.doesNotMatch(robotsHeader, /\bnoindex\b|\bnone\b/i);
  const alternates = tags('link', a => a.rel === 'alternate' && a.hreflang)
    .map(n => ({ lang: n.attribs.hreflang, href: n.attribs.href }));
  assert.deepEqual(alternates, localeAlternates(key), 'hreflang');
  assert.ok(tags('title').some(n => DomUtils.textContent(n).trim()), 'empty title');
  assert.ok(tags('h1').some(n => DomUtils.textContent(n).trim()), 'empty H1');
  for (const script of tags('script', a => a.type === 'application/ld+json')) {
    JSON.parse(DomUtils.textContent(script));
  }
  return { path, status: response.status, lang, indexable: indexable.has(key),
    sha256: createHash('sha256').update(bytes).digest('hex') };
}

const results = [];
let next = 0;
await Promise.all(Array.from({ length: 6 }, async () => {
  while (next < routes.length) {
    const i = next++;
    try {
      results[i] = await inspect(routes[i]);
    } catch (error) {
      results[i] = { path: routes[i].path, error: error.message };
    }
  }
}));

const siteChecks = [];
for (const [path, verify] of [
  ['/robots.txt', body => {
    const denyAll = /^Disallow:[ \t]*\/[ \t]*$/im;
    if (origin === preview) {
      assert.match(body, /^User-agent:[ \t]*\*[ \t]*$/im);
      assert.match(body, denyAll);
    } else {
      assert.match(body, /^Sitemap:\s*https:\/\/creaid-media\.de\/sitemap\.xml\s*$/im);
      assert.doesNotMatch(body, denyAll);
    }
  }],
  ['/sitemap.xml', body => {
    const entries = [...body.matchAll(/<loc>([^<]+)<\/loc>/g)].map(match => match[1]).sort();
    assert.deepEqual(entries, expectedSitemap, 'sitemap URLs');
  }],
]) {
  try {
    const response = await get(path);
    const body = await response.text();
    assert.equal(response.status, 200);
    verify(body);
    siteChecks.push({ path, status: response.status });
  } catch (error) {
    siteChecks.push({ path, error: error.message });
  }
}

const failures = [...results, ...siteChecks].filter(result => result.error);
await writeFile(output, JSON.stringify({ origin, routes: results, siteChecks }, null, 2) + '\n', { flag: 'wx' });
console.log(JSON.stringify({ origin, routes: routes.length, passed: results.filter(row => !row.error).length,
  expectedSitemapEntries: expectedSitemap.length, failures: failures.slice(0, 15) }, null, 2));
process.exitCode = failures.length ? 1 : 0;
