import assert from 'node:assert/strict';
import { readFileSync, mkdirSync } from 'node:fs';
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
   assert.equal(text.includes('Kombirabatt'),false,'Discounts must not be repeated outside the detailed panel');
   assert.equal(await page.locator('#combo-row').isVisible(),both);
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
  const legacy=JSON.parse(readFileSync(new URL('../../templates/angebote/config.example.json',import.meta.url),'utf8'));
  Object.assign(legacy,{approved:true,company:'Testfirma',offerDate:'Testdatum',priceSource:'Testdaten'});legacy.rules.personal=3;
  const prices={seo:[15600,28000,36000],social:[19900,34900,54900]};
  const modular={...config,lines:[]};
  for(const kind of ['seo','social'])for(const [i,plan] of ['Kompakt','Plus','Premium'].entries()){
   const pkg=legacy.packages[kind][plan];pkg.priceCents=prices[kind][i];
   modular.lines.push({...line(kind+'-'+plan,kind+' '+plan,pkg.priceCents,'Monatlich',kind,kind),description:pkg.features.join('\n'),defaultSelected:plan==='Plus',recommended:plan==='Plus',displayQuantity:pkg.quantityLabel,contentUnits:pkg.quantity,contentUnitLabel:kind==='seo'?'pro Blogartikel':'pro Post / Story',referenceCents:Math.round(prices[kind][0]*pkg.quantity/legacy.packages[kind].Kompakt.quantity),referenceLabel:'Gleicher Umfang zum Kompaktpreis'});
  }
  const pair=await Promise.all([legacy,modular].map(async fixture=>{const p=await browser.newPage({viewport});await p.route(/^https?:/,r=>r.abort());await p.setContent(htmlFor(fixture),{waitUntil:'domcontentloaded'});await p.locator('main.page').waitFor({state:'visible'});return p;}));
  assert.equal(await pair[1].locator('.card[aria-pressed=true]').count(),2);
  assert.ok((await pair[1].locator('.card[aria-pressed=true]').allTextContents()).every(x=>x.includes('Plus')));
  for(const months of [6,12])for(const prepaid of [false,true]){
   for(const p of pair){await p.locator('label').filter({has:p.locator('input[name="term"][value="'+months+'"]')}).click();await p.locator('label').filter({has:p.locator('input[name="payment"][value="'+(prepaid?'once':'monthly')+'"]')}).click();}
   for(const id of ['final-price','subtotal','combo-discount','term-discount','payment-discount','personal-discount']){
    if(await pair[0].locator('#'+id).isVisible()&&await pair[1].locator('#'+id).isVisible())assert.equal(await pair[0].locator('#'+id).innerText(),await pair[1].locator('#'+id).innerText(),id+' parity');
   }
  }
  if(process.env.OFFER_SCREENSHOTS){mkdirSync(process.env.OFFER_SCREENSHOTS,{recursive:true});for(const [i,p] of pair.entries())await p.screenshot({path:resolve(process.env.OFFER_SCREENSHOTS,(i?'modular':'legacy')+'-'+viewport.width+'.png'),fullPage:true});}
  for(const p of pair)await p.close();
  console.log('Direct schema 1 / schema 2 V16 browser price comparison passed at '+viewport.width+'px.');
 }
}finally{await browser.close();}
