import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';

const require = createRequire(resolve(process.argv[2], 'package.json'));
const { chromium } = require('playwright');
const template = readFileSync(new URL('../../templates/angebote/master-template.html', import.meta.url),'utf8');
const marker = '<script type="application/json" id="offer-config">null</script>';
assert.equal(template.split(marker).length,2);
const line=(id,title,netCents,cycle,group='',comboRole='')=>({
 id,title,netCents,unitCents:netCents,cycle,group,comboRole,description:'Testleistung',unit:'Paket',quantity:1,discountBp:0,estimated:false,ref:'',constraints:{},due:''
});
const config={
 schemaVersion:2,approved:true,preview:false,company:'Testfirma',contact:'',number:'TEST-1',subject:'Browser-Testangebot',validUntil:'2030-01-01',terms:'Testbedingungen',
 conditions:{termMonths:12,monthlyPayment:'monthly',discountBp:0,seoSocialCombo:true,comboBp:500,v16Contract:true,term12Bp:500,prepayBp:500,personalBp:300,paymentTerms:'',reverseCharge:false},
 lines:[{...line('seo','SEO Testpaket',28000,'Monatlich','SEO-Auswahl','seo'),recommended:true,referenceCents:31200,referenceLabel:'Gleicher Umfang zum Kompaktpreis',displayQuantity:'8 Blogartikel pro Monat',contentUnits:8,contentUnitLabel:'pro Blogartikel'},line('social','Social Testpaket',34900,'Monatlich','Social-Auswahl','social'),line('setup','Einrichtung Testposition',9000,'Einmalig'),line('annual','Jahresposition',12000,'Jährlich'),line('project','Projektposition',5000,'Projektbezogen')]
};
const htmlFor=c=>template.replace(marker,'<script type="application/json" id="offer-config">'+JSON.stringify(c)+'</script>');
const money=cents=>new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(cents/100);
function expected(subtotal,both,months,prepaid) {
 const combo=both?Math.round(subtotal*.05):0;
 const term=months===12?Math.round((subtotal-combo)*.05):0;
 const pay=prepaid?Math.round((subtotal-combo-term)*.05):0;
 return subtotal-combo-term-pay-Math.round((subtotal-combo-term-pay)*.03);
}
const browser=await chromium.launch({headless:true});
try {
 for(const viewport of [{width:1440,height:900},{width:390,height:844}]){
  const page=await browser.newPage({viewport});
  const errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.route(/^https?:/,r=>r.abort());
  await page.setContent(htmlFor(config),{waitUntil:'domcontentloaded'});
  await page.locator('main.page').waitFor({state:'visible'});
  async function verify(subtotal,both,months,prepaid){
   const amount=expected(subtotal,both,months,prepaid);
   const text=await page.locator('.contract-totals').innerText();
   assert.ok(text.includes(money(amount*months)), 'Contract total missing: '+text);
   assert.ok(text.includes(money(amount)), 'Monthly amount missing: '+text);
   assert.equal(await page.locator('#final-price').innerText(),money(prepaid?amount*months:amount));
   assert.equal(await page.locator('#price-unit').innerText(),prepaid?'einmalig':'/ Monat');
   assert.ok(await page.locator('#discount-details').isVisible());
   assert.equal(await page.locator('#combo-row').isVisible(),both);
   for(const [label,cents] of [['Einmalig',9000],['Jährlich',12000],['Projektbezogen',5000]])assert.ok(text.includes(label+': '+money(cents)), 'Other cycle incorrectly discounted: '+text);
   assert.equal(text.includes('Kombirabatt'),both);
  }
  for(const months of [6,12])for(const prepaid of [false,true]){
   await page.locator('label').filter({has:page.locator('input[name="term"][value="'+months+'"]')}).click();
   await page.locator('label').filter({has:page.locator('input[name="payment"][value="'+(prepaid?'once':'monthly')+'"]')}).click();
   await verify(62900,true,months,prepaid);
  }
  const seoCard=page.locator('.left-column .card').filter({hasText:'SEO Testpaket'});
  const seoText=await seoCard.innerText();
  assert.ok(seoText.includes('Unsere Empfehlung'));
  assert.ok(seoText.includes('10 % günstiger'));
  assert.ok(seoText.includes(money(3200)+' Preisvorteil'));
  assert.ok(seoText.includes('8 Blogartikel pro Monat'));
  assert.ok(seoText.includes('Entspricht '+money(25270)+' / Monat'));
  assert.ok(seoText.includes(money(3159)+' pro Blogartikel'));
  assert.equal(await seoCard.getAttribute('data-plan'),null);
  const social=page.locator('.left-column .card').filter({hasText:'Social Testpaket'});
  await social.click();
  await verify(28000,false,12,true);
  await social.focus();
  await social.press('Enter');
  await verify(62900,true,12,true);
  await page.locator('#request-offer').click();
  const summary=await page.locator('#request-summary').inputValue();
  assert.ok(summary.includes(money(expected(62900,true,12,true)*12)));
  assert.deepEqual(errors,[]);
  await page.close();
  console.log('V16 browser interaction passed at '+viewport.width+'px.');
 }
}finally{await browser.close();}
