import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { parseDocument, DomUtils } from 'htmlparser2';
import { routeFiles } from '../routes.mjs';
import { localePaths } from '../multilingual-release-policy.mjs';

const namespace = 'creaid-ssi-parts';
const hash = value => createHash('sha256').update(value).digest('hex');
const read = path => readFileSync(path, 'utf8');
const classes = node => (node.attribs.class || '').split(/\s+/);
const fullRange = node => [node.startIndex, node.endIndex + 1];
const doc = html => parseDocument(html, { withStartIndices: true, withEndIndices: true });
const tags = (root, match) => DomUtils.findAll(match, root.children);
const globalAssets = [
  ['assets-early', ['fonts.css', 'adaptive-scroll.js']],
  ['assets-styles', ['global-styles.css']],
  ['assets-late', ['quick-tweaks.css', 'audit-navigation.js', 'global-shell.js',
    'service-crosshair.js', 'ux-phase1.js', 'quick-tweaks.js']],
];
const isolation = `# CreAid Modular V3: isolated Apache document root
Options +IncludesNOEXEC
AddOutputFilter INCLUDES .html
SSIETag off
SSILastModified off
RewriteEngine On
RewriteBase /
RewriteCond %{IS_SUBREQ} =false
RewriteRule ^${namespace}(?:/|$) - [F,END]
`;
const isolationHeaders = `
Header always set X-Robots-Tag "noindex, nofollow, noarchive"
<FilesMatch "\\.html$">
  Header unset Cache-Control
  Header always set Cache-Control "no-store"
</FilesMatch>
`;

function ranges(html, page) {
  const root = doc(html);
  const one = (within, match) => {
    const result = tags(within, match);
    assert.equal(result.length, 1, page + ': missing or duplicate SSI component');
    return result[0];
  };
  const byId = id => one(root, node => node.attribs.id === id);
  const language = one(root, node => node.name === 'html').attribs.lang;
  assert.match(language, /^(de|tr|en)$/);
  const header = byId('cm-global-header');
  const pickerMatches = tags(header, node => classes(node).includes('cm-language-picker'));
  assert.ok(pickerMatches.length <= 1, page + ': duplicate language picker');
  const picker = pickerMatches[0] || null;
  const current = tags(header, node => node.attribs['aria-current'] && node.name === 'a')
    .map(node => [node.attribs.href, node.attribs['aria-current']]);
  const headerVariant = hash(JSON.stringify(current)).slice(0, 16);
  const head = one(root, node => node.name === 'head');
  const assetNode = file => one(head, node => {
    const url = node.attribs.href || node.attribs.src || '';
    const [path] = url.split(/[?#]/);
    return path.replace(/\.sha256-[a-f0-9]{64}(?=\.)/, '') === '/assets/' + file;
  });
  const assetRanges = globalAssets.map(([name, files]) => {
    const nodes = files.map(assetNode);
    const start = nodes[0].startIndex;
    const end = nodes.at(-1).endIndex + 1;
    const between = tags(doc(html.slice(start, end)), () => true);
    assert.equal(between.length, nodes.length, page + ': page-specific markup inside ' + name);
    return [name, [start, end]];
  });
  return [
    ...assetRanges,
    ['contactbar-' + language, fullRange(byId('cm-contactbar'))],
    ['header-' + language + '-' + headerVariant, picker
      ? [header.startIndex, picker.startIndex]
      : fullRange(header)],
    ...(picker ? [['language-picker-' + hash(page).slice(0, 16), fullRange(picker)]] : []),
    ['footer-' + language, fullRange(byId('cm-global-footer'))],
  ].sort((left, right) => left[1][0] - right[1][0]);
}

export function assemble(reference, output, manifestPath, { routingOnly = false } = {}) {
  assert.ok(!existsSync(output), 'Use a fresh isolated output directory');
  const routes = new Map(Object.entries(routeFiles).map(([url, file]) => [file, url]));
  for (const [file, url] of Object.entries(localePaths())) routes.set(file, url);
  const manifest = JSON.parse(read(manifestPath));
  assert.deepEqual([...routes.keys()].sort(), [...manifest.pages].sort(), 'SSI page inventory differs from deployment manifest');
  assert.deepEqual(manifest.localeRoutes, localePaths(), 'SSI locale inventory differs from deployment manifest');
  assert.equal(new Set(routes.values()).size, routes.size, 'Duplicate canonical routes');
  assert.equal(routes.get('index.html'), '/', 'Homepage missing');
  assert.ok([...routes].every(([file, url]) => /^(?:[a-z0-9-]+\/)*[a-z0-9-]+\.html$/.test(file)
    && /^\/(?:[a-z0-9-]+\/)*(?:[a-z0-9-]+)?$/.test(url)), 'Unsafe SSI route');
  mkdirSync(join(output, namespace), { recursive: true });
  if (!routingOnly) cpSync(join(reference, 'assets'), join(output, 'assets'), { recursive: true });
  for (const name of ['robots.txt', 'sitemap.xml']) cpSync(join(reference, name), join(output, name));
  const fragments = new Map();
  for (const [page] of routes) {
    const html = read(join(reference, page));
    assert.doesNotMatch(html, /<!--\s*#/);
    let cursor = 0;
    let shell = '';
    for (const [key, [start, end]] of ranges(html, page)) {
      assert.ok(start >= cursor && end > start, page + ': invalid component boundary');
      const content = html.slice(start, end);
      const file = key + '.html';
      if (fragments.has(file)) assert.equal(content, fragments.get(file), page + ': component variant mismatch ' + file);
      else fragments.set(file, content);
      shell += html.slice(cursor, start) + `<!--#include virtual="/${namespace}/${file}" -->`;
      cursor = end;
    }
    const dest = join(output, page);
    mkdirSync(dirname(dest), { recursive: true });
    writeFileSync(dest, shell + html.slice(cursor));
  }
  for (const [file, content] of fragments) writeFileSync(join(output, namespace, file), content);
  writeFileSync(join(output, '.htaccess'), isolation + read(join(reference, '.htaccess')) + isolationHeaders);
  writeFileSync(join(output, '..', 'routes.json'), JSON.stringify(Object.fromEntries(routes)));
  console.log(`${routes.size} pages, ${fragments.size} fragments in ${output}`);
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [, , reference, output, manifest, mode] = process.argv;
  assert.ok(reference && output && manifest && (mode === undefined || mode === '--routing-only'),
    'Usage: package.mjs <rendered-reference> <isolated-site> <manifest> [--routing-only]');
  assemble(reference, output, manifest, { routingOnly: mode === '--routing-only' });
}
