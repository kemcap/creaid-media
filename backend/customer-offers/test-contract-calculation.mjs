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
