import { readFileSync } from 'node:fs';
import { editorialArticle } from './scripts/journal-editorial.mjs';
import { redirect, routeFiles } from './scripts/routes.mjs';
import { transformHeadings } from './scripts/heading-semantics.mjs';
import { decoratePageHeadings } from './scripts/heading-dot.mjs';
import { canonicalPageLinks } from './scripts/canonical-page-links.mjs';
import { localizedArticleLinks, localeText, localeLinkText, localeHref, localeLanguage, localeOg, localeSwitchHref, localeSwitchLinks, localeCanonical, localeAlternates, localeStructuredData, localizeRenderedPageLinks, omitLocalizedCalculator, previewPairs } from './scripts/multilingual.mjs';

export default function (eleventyConfig) {
  const releaseReview = process.env.CREAID_RELEASE_REVIEW === '1';
  const localePreview = process.env.CREAID_MULTILINGUAL_PREVIEW === '1' || process.env.CREAID_TR_PREVIEW === '1';
  if (releaseReview && localePreview) throw new Error('Multilingual preview must never be combined with release review');
  const output = localePreview ? 'dist-multilingual-preview' : 'dist';
  if (!localePreview) for (const lang of ['tr','en']) eleventyConfig.ignores.add('src/'+lang+'/**');
  eleventyConfig.addGlobalData('localePreview', localePreview);
  for (const [name, fn] of Object.entries({ localizedArticleLinks, localeText, localeLinkText, localeHref, localeLanguage, localeOg, localeSwitchHref, localeSwitchLinks, localeCanonical, localeAlternates, localeStructuredData })) eleventyConfig.addFilter(name, fn);
  const publishedKeys = new Set(JSON.parse(readFileSync(new URL('./src/_data/postsIndex.json', import.meta.url), 'utf8')).filter(post => post.status === 'published').map(post => post.slug));
  const draftKeys = new Set(Object.keys(JSON.parse(readFileSync(new URL('./src/_data/wordpressPreviewDrafts.json', import.meta.url), 'utf8'))).filter(key => !publishedKeys.has(key)));
  eleventyConfig.addFilter('isUnreleasedJournalImport', key => draftKeys.has(key));
  eleventyConfig.addGlobalData('releaseReview', releaseReview);
  eleventyConfig.addFilter('releaseJournal', (posts) => releaseReview ? posts.filter((post) => !draftKeys.has(post.slug)) : posts);
  eleventyConfig.addFilter('releaseLinks', (links) => releaseReview && links
    ? links.filter((link) => !draftKeys.has(link.target) && link.target !== 'projekt-detail')
    : links);
  eleventyConfig.addFilter('editorialArticle', editorialArticle);
  eleventyConfig.addFilter('previewArticleLinks', (html) => html.replace(
    /(<a\b[^>]*?\shref=["'])https:\/\/creaid-media\.de(\/[^"']*)(?=["'])/gi,
    (link, prefix, path) => {
      const url = new URL(path.replaceAll('&amp;', '&'), 'https://creaid-media.de');
      const target = redirect(url) ?? (Object.hasOwn(routeFiles, url.pathname) ? url.pathname + url.search : null);
      return target ? prefix + target.replaceAll('&', '&amp;') + url.hash : link;
    }
  ));
  eleventyConfig.addPassthroughCopy({ 'public/assets': 'assets' });
  eleventyConfig.addPassthroughCopy({ 'src/assets': 'assets' });
  eleventyConfig.addPassthroughCopy({ 'public/robots.txt': 'robots.txt' });
  eleventyConfig.addPassthroughCopy({ 'public/googlebe886e4ffe949365.html': 'googlebe886e4ffe949365.html' });
  if (!releaseReview) {
    eleventyConfig.addPassthroughCopy({ 'docs/CreAid-Media-Style-Guide.html': 'assets/demos/creaid-style-guide.html' });
  }
  for (const subset of ['latin', 'latin-ext']) {
    for (const weight of [300, 400, 500, 700]) {
      const file = `ubuntu-${subset}-${weight}-normal.woff2`;
      eleventyConfig.addPassthroughCopy({
        [`node_modules/@fontsource/ubuntu/files/${file}`]: `assets/fonts/${file}`
      });
    }
  }
  eleventyConfig.addPassthroughCopy({
    'node_modules/@fontsource/ubuntu/LICENSE': 'assets/fonts/UBUNTU-FONT-LICENSE.txt',
    'node_modules/gsap/dist/gsap.min.js': 'assets/vendor/gsap.min.js',
    'node_modules/gsap/dist/ScrollTrigger.min.js': 'assets/vendor/ScrollTrigger.min.js'
  });

  // Alias canonical requests to the underlying preview files while retaining hot reload.
  const aliases = Object.fromEntries(Object.entries(routeFiles).map(([url, file]) => [url, `${output}/${file}`]));
  if (localePreview) for (const pair of previewPairs()) {
    aliases[pair.href] = output + pair.href + 'index.html';
  }
  eleventyConfig.setServerOptions({
    host: '127.0.0.1',
    aliases,
    onRequest: {
      '/*': ({ url }) => {
        const destination = redirect(url);
        if (destination) return { status: 301, headers: { Location: destination } };
      }
    }
  });

  const languageHeadingPlans = JSON.parse(readFileSync(new URL('./src/_data/languageHeadingPlans.json', import.meta.url), 'utf8'));
  eleventyConfig.addTransform('semantic-headings',function(content){
    const path=(this.page.outputPath || '').replaceAll('\\','/');
    const pair=localePreview && previewPairs().find(item=>path.endsWith(item.href+'index.html'));
    if (pair) {
      const plan=languageHeadingPlans[pair.lang]?.[pair.key];
      return decoratePageHeadings(plan ? transformHeadings(content,this.page.outputPath,plan) : content,this.page.outputPath);
    }
    return decoratePageHeadings(transformHeadings(content,this.page.outputPath),this.page.outputPath);
  });
  eleventyConfig.addTransform('canonical-page-links', function(content){
    if(!this.page.outputPath?.endsWith('.html'))return content;
    const canonical=canonicalPageLinks(content);
    const path=this.page.outputPath.replaceAll('\\','/');
    const pair=localePreview && previewPairs().find(item=>path.endsWith(item.href+'index.html'));
    return pair ? omitLocalizedCalculator(localizeRenderedPageLinks(canonical,pair.lang),pair.lang) : canonical;
  });
  eleventyConfig.addWatchTarget('src/_data/');
  return {
    dir: { input: 'src', includes: '_includes', data: '_data', output },
    templateFormats: ['njk', 'md'],
    htmlTemplateEngine: 'njk',
    markdownTemplateEngine: 'njk'
  };
}
