import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('./public.php', import.meta.url), 'utf8');
const match = source.match(/function calculateContractQuote\([\s\S]*?\n\}/);
assert.ok(match, 'The public offer page must expose the pure contract calculation helper.');

const calculateContractQuote = new Function(`${match[0]}; return calculateContractQuote;`)();
const rules = { term: { 6: 0, 12: 5 }, payment: { monthly: 0, once: 5 } };

assert.deepEqual(calculateContractQuote(62900, true, 6, 'monthly', 5, rules), {
  combo: 3145, termDiscount: 0, paymentDiscount: 0,
  monthly: 59755, total: 358530, savings: 18870
});
assert.deepEqual(calculateContractQuote(62900, true, 6, 'once', 5, rules), {
  combo: 3145, termDiscount: 0, paymentDiscount: 2988,
  monthly: 56767, total: 340602, savings: 36798
});
assert.deepEqual(calculateContractQuote(62900, true, 12, 'monthly', 5, rules), {
  combo: 3145, termDiscount: 2988, paymentDiscount: 0,
  monthly: 56767, total: 681204, savings: 73596
});
assert.deepEqual(calculateContractQuote(62900, true, 12, 'once', 5, rules), {
  combo: 3145, termDiscount: 2988, paymentDiscount: 2838,
  monthly: 53929, total: 647148, savings: 107652
});
assert.deepEqual(calculateContractQuote(28000, false, 6, 'monthly', 5, rules), {
  combo: 0, termDiscount: 0, paymentDiscount: 0,
  monthly: 28000, total: 168000, savings: 0
});
console.log('Customer offer contract calculations passed for all four models.');


const modularTemplate = readFileSync(new URL('../../templates/angebote/master-template.html', import.meta.url), 'utf8');
const comboSource = modularTemplate.match(/function monthlyComboReduction\([\s\S]*?\n\}/);
assert.ok(comboSource, 'V16 template must expose the conditional combination helper');
const monthlyComboReduction = new Function(comboSource[0] + '; return monthlyComboReduction;')();
const seo = {cycle:'Monatlich',comboRole:'seo',netCents:28000};
const social = {cycle:'Monatlich',comboRole:'social',netCents:34900};
const setup = {cycle:'Einmalig',comboRole:'seo',netCents:9000};
const unrelated = {cycle:'Monatlich',comboRole:'',netCents:20000};
for (const [lines, enabled, expected] of [
  [[],true,0], [[seo],true,0], [[social],true,0],
  [[seo,social],true,3145], [[seo,social,setup,unrelated],true,3145],
  [[seo,social],false,0], [[seo,{...social,netCents:null}],true,0],
  [[seo,{...social,cycle:'Jährlich'}],true,0],
  [[{...seo,netCents:1},{...social,netCents:9}],true,1],
]) assert.equal(monthlyComboReduction(lines,enabled),expected);
console.log('V16 conditional monthly combination: nine regression cases passed.');
