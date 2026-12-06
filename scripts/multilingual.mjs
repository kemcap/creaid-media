import {readFileSync} from 'node:fs';
const load = name => JSON.parse(readFileSync(new URL('../src/_data/'+name+'.json',import.meta.url),'utf8'));
export const pairs = load('languageRoutes');
const strings = load('languageStrings');
const deByPath = new Map(Object.entries(pairs).map(([key,pair])=>[pair.de,key]));
const DE_ORIGIN = 'https://creaid-media.de';
export const localeLanguage = lang => lang === 'tr' ? 'tr' : 'de';
export const localeOg = lang => lang === 'tr' ? 'tr_TR' : 'de_DE';
export const localeText = (text,lang) => lang === 'tr' ? (strings.tr[text] ?? text) : text;
// Stable page key, not a string replacement on German slugs. A null TR entry is not published.
export function publicUrl(key,lang,{turkishOrigin=null}={}) {
  const pair=pairs[key];
  if (!pair) return null;
  if (lang!=='tr') return DE_ORIGIN+pair.de;
  if (!pair.tr) return null;
  if (turkishOrigin) {
    const parsed=new URL(turkishOrigin);
    if (parsed.protocol!=='https:' || parsed.username || parsed.password || parsed.pathname!=='/' || parsed.search || parsed.hash) throw new Error('Use a bare HTTPS Turkish origin');
    return parsed.origin+pair.tr;
  }
  return DE_ORIGIN+'/tr'+pair.tr;
}
export const previewPairs=()=>Object.entries(pairs).filter(([,p])=>p.tr).map(([key,p])=>({key,href:'/tr'+p.tr}));
const deKey=href=>deByPath.get(String(href).split(/[?#]/,1)[0]);
export function localeHref(href,lang) {
  if(lang!=='tr' || typeof href!=='string')return href;
  const key=deKey(href);
  if(!key||!pairs[key].tr)return href;
  return '/tr'+pairs[key].tr+href.slice(pairs[key].de.length);
}
export function localeLinkText(text,href,lang) {
  if(lang!=='tr')return text;
  const label=localeText(text,lang);
  return localeHref(href,lang)===href && typeof href==='string' && href.startsWith('/') ? label+' (DE)' : label;
}
export function localeSwitchHref(key,lang) {
  const pair=pairs[key];
  if(!pair?.tr)return null;
  return lang==='tr'?pair.de:'/tr'+pair.tr;
}
export function localeCanonical(existing,key,lang) {
  if(lang!=='tr')return existing;
  const url=publicUrl(key,'tr');
  if(!url)throw new Error('Missing TR counterpart for '+key);
  return url;
}
