<?php
declare(strict_types=1);
// Internal offers; separate protected file, no public API, no automatic dispatch.
const PREFIX = "<?php http_response_code(404); exit; __halt_compiler(); ?>\n";
const CYCLES = ['Einmalig','Monatlich','Jährlich'];
class OfferError extends RuntimeException {}
function check(bool $ok,string $m):void {if(!$ok)throw new OfferError($m);}
function jsonOut(mixed $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);}
function readDoc(string $p, array $fallback):array{
 if(!is_file($p))return $fallback;
 $raw=file_get_contents($p);if($raw===false||strlen($raw)>25000000||!str_starts_with($raw,PREFIX))throw new RuntimeException('Invalid storage');
 $v=json_decode(substr($raw,strlen(PREFIX)),true,512,JSON_THROW_ON_ERROR);if(!is_array($v))throw new RuntimeException('Invalid storage');return $v;
}
function writeDoc(string $p,array $v):void{
 $tmp=dirname($p).'/.offer-'.bin2hex(random_bytes(16)).'.php';
 try{$raw=PREFIX.jsonOut($v);if(strlen($raw)>25000000||file_put_contents($tmp,$raw)!==strlen($raw)||!chmod($tmp,0600)||!rename($tmp,$p))throw new RuntimeException('Write failed');}
 finally{if(is_file($tmp))unlink($tmp);}
}
function field(mixed $v,int $limit,bool $required=false):string{
 check(is_string($v)&&strlen($v)<=$limit,'Ungültiges Textfeld.');$v=trim($v);
 check(!$required||$v!=='','Bitte alle Pflichtfelder ausfüllen.');return $v;
}
function integer(mixed $v,int $min,int $max,string $message):int{check(is_int($v)&&$v>=$min&&$v<=$max,$message);return $v;}
function dateField(mixed $v):string{$d=field($v,10,true);$x=DateTimeImmutable::createFromFormat('!Y-m-d',$d);check($x!==false&&$x->format('Y-m-d')===$d,'Ungültiges Datum.');return $d;}
function euroCents(mixed $v):?int{if((is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0&&$v<=100000000)return (int)round($v*100);return null;}
function catalogItems(array $state):array{
 $out=[];foreach($state['state']['draft']['services']??[] as $s)foreach($s['packages']??[] as $p){
 if(!is_string($s['id']??null)||!is_string($p['id']??null))continue;
 $k=jsonOut([$s['id'],$p['id']]);$cycle=in_array($s['cycle']??null,CYCLES,true)?$s['cycle']:'Einmalig';
 $billing=is_array($p['billing']??null)?$p['billing']:[];$billingMode=in_array($billing['mode']??null,['flat','unit'],true)?$billing['mode']:'flat';$unit=$billingMode==='unit'&&is_string($billing['unit']??null)?trim($billing['unit']):'';$defaultQuantity=is_int($billing['quantity']??null)&&$billing['quantity']>=1&&$billing['quantity']<=100000?$billing['quantity']:1;
 $out[$k]=['ref'=>$k,'name'=>($s['name']??'').' – '.($p['name']??''),'description'=>implode("\n",array_filter($p['features']??[],'is_string')),'unit'=>$unit,'defaultQuantity'=>$defaultQuantity,'unitCents'=>euroCents($p['price']??null),'costCents'=>euroCents($p['cost']??null),'minimumMargin'=>is_numeric($s['minimumMargin']??null)?(float)$s['minimumMargin']:null,'cycle'=>$cycle,'confirmed'=>($s['status']??'')==='confirmed'];
 }return $out;
}
function cleanOffer(array $in,array $catalog,?array $old):array{
 $customer=$in['customer']??null;check(is_array($customer),'Kundendaten fehlen.');
 $c=[];foreach(['company'=>300,'contact'=>300,'email'=>320,'address'=>1200] as $k=>$max)$c[$k]=field($customer[$k]??'',$max);
 check($c['company']!==''||$c['contact']!=='','Firma oder Ansprechpartner ist erforderlich.');
 check($c['email']===''||filter_var($c['email'],FILTER_VALIDATE_EMAIL)!==false,'E-Mail-Adresse prüfen.');
 $valid=dateField($in['validUntil']??'');$subject=field($in['subject']??'',300,true);
 $rows=$in['lines']??null;check(is_array($rows)&&array_is_list($rows)&&count($rows)>=1&&count($rows)<=100,'Mindestens eine, maximal 100 Positionen erforderlich.');
 $previous=[];foreach($old['lines']??[] as $line)$previous[$line['id']]=$line;
 $lines=[];$ids=[];$totals=array_fill_keys(CYCLES,0);$subtotal=$totals;$warnings=[];
 foreach($rows as $row){
  check(is_array($row),'Ungültige Position.');$id=field($row['id']??'',100,true);check(!isset($ids[$id]),'Doppelte Position.');$ids[$id]=true;
  $ref=field($row['ref']??'',1000);$title=field($row['title']??'',300,true);$desc=field($row['description']??'',8000);$unit=field($row['unit']??'',120);
  $qty=integer($row['quantity']??null,1,100000,'Ungültige Menge.');$price=integer($row['unitCents']??null,0,1000000000,'Ungültiger Einzelpreis.');$discount=integer($row['discountBp']??null,0,10000,'Rabatt muss zwischen 0 und 100 % liegen.');
  $cycle=$row['cycle']??'';check(in_array($cycle,CYCLES,true),'Ungültiger Abrechnungszeitraum.');
  $gross=$qty*$price;$net=intdiv($gross*(10000-$discount)+5000,10000);$subtotal[$cycle]+=$gross;$totals[$cycle]+=$net;
  $source=null;
  if($ref!==''){
   if(isset($previous[$id])&&$previous[$id]['ref']===$ref)$source=$previous[$id]['source'];
   else{check(isset($catalog[$ref]),'Katalogposition nicht mehr vorhanden. Bitte neu auswählen.');$p=$catalog[$ref];$source=['costCents'=>$p['costCents'],'minimumMargin'=>$p['minimumMargin'],'confirmed'=>$p['confirmed'],'catalogUnitCents'=>$p['unitCents'],'catalogUnit'=>$p['unit']??''];}
  }
  $margin=null;
  if($source===null||$source['costCents']===null)$warnings[]=$title.': interne Kosten nicht hinterlegt.';
  else{$margin=$net>0?round(($net-$source['costCents']*$qty)*100/$net,2):($source['costCents']>0?-100.0:0.0);
    if($net<$source['costCents']*$qty)$warnings[]=$title.': Verkauf unter internen Kosten.';
    if($source['minimumMargin']!==null&&$margin<$source['minimumMargin'])$warnings[]=$title.': Mindestmarge unterschritten.';
  }
  if($source!==null&&!$source['confirmed'])$warnings[]=$title.': Katalogpreis nicht bestätigt.';
  $lines[]=['id'=>$id,'ref'=>$ref,'title'=>$title,'description'=>$desc,'unit'=>$unit,'quantity'=>$qty,'unitCents'=>$price,'discountBp'=>$discount,'cycle'=>$cycle,'netCents'=>$net,'source'=>$source,'margin'=>$margin];
 }
 return ['customer'=>$c,'subject'=>$subject,'validUntil'=>$valid,'lines'=>$lines,'subtotal'=>$subtotal,'totals'=>$totals,'warnings'=>array_values(array_unique($warnings)),'terms'=>field($in['terms']??'',8000),'internalNote'=>field($in['internalNote']??'',8000)];
}
function initialStore():array{return ['counter'=>0,'offers'=>[]];}
function change(array &$store,array $in,array $catalog,string $today):array{
 $action=$in['action']??'';check(in_array($action,['save','approve','archive'],true),'Ungültige Aktion.');
 $id=field($in['id']??'',100);$old=$id!==''?($store['offers'][$id]??null):null;
 if($id!==''){check(is_array($old),'Angebot nicht gefunden.');check(($in['revision']??null)===$old['revision'],'Angebot wurde inzwischen geändert. Bitte neu laden.');}
 if($action==='save'){
  check($old===null||$old['status']==='draft','Freigegebene oder archivierte Angebote können nicht geändert werden. Bitte duplizieren.');
  $body=cleanOffer($in,$catalog,$old);
  if($old===null){check(count($store['offers'])<1000,'Angebotslimit erreicht.');$store['counter']++;$id=bin2hex(random_bytes(16));$number='CA-'.substr($today,0,4).'-'.str_pad((string)$store['counter'],5,'0',STR_PAD_LEFT);$old=['id'=>$id,'number'=>$number,'revision'=>0,'createdAt'=>gmdate('c'),'status'=>'draft'];}
  $next=array_replace($old,$body,['revision'=>$old['revision']+1,'updatedAt'=>gmdate('c')]);
 }elseif($action==='approve'){
  check($old!==null&&$old['status']==='draft','Nur gespeicherte Entwürfe können freigegeben werden.');check($old['validUntil']>=$today,'Gültigkeitsdatum liegt in der Vergangenheit.');
  check(!$old['warnings']||($in['acknowledge']??false)===true,'Bitte Margen- und Kostenhinweise bestätigen.');
  $next=array_replace($old,['status'=>'approved','approvedAt'=>gmdate('c'),'revision'=>$old['revision']+1,'updatedAt'=>gmdate('c')]);
 }else{
  check($old!==null&&$old['status']!=='archived','Angebot bereits archiviert.');$next=array_replace($old,['status'=>'archived','previousStatus'=>$old['status'],'revision'=>$old['revision']+1,'updatedAt'=>gmdate('c')]);
 }
 $store['offers'][$id]=$next;return $next;
}
function test():void{
 $s=initialStore();$p=['ref'=>'ref','name'=>'Basis','unit'=>'Artikel','costCents'=>6000,'minimumMargin'=>25.0,'confirmed'=>true,'unitCents'=>10000,'cycle'=>'Einmalig'];$cat=['ref'=>$p];
 $in=['action'=>'save','customer'=>['company'=>'Test'],'subject'=>'Projekt','validUntil'=>'2030-01-01','lines'=>[['id'=>'a','ref'=>'ref','title'=>'Basis','unit'=>'Artikel','quantity'=>3,'unitCents'=>10000,'discountBp'=>1000,'cycle'=>'Einmalig'],['id'=>'b','ref'=>'','title'=>'Service','quantity'=>2,'unitCents'=>2500,'discountBp'=>0,'cycle'=>'Monatlich']]];
 $o=change($s,$in,$cat,'2026-12-04');check($o['totals']['Einmalig']===27000&&$o['totals']['Monatlich']===5000&&$o['number']==='CA-2026-00001'&&$o['lines'][0]['unit']==='Artikel'&&count($o['warnings'])===1,'Amounts or warnings failed');
 $cat['ref']['costCents']=9000;$in['id']=$o['id'];$in['revision']=$o['revision'];$o=change($s,$in,$cat,'2026-12-04');check($o['lines'][0]['source']['costCents']===6000,'Snapshot changed');
 $reject=function(callable $f):void{try{$f();}catch(OfferError){return;}throw new RuntimeException('Expected rejection');};
 $reject(function()use(&$s,$in,$cat){change($s,$in,$cat,'2026-12-04');});
 $approve=['action'=>'approve','id'=>$o['id'],'revision'=>$o['revision']];$reject(function()use(&$s,$approve,$cat){change($s,$approve,$cat,'2026-12-04');});
 $o=change($s,$approve+['acknowledge'=>true],$cat,'2026-12-04');check($o['status']==='approved','Approval failed');
 $in['revision']=$o['revision'];$reject(function()use(&$s,$in,$cat){change($s,$in,$cat,'2026-12-04');});
 $tmp=sys_get_temp_dir().'/creaid-offer-'.bin2hex(random_bytes(12)).'.php';try{writeDoc($tmp,$s);check(jsonOut(readDoc($tmp,[]))===jsonOut($s),'Storage roundtrip failed');}finally{if(is_file($tmp))unlink($tmp);}
 echo "Offer tests passed: numbering, totals, discounts, snapshots, conflict, approval and protected storage.\n";
}
if(PHP_SAPI==='cli'){if(($argv[1]??'')==='--self-test')test();exit;}
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow, noarchive');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: no-referrer');
function send(int $code,array $v):never{http_response_code($code);header('Content-Type: application/json; charset=utf-8');echo jsonOut($v);exit;}
if(empty($_SERVER['HTTPS'])||strtolower((string)$_SERVER['HTTPS'])==='off')send(403,['error'=>'HTTPS erforderlich.']);
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('creaid_pricing_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/intern/pricing/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_start();
if(empty($_SESSION['auth'])||time()-(int)($_SESSION['seen']??0)>3600)send(401,['error'=>'Bitte im Pricing Manager anmelden.']);
$csrf=(string)($_SESSION['csrf']??'');$method=$_SERVER['REQUEST_METHOD'];$action=$_GET['action']??'';
if($action!==''&&($csrf===''||!hash_equals($csrf,(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))))send(403,['error'=>'Anfrage abgelehnt.']);
$_SESSION['seen']=time();session_write_close();
$dir=__DIR__.'/private';$file=$dir.'/offers-v1.php';
try{
 if($action==='data'&&$method==='GET'){
  $s=readDoc($file,initialStore());$cat=catalogItems(readDoc($dir.'/state.php',[]));$options=[];
  foreach($cat as $p){unset($p['costCents'],$p['minimumMargin']);$options[]=$p;}
  send(200,['offers'=>array_values($s['offers']),'catalog'=>$options]);
 }
 if($action==='change'&&$method==='POST'){
  $raw=file_get_contents('php://input',false,null,0,1200001);check(is_string($raw)&&strlen($raw)<=1200000,'Anfrage zu groß.');$in=json_decode($raw,true);check(is_array($in),'Ungültige Anfrage.');
  $lock=fopen($dir.'/offers-v1.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Lock failed');
  try{$s=readDoc($file,initialStore());$o=change($s,$in,catalogItems(readDoc($dir.'/state.php',[])),(new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin')))->format('Y-m-d'));writeDoc($file,$s);}
  finally{flock($lock,LOCK_UN);fclose($lock);}send(200,['offer'=>$o]);
 }
 if($action!==''||$method!=='GET')send(405,['error'=>'Methode nicht erlaubt.']);
}catch(OfferError $e){send(422,['error'=>$e->getMessage()]);}catch(Throwable $e){send(500,['error'=>'Angebotsverwaltung derzeit nicht verfügbar.']);}
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>CreAid-Media · Angebotsverwaltung</title><link rel="stylesheet" href="/assets/fonts.css">
<style>
:root{--pink:#fa225b;--ink:#121315;--paper:#f4f3f1;--line:#e1dedb;--muted:#6d6d73}*{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);font:14px/1.5 Ubuntu,system-ui,sans-serif}header{background:var(--ink);color:#fff;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}header nav{display:flex;align-items:center;gap:18px;flex-wrap:wrap}header a{color:white;text-decoration:none}header strong{font-size:20px}.dot{color:var(--pink)}main{max-width:1500px;margin:auto;padding:20px;display:grid;grid-template-columns:280px minmax(0,1fr);gap:16px;align-items:start}.panel{background:white;border:1px solid var(--line);border-radius:8px;padding:18px;min-width:0}h1,h2,h3,p{margin:0 0 10px}h1{font-size:30px;letter-spacing:-.04em}h2{font-size:19px}h3{font-size:16px}.muted{color:var(--muted);font-size:13px}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:12px 0}button,input,textarea,select{font:inherit;color:inherit}button{cursor:pointer;background:#fff;border:1px solid var(--line);border-radius:5px;padding:9px 12px;min-height:40px;font-weight:600}button.primary{background:var(--pink);border-color:var(--pink);color:#121315}button:disabled{opacity:.5;cursor:not-allowed}button:focus-visible,input:focus-visible,textarea:focus-visible,select:focus-visible,a:focus-visible{outline:2px solid var(--pink);outline-offset:2px}label{display:grid;gap:4px;font-size:12px;font-weight:600;min-width:0}input,textarea,select{width:100%;min-width:0;border:1px solid #ccc;border-radius:4px;padding:8px;background:#fff;font-size:14px}textarea{resize:vertical;min-height:66px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.full{grid-column:1/-1}.section{border-top:1px solid var(--line);padding-top:16px;margin-top:16px}.line{background:#faf9f8;border:1px solid var(--line);border-radius:6px;padding:12px;margin:10px 0}.linegrid{display:grid;grid-template-columns:1fr .65fr .8fr .9fr .65fr;gap:8px}.line-title{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}.line-title button{font-size:12px;min-height:32px;padding:5px 8px}.entry{display:block;width:100%;text-align:left;margin:6px 0;overflow-wrap:anywhere}.entry.active{border-color:var(--pink);background:#fff3f6}.entry small{display:block;color:var(--muted)}#list{max-height:65vh;overflow-y:auto}.row{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid var(--line);padding:7px 0}.warning{background:#fff3e2;border-left:3px solid #af6800;padding:10px;margin:10px 0}.status{background:#f7f5f4;padding:10px;border-radius:4px;overflow-wrap:anywhere}.status:empty{display:none}.badge{display:inline-block;font-size:12px;font-weight:700;color:var(--muted)}#print{display:none}[hidden]{display:none!important}.catalogbar{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px}.danger{color:#a41436}@media(max-width:850px){main{grid-template-columns:1fr;padding:12px}.panel{padding:14px}#list{max-height:180px}.linegrid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:440px){.grid{grid-template-columns:1fr}.full{grid-column:auto}.catalogbar{grid-template-columns:1fr}.actions button{flex-grow:1}}
@page{size:A4;margin:16mm}@media print{body{background:white;color:black;font:11pt/1.4 Ubuntu,system-ui,sans-serif}header,main{display:none!important}#print{display:block!important}.printhead{border-bottom:3px solid #fa225b;padding-bottom:14px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:flex-start;gap:12px}.printhead strong{font-size:24pt;letter-spacing:-.05em}.printhead small{font-size:9pt}.printmeta{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:25px}.printmeta p,.pre{white-space:pre-wrap;overflow-wrap:anywhere}.printline{break-inside:avoid;border-top:1px solid #ddd;padding:12px 0}.printline h3{margin:0 0 4px}.printline .row{border:0}.printtotals{margin-top:18px;break-inside:avoid}.printfoot{border-top:1px solid #ddd;margin-top:22px;padding-top:10px;font-size:9pt}.draft{border:2px solid #a41436;padding:8px;margin:10px 0;color:#a41436;font-weight:bold}}
</style></head><body>
<header><strong>CreAid<span class="dot">.</span>Media / Angebotsverwaltung</strong><nav><a href="./">← Pricing Manager</a><a href="customer-offers.php">Kundenangebotsseiten ↗</a></nav></header>
<main><aside class="panel"><h2>Angebote<span class="dot">.</span></h2><button id="new" class="primary" style="width:100%">+ Neues Angebot</button><label style="margin-top:12px">Suche<input id="search" placeholder="Nummer, Kunde, Betreff"></label><label style="margin-top:8px">Status<select id="filter"><option value="">Alle aktiven</option><option value="draft">Entwurf</option><option value="approved">Freigegeben</option><option value="archived">Archiviert</option></select></label><div id="list"></div></aside>
<section class="panel"><div id="status" class="status" role="status" aria-live="polite"></div><h1 id="heading">Neues Angebot<span class="dot">.</span></h1><p id="meta" class="muted">Entwurf · noch nicht gespeichert</p><div id="editor"></div><div id="buttons" class="actions"></div></section></main><section id="print" aria-hidden="true"></section>
<script>
'use strict';
const CSRF=<?=jsonOut($csrf)?>;
const $=id=>document.getElementById(id);
const money=n=>new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(n/100);
const cycles=['Einmalig','Monatlich','Jährlich'];
const stateLabels={draft:'Entwurf',approved:'Freigegeben',archived:'Archiviert'};
const uid=()=>crypto.randomUUID();
const today=()=>{const d=new Date();d.setDate(d.getDate()+30);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')};
const blank=()=>({id:'',revision:0,status:'draft',subject:'',validUntil:today(),customer:{company:'',contact:'',email:'',address:''},lines:[],terms:'',internalNote:''});
const clone=x=>JSON.parse(JSON.stringify(x));
let offers=[],catalog=[],current=blank(),dirty=false,busy=false,undo=null,timer;
function el(tag,cls,txt){const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n}
function btn(txt,fn,cls=''){const b=el('button',cls,txt);b.type='button';b.onclick=fn;b.disabled=busy;return b}
function note(txt){$('status').textContent=txt}
function mark(){dirty=true;$('meta').textContent=(current.number||'Noch ohne Nummer')+' · '+stateLabels[current.status]+' · ungespeichert';$('buttons').querySelectorAll('[data-clean]').forEach(x=>x.disabled=true)}
function discard(){return !busy&&(!dirty||confirm('Ungespeicherte Änderungen verwerfen?'))}
async function api(action,body){const res=await fetch('quotes.php?action='+action,{method:body?'POST':'GET',credentials:'same-origin',cache:'no-store',headers:{'X-CSRF-Token':CSRF,...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});const r=await res.json();if(!res.ok)throw Error(r.error||'Serverfehler');return r}
function input(label,value,onChange,opts={}){const l=el('label','',label),n=el(opts.area?'textarea':'input');if(!opts.area)n.type=opts.type||'text';if(opts.min!==undefined)n.min=opts.min;if(opts.max!==undefined)n.max=opts.max;if(opts.step!==undefined)n.step=opts.step;n.value=value??'';n.disabled=busy||current.status!=='draft';n.addEventListener('input',()=>{onChange(n.value);mark();totals()});l.append(n);return l}
function select(label,value,choices,onChange){const l=el('label','',label),s=el('select');for(const x of choices){const o=el('option','',x);o.value=x;s.append(o)}s.value=value;s.disabled=busy||current.status!=='draft';s.onchange=()=>{onChange(s.value);mark();totals()};l.append(s);return l}
function row(parent,a,b){const r=el('div','row');r.append(el('span','',a),el('strong','',b));parent.append(r)}
function totals(){const t=$('totals');if(!t)return;t.replaceChildren();let sub=Object.fromEntries(cycles.map(c=>[c,0]));let net={...sub};for(const l of current.lines){if(!Number.isSafeInteger(l.unitCents)||!Number.isInteger(l.quantity)||l.quantity<1||l.quantity>100000||l.unitCents<0||l.unitCents>1000000000||!Number.isInteger(l.discountBp)||l.discountBp<0||l.discountBp>10000){t.append(el('p','warning','Menge, Preis und Rabatt prüfen.'));return}const gross=l.quantity*l.unitCents;sub[l.cycle]+=gross;net[l.cycle]+=Math.round(gross*(10000-l.discountBp)/10000)}for(const c of cycles.filter(x=>current.lines.some(l=>l.cycle===x))){row(t,c+' · vor Rabatt',money(sub[c]));row(t,c+' · netto',money(net[c]))}}
function list(){const q=$('search').value.toLowerCase(),f=$('filter').value,l=$('list');l.replaceChildren();const arr=offers.filter(o=>(f?o.status===f:o.status!=='archived')&&[o.number,o.subject,o.customer.company,o.customer.contact].join(' ').toLowerCase().includes(q)).sort((a,b)=>b.updatedAt.localeCompare(a.updatedAt));for(const o of arr){const b=btn(o.number+' · '+(o.customer.company||o.customer.contact),()=>{if(discard()){current=clone(o);dirty=false;note('');render()}},'entry'+(o.id===current.id?' active':''));b.append(el('small','',stateLabels[o.status]+' · '+o.subject));l.append(b)}if(!arr.length)l.append(el('p','muted','Keine passenden Angebote.'))}
function add(p){if(current.status!=='draft'||busy)return;current.lines.push({id:uid(),ref:p?.ref||'',title:p?.name||'',description:p?.description||'',unit:p?.unit||'',quantity:p?.defaultQuantity??1,unitCents:p?.unitCents??0,discountBp:0,cycle:p?.cycle||'Einmalig'});mark();render();if(p&&p.unitCents===null)note('Kein Katalogpreis hinterlegt. Bitte Einzelpreis manuell festlegen.')}
function remove(i){if(!confirm('Diese Position wirklich entfernen?'))return;const deleted=current.lines.splice(i,1)[0];clearTimeout(timer);const owner=current;undo=()=>{if(current!==owner||busy||current.status!=='draft')return;current.lines.splice(Math.min(i,current.lines.length),0,deleted);undo=null;mark();render()};mark();render();timer=setTimeout(()=>{undo=null;$('undo')?.remove()},10000)}
function render(){const c=current,edit=$('editor');edit.replaceChildren();$('heading').textContent=c.number||'Neues Angebot';$('meta').textContent=(c.number||'Noch ohne Nummer')+' · '+stateLabels[c.status]+(dirty?' · ungespeichert':'');const g=el('div','grid');g.append(input('Firma',c.customer.company,v=>c.customer.company=v),input('Ansprechpartner',c.customer.contact,v=>c.customer.contact=v),input('E-Mail',c.customer.email,v=>c.customer.email=v,{type:'email'}),input('Gültig bis',c.validUntil,v=>c.validUntil=v,{type:'date'}));const addr=input('Anschrift',c.customer.address,v=>c.customer.address=v,{area:true}),subject=input('Betreff / Projekt',c.subject,v=>c.subject=v);addr.classList.add('full');subject.classList.add('full');g.append(addr,subject);edit.append(g);
 const section=el('div','section');section.append(el('h2','','Positionen'));if(c.status==='draft'){const bar=el('div','catalogbar'),s=el('select');s.setAttribute('aria-label','Katalogposition');s.append(el('option','','Katalogposition wählen …'));s.options[0].value='';for(const p of catalog){const o=el('option','',p.name+(p.unit?' · '+p.unit:'')+' · '+(p.unitCents===null?'Preis offen':money(p.unitCents))+(p.confirmed?'':' · Prüfung offen'));o.value=p.ref;s.append(o)}s.disabled=busy;const b=btn('Hinzufügen',()=>{const p=catalog.find(x=>x.ref===s.value);if(p)add(p);else note('Bitte eine Katalogposition auswählen.')});bar.append(s,b);section.append(bar,btn('+ Freie Position',()=>add(null)));if(undo){const u=btn('Entfernen rückgängig machen',()=>undo?.());u.id='undo';section.append(u)}}
 c.lines.forEach((l,i)=>{const a=el('div','line'),title=el('div','line-title');title.append(el('h3','','Position '+(i+1)));if(c.status==='draft')title.append(btn('Entfernen',()=>remove(i),'danger'));a.append(title,input('Bezeichnung',l.title,v=>l.title=v),input('Leistungsumfang / Beschreibung',l.description,v=>l.description=v,{area:true}));const g=el('div','linegrid');g.append(select('Abrechnung',l.cycle,cycles,v=>l.cycle=v),input('Menge',l.quantity,v=>l.quantity=v===''?NaN:Number(v),{type:'number',min:1,max:100000,step:1}),input('Einheit (optional)',l.unit||'',v=>l.unit=v),input('Einzelpreis € netto',Number.isFinite(l.unitCents)?l.unitCents/100:'',v=>l.unitCents=v===''?NaN:Math.round(Number(v)*100),{type:'number',min:0,step:.01}),input('Rabatt %',Number.isFinite(l.discountBp)?l.discountBp/100:'',v=>l.discountBp=v===''?NaN:Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}));a.append(g);section.append(a)});if(!c.lines.length)section.append(el('p','muted','Noch keine Positionen. Katalogposition oder freie Position hinzufügen.'));const t=el('div');t.id='totals';section.append(t);edit.append(section);
 const terms=el('div','section');terms.append(input('Konditionen / Hinweise für den Kunden',c.terms,v=>c.terms=v,{area:true}),input('Interne Notiz (nicht im PDF)',c.internalNote,v=>c.internalNote=v,{area:true}));edit.append(terms);if(c.warnings?.length&&!dirty){const w=el('div','warning');w.append(el('strong','','Interne Prüfhinweise'));for(const x of c.warnings)w.append(el('div','',x));edit.append(w)}
 const b=$('buttons');b.replaceChildren();if(c.status==='draft')b.append(btn('Entwurf speichern',()=>change('save'),'primary'));if(c.id){const clean=(label,fn,cls='')=>{const x=btn(label,fn,cls);x.dataset.clean='1';x.disabled=busy||dirty;b.append(x)};if(c.status==='draft')clean('Intern freigeben',()=>{if(confirm('Angebot einfrieren und intern freigeben? Es wird nichts versendet.')){const acknowledge=!c.warnings?.length||confirm('Interne Kosten-/Margenhinweise wurden geprüft?');if(acknowledge)change('approve',true)}});clean('Drucken / PDF speichern',printOffer);clean('Duplizieren',()=>{if(!discard())return;const x=clone(c);current={...blank(),customer:x.customer,subject:x.subject,lines:x.lines.map(l=>({...l,id:uid()})),terms:x.terms,internalNote:x.internalNote};dirty=true;undo=null;note('Neue Kopie · bitte Preise erneut prüfen.');render()});if(c.status!=='archived')clean('Archivieren',()=>{if(confirm('Angebot archivieren? Es bleibt in der Historie erhalten.'))change('archive')})}totals();list()}
async function change(action,acknowledge=false){if(busy)return;if(action!=='save'&&dirty){note('Zuerst den Entwurf speichern.');return}busy=true;render();try{const req=action==='save'?{...current,action}:{action,id:current.id,revision:current.revision,acknowledge};const r=await api('change',req);const o=r.offer;offers=offers.filter(x=>x.id!==o.id);offers.push(o);current=clone(o);dirty=false;undo=null;note(action==='save'?'Entwurf gespeichert.':action==='approve'?'Intern freigegeben. Keine Nachricht versendet.':'Angebot archiviert.')}catch(e){note(e.message)}finally{busy=false;render()}}
function printOffer(){if(dirty||!current.id)return;const c=current,p=$('print');p.replaceChildren();const h=el('div','printhead'),brand=el('strong','','CreAid-Media');h.append(brand,el('small','','Erste Hilfe für Ihre Marke'));p.append(h);const m=el('div','printmeta');m.append(el('p','',[c.customer.company,c.customer.contact,c.customer.address,c.customer.email].filter(Boolean).join('\n')),el('p','','Angebotsnummer: '+c.number+'\nErstellt: '+new Date(c.createdAt).toLocaleDateString('de-DE')+'\nGültig bis: '+c.validUntil.split('-').reverse().join('.')));p.append(m,el('h1','',c.subject));if(c.status!=='approved')p.append(el('p','draft',c.status==='archived'?'ARCHIVKOPIE':'ENTWURF – NICHT FREIGEGEBEN'));for(const [i,l] of c.lines.entries()){const n=el('div','printline');n.append(el('h3','',(i+1)+'. '+l.title));if(l.description)n.append(el('p','pre',l.description));row(n,l.cycle+' · '+l.quantity+(l.unit?' '+l.unit:'')+' × '+money(l.unitCents)+(l.discountBp?' · '+(l.discountBp/100).toLocaleString('de-DE')+' % Rabatt':''),money(l.netCents));p.append(n)}const t=el('div','printtotals');for(const cycle of cycles.filter(x=>c.lines.some(l=>l.cycle===x))){if(c.subtotal[cycle]!==c.totals[cycle])row(t,cycle+' · vor Rabatt',money(c.subtotal[cycle]));row(t,cycle+' · netto',money(c.totals[cycle]))}p.append(t,el('p','muted','Alle Beträge in EUR netto, ggf. zzgl. gesetzlich anfallender Steuern. Nur für Geschäftskunden.'));if(c.terms)p.append(el('h2','','Konditionen'),el('p','pre',c.terms));p.append(el('div','printfoot','CreAid-Media · info@creaid-media.de · creaid-media.de · Unternehmensangaben: creaid-media.de/impressum'));p.setAttribute('aria-hidden','false');window.print();p.setAttribute('aria-hidden','true')}
$('new').onclick=()=>{if(discard()){current=blank();dirty=false;undo=null;note('');render()}};$('search').oninput=list;$('filter').onchange=list;window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
(async()=>{busy=true;render();try{const r=await api('data');offers=r.offers;catalog=r.catalog;note(catalog.length?'':'Noch kein gespeicherter Leistungskatalog. Freie Positionen sind möglich.')}catch(e){note(e.message)}finally{busy=false;render()}})();
</script></body></html>