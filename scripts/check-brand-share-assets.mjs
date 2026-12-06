import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const pages = JSON.parse(readFileSync('src/_data/pages.json', 'utf8'));
const cards = JSON.parse(readFileSync('src/_data/socialCards.json', 'utf8'));
const origin = 'https://creaid-media.de';
const brandLogo = origin + '/assets/creaid-media-logo.webp';
const brandThumbnail = '/assets/creaid-social-thumbnail.png';
const cardPaths = new Set();
const escapeAttribute = value => value.replaceAll('&', '&amp;').replaceAll('"', '&quot;');

function checkPng(path, width, height) {
  const png = readFileSync('dist' + path);
  assert.equal(png.subarray(0, 8).toString('hex'), '89504e470d0a1a0a', path);
  assert.equal(png.readUInt32BE(16), width, path + ' width');
  assert.equal(png.readUInt32BE(20), height, path + ' height');
}

for (const [key, card] of Object.entries(cards)) {
  assert.ok(pages[key] && !pages[key].isPost, key + ' must be a non-article page');
  assert.match(card.file, /^\/assets\/social\/[a-z0-9-]+\.png$/);
  assert.ok(card.alt.trim(), key + ' missing share image description');
  assert.ok(!cardPaths.has(card.file), card.file + ' is assigned to multiple pages');
  cardPaths.add(card.file);
  checkPng(card.file, 1200, 630);
}

for (const [key, meta] of Object.entries(pages)) {
  const html = readFileSync('dist/' + key + '.html', 'utf8');
  const card = cards[key];
  const brandFallback = !card && !meta.isPost && meta.shareImage === brandLogo;
  const standardImage = card || brandFallback;
  const image = standardImage ? origin + (card?.file ?? brandThumbnail) : meta.shareImage;
  const alt = standardImage ? card?.alt ?? 'CreAid-Media – magentafarbenes Kreislogo' : meta.shareImageAlt;
  assert.ok(html.includes('<link rel="icon" type="image/png" sizes="96x96" href="/assets/creaid-favicon.png">'), key + ' favicon');
  assert.ok(html.includes('<meta property="og:image" content="' + image + '">'), key + ' Open Graph image');
  assert.ok(html.includes('<meta name="twitter:image" content="' + image + '">'), key + ' Twitter image');
  if (alt) {
    assert.ok(html.includes('<meta property="og:image:alt" content="' + escapeAttribute(alt) + '">'), key + ' Open Graph alt');
    assert.ok(html.includes('<meta name="twitter:image:alt" content="' + escapeAttribute(alt) + '">'), key + ' Twitter alt');
  }
  if (standardImage) {
    for (const [name, value] of Object.entries({ type: 'image/png', width: '1200', height: '630' })) {
      assert.ok(html.includes('<meta property="og:image:' + name + '" content="' + value + '">'), key + ' Open Graph ' + name);
    }
  }
}

checkPng('/assets/creaid-favicon.png', 96, 96);
checkPng(brandThumbnail, 1200, 630);
console.log('PASS: favicon, sharing metadata on ' + Object.keys(pages).length + ' pages, and ' + cardPaths.size + ' dedicated PNG files.');
