import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { redirect } from './routes.mjs';

const assert = (ok, message) => { if (!ok) throw new Error(message); };
const file = (path) => readFileSync(path, 'utf8');
const pages = readdirSync('dist').filter(name => name.endsWith('.html'));
assert(pages.length >= 50, 'Expected the full CreAid-Media preview site to be generated, found ' + pages.length);
const expectedLinks = [
  '/webdesign',
  '/digitales-marketing',
  '/grafikdesign-2',
  '/ki-automatisierung',
  '/kontakt'
];
const { contact, social } = JSON.parse(file('src/_data/site.json'));
const expectedText = [
  'Leistungen im Überblick',
  'Webdesign und Entwicklung',
  'Digitales Marketing',
  'Branding und Grafikdesign',
  'KI und Automatisierung',
  'Projekt besprechen',
  contact.phoneDisplay,
  contact.email,
  'Impressum',
  'Datenschutz'
];
for (const name of pages) {
  const html = file('dist/' + name);
  for (const id of ['cm-global-header', 'cm-global-footer']) {
    const matches = html.match(new RegExp('id="' + id + '"', 'g')) || [];
    assert(matches.length === 1, name + ': expected exactly one ' + id + ', found ' + matches.length);
  }
  assert(html.includes('href="/assets/global-styles.css"'), name + ': global CSS missing');
  assert(html.includes('src="/assets/global-shell.js"'), name + ': global JS missing');
  for (const link of expectedLinks) assert(html.includes('href="' + link + '"'), name + ': missing link ' + link);
  const bar = html.match(/<div\b[^>]*\bid="cm-contactbar"[^>]*>[\s\S]*?(?=<header\b[^>]*\bid="cm-global-header")/)?.[0];
  assert(bar, name + ': contact strip must precede sticky header');
  assert((html.match(/id="cm-contactbar"/g)||[]).length === 1, name + ': duplicate contact strip');
  for (const href of ['tel:' + contact.phoneHref, 'mailto:' + contact.email, contact.whatsappUrl, social.linkedin]) assert(href && bar.includes('href="' + href + '"'), name + ': missing contact strip link ' + href);
  assert(html.includes('class="cm-header__link cm-header__contact-link" href="/kontakt"'), name + ': plain contact navigation missing');
  assert(html.includes('class="cm-header__cta" href="/angebot/" title="Preiskalkulator öffnen" aria-label="Preiskalkulator öffnen – Projekt unverbindlich kalkulieren">Projekt kalkulieren <span aria-hidden="true">↗</span></a>'), name + ': project calculator CTA missing from global navigation');
  const footer = html.match(/<footer\b[^>]*\bid="cm-global-footer"[^>]*>[\s\S]*?<\/footer>/)?.[0];
  assert(footer, name + ': global footer missing');
  for (const phrase of expectedText) assert(footer.includes(phrase), name + ': missing footer text ' + phrase);
  assert(footer.includes('href="tel:' + contact.phoneHref + '"'), name + ': incorrect footer phone link');
  assert(footer.includes('href="mailto:' + contact.email + '"'), name + ': incorrect footer email link');
  assert(!/<address\b/i.test(footer), name + ': address should remain on the imprint, not in the footer');
}
assert(existsSync('dist/assets/global-shell.css'), 'global CSS not built');
assert(existsSync('dist/assets/global-shell.js'), 'global JS not built');
const css = file('dist/assets/global-shell.css');
assert(css.includes('.cm-header__nav.is-open'), 'mobile navigation style missing');
assert(css.includes('.cm-footer__services'), 'footer service style missing');
const js = file('dist/assets/global-shell.js');
assert(js.includes("aria-expanded"), 'accessible menu behavior missing');
for (const [from,to] of Object.entries({
  '/leistungen/webdesign': '/webdesign',
  '/leistungen/marketing': '/digitales-marketing',
  '/leistungen/branding': '/grafikdesign-2',
  '/leistungen/ki-automatisierung': '/ki-automatisierung'
})) {
  assert(redirect(new URL('https://example.test' + from)) === to, 'Alias missing: ' + from);
  assert(redirect(new URL('https://example.test' + from + '/')) === to, 'Trailing slash alias missing: ' + from);
}
console.log('Global CreAid header/footer verified on ' + pages.length + ' generated HTML pages, including 5 footer links and 4 alias redirects.');
