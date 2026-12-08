import {readFileSync,writeFileSync} from 'node:fs';
const sources = [
  "audit.css",
  "global-shell.css",
  "hero-balance.css",
  "ux-phase1.css",
  "content-phase3.css",
  "qa-phase4.css",
  "heading-semantics.css",
  "brand-motion.css"
];
const output = 'public/assets/global-styles.css';
const bundle = sources.map(file => '/* Source: ' + file + ' */\n' + readFileSync('public/assets/' + file, 'utf8').replace(/\\s+$/, '')).join('\n\n') + '\n';
if (process.argv.includes('--check')) {
  if (readFileSync(output, 'utf8') !== bundle) throw new Error('global-styles.css is stale; run npm run styles:bundle');
  console.log('Global CSS bundle verified:', sources.length, 'sources');
} else {
  writeFileSync(output, bundle);
  console.log('Generated', output, 'from', sources.length, 'sources');
}
