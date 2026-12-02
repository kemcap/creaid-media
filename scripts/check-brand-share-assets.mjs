import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(p);
const pages=JSON.parse(read('src/_data/pages.json'));
for(const [key,meta] of Object.entries(pages)){
 const html=read('dist/'+key+'.html').toString('utf8');
 const isBrand=!meta.isPost&&meta.shareImage==='https://creaid-media.de/assets/creaid-media-logo.webp';
 const expected=isBrand?'https://creaid-media.de/assets/creaid-social-thumbnail.png':meta.shareImage;
 assert.ok(html.includes('<link rel="icon" type="image/png" sizes="96x96" href="/assets/creaid-favicon.png">'),key+' favicon');
 assert.ok(html.includes('<meta property="og:image" content="'+expected+'">'),key+' OG image');
 assert.ok(html.includes('<meta name="twitter:image" content="'+expected+'">'),key+' Twitter image');
}
for(const [name,w,h] of [['creaid-favicon.png',96,96],['creaid-social-thumbnail.png',1200,630]]){
 const p=read('dist/assets/'+name);assert.equal(p.subarray(0,8).toString('hex'),'89504e470d0a1a0a');assert.equal(p.readUInt32BE(16),w);assert.equal(p.readUInt32BE(20),h);
}
console.log('PASS: favicon and social sharing metadata across all '+Object.keys(pages).length+' pages, blog images preserved.');
