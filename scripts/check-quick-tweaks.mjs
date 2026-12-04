import assert from 'node:assert/strict';
import {existsSync, readFileSync, readdirSync} from 'node:fs';

const read = path => readFileSync(path, 'utf8');
const layout = read('src/_includes/layouts/base.njk');
const css = read('public/assets/quick-tweaks.css');
const js = read('public/assets/quick-tweaks.js');
const home = read('src/pages/index.njk');

assert.ok(layout.includes('<link rel="stylesheet" href="/assets/quick-tweaks.css">'),
  'Quick CSS must be linked from the shared layout');
assert.ok(layout.includes('<script defer src="/assets/quick-tweaks.js"></script>'),
  'Quick JS must be linked from the shared layout');
assert.ok(css.includes('--cm-plus-rotation-degrees-per-pixel: 0.18'),
  'Plus rotation speed must remain adjustable from the quick CSS surface');
for (const selector of ['.pink-plus', '.plusmark', '.statement-cross', '.contact-graphic > span']) {
  assert.ok(js.includes(selector), 'Missing scroll-rotation target: ' + selector);
}
for (const className of ['pink-plus', 'plusmark', 'statement-cross', 'contact-graphic']) {
  assert.ok(home.includes(className), 'Homepage markup no longer contains ' + className);
}
assert.ok(js.includes("prefers-reduced-motion: reduce"), 'Reduced-motion preference must be respected');
assert.ok(js.includes('window.requestAnimationFrame'), 'Scroll updates must be frame-throttled');
assert.ok(js.includes("window.addEventListener('scroll', schedule, {passive: true})"),
  'Scroll listener must remain passive');
assert.ok(js.includes('window.scrollY * degreesPerPixel'), 'Rotation must track scroll position');
assert.ok(js.includes('plus.style.rotate = angle'), 'Rotation must not alter layout transforms');
assert.ok(!/\b(?:fetch|XMLHttpRequest|WebSocket|EventSource|sendBeacon|localStorage|sessionStorage|indexedDB|eval)\b|document\s*\.\s*cookie|innerHTML|outerHTML|insertAdjacentHTML|https?:\/\/|\blocation\b|Function\s*\(|createElement\s*\(\s*['"]script/i.test(js),
  'Quick JS must remain local and must not inject HTML or access network/storage APIs');
assert.ok(!/@import\b|url\(\s*['"]?\s*(?:https?:)?\/\//i.test(css),
  'Quick CSS must not import or load remote resources');

if (!process.argv.includes('--source-only') && existsSync('dist')) {
  const pages = readdirSync('dist').filter(name => name.endsWith('.html'));
  assert.ok(pages.length > 50, 'Expected the complete generated site');
  for (const name of pages) {
    const html = read('dist/' + name);
    assert.ok(html.includes('/assets/quick-tweaks.css'), name + ': quick CSS missing');
    assert.ok(html.includes('/assets/quick-tweaks.js'), name + ': quick JS missing');
  }
}
console.log('PASS: stable quick-design assets, scroll rotation, reduced motion and shared-page references.');
