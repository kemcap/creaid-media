import assert from 'node:assert/strict';
import { readFile, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { routeFiles } from '../routes.mjs';
import { localePaths } from '../multilingual-release-policy.mjs';

const [before, after, routeFile, output] = process.argv.slice(2);
const origins = [before, after];
assert.ok(output && origins.every(origin => /^https:\/\/127\.0\.0\.1:\d+$/.test(origin)));
const map = JSON.parse(await readFile(routeFile, 'utf8'));
const expected = Object.fromEntries([...Object.entries(routeFiles).map(([url, file]) => [file, url]), ...Object.entries(localePaths())]);
assert.deepEqual(map, expected, 'Browser route inventory differs from release routes');
const routes = Object.values(map);
assert.equal(new Set(routes).size, routes.length);
assert.ok(routes.every(route => /^\/(?:[a-z0-9-]+\/)*(?:[a-z0-9-]+)?$/.test(route)));
const require = process.env.CREAID_BROWSER_TOOLS
  ? createRequire(resolve(process.env.CREAID_BROWSER_TOOLS, 'package.json')) : createRequire(import.meta.url);
const { chromium } = require('playwright');
const { PNG } = require('pngjs');
const pixelmatch = (await import(pathToFileURL(require.resolve('pixelmatch')))).default;
const browser = await chromium.launch({ executablePath: process.env.CREAID_CHROMIUM_BINARY });
const widths = [390, 1440];
const jobs = widths.flatMap(width => routes.map(route => ({ width, route })));
const results = new Array(jobs.length);
let next = 0;

async function initialize(width) {
  const context = await browser.newContext({
    viewport: { width, height: width < 600 ? 844 : 900 }, ignoreHTTPSErrors: true,
    reducedMotion: 'reduce', colorScheme: 'light', locale: 'de-DE', serviceWorkers: 'block',
  });
  await context.route('**/*', request =>
    origins.includes(new URL(request.request().url()).origin) && request.request().method() === 'GET'
      ? request.continue() : request.abort());
  return context;
}

async function capture(page, origin, route) {
  const errors = new Set();
  const onError = error => errors.add('JavaScript: ' + error.message);
  const onResponse = response => {
    const url = new URL(response.url());
    if (url.origin === origin && response.status() >= 400) errors.add(response.status() + ' ' + url.pathname);
  };
  page.on('pageerror', onError);
  page.on('response', onResponse);
  try {
    const response = await page.goto(origin + route, { waitUntil: 'load', timeout: 25000 });
    assert.equal(response.status(), 200);
    assert.equal(page.url(), origin + route);
    await page.evaluate(async () => {
      await document.fonts.ready;
      const visibleImages = [...document.images].filter(img => {
        const box = img.getBoundingClientRect();
        return box.width > 0 && box.height > 0 && box.top < innerHeight && box.bottom > 0;
      });
      await Promise.allSettled(visibleImages.map(img => img.decode()));
    });
    const layout = await page.evaluate(() => ({
      lang: document.documentElement.lang,
      title: document.title,
      h1: [...document.querySelectorAll('h1')].map(node => node.textContent.trim()),
      header: !!document.querySelector('#cm-global-header'),
      footer: !!document.querySelector('#cm-global-footer'),
      overflow: document.documentElement.scrollWidth - innerWidth,
      height: document.documentElement.scrollHeight,
    }));
    assert.ok(layout.header && layout.footer && layout.h1.length);
    const pixels = await page.screenshot({ animations: 'disabled', caret: 'hide', timeout: 15000 });
    return { layout, pixels, errors: [...errors].sort() };
  } finally {
    page.off('pageerror', onError);
    page.off('response', onResponse);
  }
}

try {
  await Promise.all(Array.from({ length: 6 }, async () => {
    let contexts = [];
    let pages;
    let currentWidth;
    try {
      while (next < jobs.length) {
        const index = next++;
        const { width, route } = jobs[index];
        if (currentWidth !== width) {
          await Promise.all(contexts.map(context => context.close()));
          contexts = await Promise.all(origins.map(() => initialize(width)));
          pages = await Promise.all(contexts.map(context => context.newPage()));
          currentWidth = width;
        }
        try {
          const [left, right] = await Promise.all(pages.map((page, i) => capture(page, origins[i], route)));
          assert.deepEqual(right.layout, left.layout, 'Layout and content metrics');
          assert.deepEqual(right.errors, left.errors, 'Browser or asset errors');
          let changedPixels = 0;
          if (!left.pixels.equals(right.pixels)) {
            const a = PNG.sync.read(left.pixels);
            const b = PNG.sync.read(right.pixels);
            changedPixels = pixelmatch(a.data, b.data, null, a.width, a.height, { threshold: 0.1 });
            assert.ok(changedPixels / (a.width * a.height) <= 0.005, 'More than 0.5% of viewport pixels differ');
          }
          results[index] = { width, route, changedPixels, sharedErrors: left.errors };
        } catch (error) {
          results[index] = { width, route, error: error.message };
        }
      }
    } finally {
      await Promise.all(contexts.map(context => context.close()));
    }
  }));
} finally {
  await browser.close();
}
await writeFile(output, JSON.stringify(results, null, 2) + '\n', { flag: 'wx' });
const failures = results.filter(row => row.error);
console.log(JSON.stringify({ routes: routes.length, viewports: widths, captures: jobs.length * 2,
  passedPairs: jobs.length - failures.length, sampleFailures: failures.slice(0, 12) }, null, 2));
process.exitCode = failures.length ? 1 : 0;
