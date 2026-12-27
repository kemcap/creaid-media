import {readFileSync} from 'node:fs';
const load = name => JSON.parse(readFileSync(new URL('../src/_data/'+name+'.json',import.meta.url),'utf8'));
export const pairs = load('languageRoutes');
const strings = load('languageStrings');
const deByPath = new Map(Object.entries(pairs).map(([key,pair])=>[pair.de,key]));
const DE_ORIGIN = 'https://creaid-media.de';
export const languages = ['de','tr','en'];
const labels = {de:'Deutsch',tr:'Türkçe',en:'English'};
const locales = {de:'de_DE',tr:'tr_TR',en:'en_GB'};
export const localeLanguage = lang => languages.includes(lang) ? lang : 'de';
export const localeOg = lang => locales[localeLanguage(lang)];
export const localeText = (text,lang) => strings[localeLanguage(lang)]?.[text] ?? text;
// Stable page keys and independent language origins. Null routes remain unpublished.
export function publicUrl(key,lang,{turkishOrigin=null,englishOrigin=null}={}) {
  const pair=pairs[key], code=localeLanguage(lang);
  if (!pair) return null;
  if (code==='de') return DE_ORIGIN+pair.de;
  if (!pair[code]) return null;
  const origin=code==='tr'?turkishOrigin:englishOrigin;
  if (origin) {
    const parsed=new URL(origin);
    if (parsed.protocol!=='https:' || parsed.username || parsed.password || parsed.pathname!=='/' || parsed.search || parsed.hash) throw new Error('Use a bare HTTPS language origin');
    return parsed.origin+pair[code];
  }
  return DE_ORIGIN+'/'+code+pair[code];
}
const localPath=(key,lang)=>lang==='de'?pairs[key].de:'/'+lang+pairs[key][lang];
export const previewPairs=()=>Object.entries(pairs).flatMap(([key,p])=>['tr','en'].filter(lang=>p[lang]).map(lang=>({key,lang,href:localPath(key,lang)})));
const deKey=href=>deByPath.get(String(href).split(/[?#]/,1)[0]);
export function localeHref(href,lang) {
  const code=localeLanguage(lang);
  if(code==='de' || typeof href!=='string')return href;
  const key=deKey(href);
  if(!key||!pairs[key][code])return href;
  return localPath(key,code)+href.slice(pairs[key].de.length);
}
export function localeLinkText(text,href,lang) {
  if(localeLanguage(lang)==='de')return text;
  const label=localeText(text,lang);
  return localeHref(href,lang)===href && typeof href==='string' && href.startsWith('/') ? label+' (DE)' : label;
}
export function localeSwitchLinks(key,lang) {
  const pair=pairs[key],current=localeLanguage(lang);
  if(!pair||!pair[current])return [];
  return languages.filter(code=>code!==current&&pair[code]).map(code=>({lang:code,href:localPath(key,code),label:labels[code],code:code.toUpperCase()}));
}
export function localeSwitchHref(key,lang) { return localeSwitchLinks(key,lang)[0]?.href ?? null; }
export function localeCanonical(existing,key,lang) {
  if(localeLanguage(lang)==='de')return existing;
  const url=publicUrl(key,lang);
  if(!url)throw new Error('Missing localized counterpart for '+key);
  return url;
}

// Resolve internal article links as counterparts are added.
export function localizedArticleLinks(html,lang){
  if(localeLanguage(lang)==='de')return html;
  return html.replace(/(<a\b[^>]*?\shref=")([^"]+)("[^>]*>)([\s\S]*?)(<\/a>)/gi,(all,prefix,href,close,label,end)=>{
    const path=href.startsWith(DE_ORIGIN+'/')?href.slice(DE_ORIGIN.length):href;
    if(!path.startsWith('/')||path.startsWith('//'))return all;
    const key=deKey(path);if(!key)return all;
    const target=localeHref(path,lang);
    return prefix+target+close+label+(target===path?' (DE)':'')+end;
  });
}

/** Preview only: future indexable route groups. Derived from the existing German release candidate. */
const candidateKeys = new Set(load('languageSeoCandidateKeys'));
const publishedPosts = new Set(load('postsIndex').filter(post => post.status === 'published').map(post => post.slug));
const unreleasedPosts = new Set(Object.keys(load('wordpressPreviewDrafts')).filter(key => !publishedPosts.has(key)));
export const seoCandidateKeys = () => [...candidateKeys].filter(key => !unreleasedPosts.has(key) && languages.every(lang => pairs[key]?.[lang]));
// Explicitly index German-only routes without inventing unpublished translations.
export const germanOnlySeoCandidateKeys = () => [...candidateKeys].filter(key => !unreleasedPosts.has(key) && pairs[key]?.de && pairs[key].tr === null && pairs[key].en === null);
export function localeAlternates(key) {
  if (!candidateKeys.has(key) || unreleasedPosts.has(key) || !languages.every(lang => pairs[key]?.[lang])) return [];
  return [...languages.map(lang => ({lang,href:publicUrl(key,lang)})),{lang:'x-default',href:publicUrl(key,'de')}];
}

// Build schema from localised page metadata, not translated claims from DE JSON-LD.
// Keep one organisation identity across all language variants.
const organisation = {'@type':'Organization','@id':DE_ORIGIN+'/#organization',name:'CreAid-Media',url:DE_ORIGIN+'/'};
export function localeStructuredData(meta,key,lang,sourceMeta){
  const code=localeLanguage(lang);
  if(code==='de') return meta?.structuredData || '';
  if(!localeAlternates(key).length || !meta?.title || !meta?.description) return '';
  const url=publicUrl(key,code);
  const name=meta.title.replace(/\s*\|\s*CreAid(?:-Media)?\s*$/i,'');
  let original={};
  if(sourceMeta?.structuredData) original=JSON.parse(sourceMeta.structuredData);
  const sourceType=original['@type'];
  const type=['BlogPosting','Service','CollectionPage','ContactPage','AboutPage','WebPage'].includes(sourceType)?sourceType:'WebPage';
  const schema={'@context':'https://schema.org','@type':type,'@id':url+(type==='Service'?'#service':type==='BlogPosting'?'#article':'#webpage'),url,inLanguage:code,description:meta.description};
  if(type==='BlogPosting'){
    schema.headline=name;
    schema.mainEntityOfPage={'@type':'WebPage','@id':url};
    schema.author=organisation;
    schema.publisher=organisation;
    if(original.datePublished) schema.datePublished=original.datePublished;
    if(original.dateModified) schema.dateModified=original.dateModified;
    if(meta.shareImage) schema.image=meta.shareImage;
  } else {
    schema.name=name;
    if(type==='Service') schema.provider=organisation;
    else schema.publisher=organisation;
    if(key==='index'||type==='AboutPage') schema.mainEntity=organisation;
    if(type==='ContactPage') schema.about=organisation;
  }
  return JSON.stringify(schema).replaceAll('<','\\u003c');
}

// Localise mapped page anchors in rendered TR/EN only. Keep explicitly
// language-labelled links (including the language switch), fragments,
// external URLs, assets, scripts, styles and unmapped app routes untouched.
export function localizeRenderedPageLinks(html,lang){
  if(localeLanguage(lang)==='de'||typeof html!=='string') return html;
  return html.replace(/<!--[\s\S]*?-->|<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>|<a\b(?:[^>"']|"[^"]*"|'[^']*')*>/gi,tag=>{
    if(!/^<a\b/i.test(tag)||/\s(?:hreflang|lang)\s*=/i.test(tag))return tag;
    return tag.replace(/(\s+href\s*=\s*)(["'])(.*?)\2/i,(match,prefix,quote,href)=>{
      const parts=href.match(/^(?:(?:https?:)?\/\/(?:www\.)?creaid-media\.de)?(\/(?!\/)[^?#]*)([?#][\s\S]*)?$/i);
      if(!parts||!deByPath.has(parts[1]))return match;
      const next=localeHref(parts[1]+(parts[2]||''),lang);
      return prefix+quote+next+quote;
    });
  });
}

// The standalone calculator is a separate, unfinished product. Keep its
// German implementation intact; omit all its entry points from TR/EN.
export function omitLocalizedCalculator(html,lang){
  if(localeLanguage(lang)==='de'||typeof html!=='string')return html;
  const calculatorHref=/\bhref\s*=\s*(["'])(?:(?:https?:)?\/\/(?:www\.)?creaid-media\.de)?\/angebot\/?(?:[?#][^"']*)?\1/i;
  return html.replace(/<div class="cm-pricing__calculator">[\s\S]*?<\/div>\s*<a\b[^>]*>[\s\S]*?<\/a>\s*<\/div>/gi,block=>calculatorHref.test(block)?'':block)
    .replace(/<!--[\s\S]*?-->|<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>|<a\b(?:[^>"']|"[^"]*"|'[^']*')*>[\s\S]*?<\/a>/gi,block=>/^<a\b/i.test(block)&&calculatorHref.test(block.slice(0,block.indexOf('>')+1))?'':block);
}
