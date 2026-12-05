import assert from 'node:assert/strict';
import {readFileSync,readdirSync,existsSync,statSync} from 'node:fs';
import {routeFiles,redirects} from './routes.mjs';
const read=p=>readFileSync(p,'utf8');
const data=JSON.parse(read('src/_data/pages.json'));
const previewDrafts=JSON.parse(read('src/_data/wordpressPreviewDrafts.json'));
const publishedImports=new Set(JSON.parse(read('src/_data/postsIndex.json')).filter(post=>post.status==='published').map(post=>post.slug));
const editorialLinks=JSON.parse(read('src/_data/editorialLinks.json'));
const standaloneConfigurator=read('backend/pricing-manager/configurator.html');
assert.ok(standaloneConfigurator.includes('<meta name="robots" content="noindex,follow">') && standaloneConfigurator.includes('<title>Projekt konfigurieren · CreAid-Media</title>'), 'Standalone project configurator source missing or not marked noindex');
const aliases=new Map(redirects);
const routes=new Map(Object.entries(routeFiles));
const load=key=>read('dist/'+key);
const htmlByRoute=new Map([...routes].map(([url,file])=>[url,load(file)]));
const assets=readdirSync('public/assets').filter(f=>/\.(?:css|js)$/.test(f));
for(const name of assets)assert.equal(load('assets/'+name),read('public/assets/'+name),'Build modified source asset '+name);
assert.equal(routes.size,Object.keys(data).length,'Route/metadata coverage mismatch');
let linkCount=0,assetCount=0;
const issues=[];
for(const [url,html] of htmlByRoute){
 const key=routes.get(url).replace(/\.html$/,'');
 const ids=[...html.matchAll(/\sid="([^"]+)"/g)].map(m=>m[1]);
 if(new Set(ids).size!==ids.length)issues.push(url+': duplicate IDs');
 if(!html.includes('rel="canonical" href="https://creaid-media.de'+url+'"'))issues.push(url+': canonical mismatch');
 if(!html.includes('name="robots" content="noindex,nofollow,noarchive"'))issues.push(url+': preview indexation');
 if(!html.includes('<span data-creaid-preview-notice>Designvorschau · Nicht die veröffentlichte Unternehmenswebsite</span>'))issues.push(url+': missing preview notice');
 const footer=html.match(/<footer class="cm-footer"[\s\S]*?<\/footer>/)?.[0]||'';
 if(/href="\/leistungen\/(?:webdesign|marketing|branding|ki-automatisierung)"/.test(footer))issues.push(url+': footer links to legacy alias');
 for(const link of editorialLinks[key]??[]){
  if(!link.anchor?.trim())issues.push(url+': missing editorial link text for '+link.url);
 }
 const meta=data[key];
 const schemas=[...html.matchAll(/<script\b[^>]*type="application\/ld\+json"[^>]*>([\s\S]*?)<\/script>/gi)].flatMap(([,value])=>{
  try{return [JSON.parse(value)];}catch{issues.push(url+': invalid JSON-LD');return [];}
 });
 if(meta.isPost&&(!Object.hasOwn(previewDrafts,key)||publishedImports.has(key))){
  const closings=[...html.matchAll(/<h([23])\b([^>]*)>([\s\S]*?)<\/h\1>/gi)].filter(([, , , text])=>
   /^Der springende Punkt[\s\u2060.]*$/.test(text.replace(/<[^>]*>/g,'').replace(/&#8288;/g,'')));
  const closingId=closings[0]?.[2].match(/\bid="([^"]+)"/)?.[1];
  if(closings.length!==1||!closingId||html.split('href="#'+closingId+'"').length<3){
   issues.push(url+': missing or ambiguous closing section and journal navigation');
  }
  const posts=schemas.filter(schema=>schema?.['@type']==='BlogPosting');
  const post=posts[0];
  if(posts.length!==1||!post.headline?.trim()||post.description!==meta.description||post.url!==meta.canonical||post.image!==meta.shareImage||post.mainEntityOfPage?.['@id']!==meta.canonical){
   issues.push(url+': missing or inconsistent BlogPosting metadata');
  }
  const authorUrl=post?.author?.url ? new URL(post.author.url,meta.canonical) : null;
  if(!post?.author?.name?.trim()||(authorUrl?.host==='creaid-media.de'&&!routes.has(authorUrl.pathname))){
   issues.push(url+': missing author or unresolved local author page');
  }
  const titleImage=html.match(/<div class="j-article-cover">\s*(<img\b[^>]*>)/)?.[1]??'';
  const imageAttribute=name=>titleImage.match(new RegExp('\\b'+name+'="([^"]*)"'))?.[1];
  const graphAttribute=name=>html.match(new RegExp('<meta property="og:image:'+name+'" content="([^"]*)"'))?.[1];
  const coverAlt=imageAttribute('alt');
  const dimensions=[['width',meta.shareImageWidth],['height',meta.shareImageHeight]];
  if(!meta.shareImageAlt?.trim()||!coverAlt||graphAttribute('alt')!==coverAlt||
    dimensions.some(([name,value])=>!Number.isInteger(value)||value<=0||
     graphAttribute(name)!==String(value)||imageAttribute(name)!==String(value))){
   issues.push(url+': incomplete or mismatched title image sharing metadata');
  }
 }
 const shareImage=new URL(meta.shareImage,meta.canonical);
 if(shareImage.host==='creaid-media.de'&&shareImage.pathname.startsWith('/assets/')&&!existsSync('dist'+shareImage.pathname)){
  issues.push(url+': missing share image '+shareImage.pathname);
 }
 for(const match of html.matchAll(/<(?:img|script|link|source)\b[^>]*>/gi)){
  const loc=match[0].match(/\b(?:src|href)="(\/assets\/[^"#?]+)"/i)?.[1];
  if(loc){assetCount++;if(!existsSync('dist'+loc))issues.push(url+': missing asset '+loc);}
  if(/^<img\b/i.test(match[0])&&!/\balt=/.test(match[0]))issues.push(url+': img without alt');
 }
 for(const m of html.matchAll(/<a\b[^>]*\bhref="([^"]+)"/gi)){
  const href=m[1].replaceAll('&amp;','&');
  if(!/^(?:\/|#|https:\/\/(?:www\.)?creaid-media\.de\/)/i.test(href)||href.startsWith('//')||href==='#')continue;
  const target=new URL(href,'https://creaid-media.de'+url);
  if(target.pathname.startsWith('/assets/')){
   if(!existsSync('dist'+target.pathname))issues.push(url+': unresolved linked asset '+href);
   continue;
  }
  // The public project configurator is deployed separately to IONOS by
  // pricing-configurator-deploy.yml, not generated into the Eleventy dist folder.
  if (target.pathname === '/angebot/' || target.pathname === '/angebot') {
   linkCount++;
   continue;
  }
  const path=aliases.get(target.pathname)||target.pathname;
  linkCount++;
  const dest=htmlByRoute.get(path);
  if(!dest){issues.push(url+': unresolved internal link '+href);continue;}
  if(target.hash){let id;try{id=decodeURIComponent(target.hash.slice(1));}catch{id=target.hash.slice(1);}
    if(![...dest.matchAll(/\sid="([^"]+)"/g)].some(m=>m[1]===id))issues.push(url+': unresolved anchor '+href);
  }
 }
}
const report={pages:routes.size,assets:assetCount,internalLinks:linkCount,sourceAssets:assets.length,cssBytes:assets.filter(f=>f.endsWith('.css')).reduce((n,f)=>n+statSync('dist/assets/'+f).size,0),jsBytes:assets.filter(f=>f.endsWith('.js')).reduce((n,f)=>n+statSync('dist/assets/'+f).size,0),issues:[...new Set(issues)]};
console.log(JSON.stringify(report,null,2));
assert.equal(report.issues.length,0,'Quality gate: unresolved page issues');
