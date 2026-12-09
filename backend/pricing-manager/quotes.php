<?php
declare(strict_types=1);
// Internal offers; separate protected file, no public API, no automatic dispatch.
const PREFIX = "<?php http_response_code(404); exit; __halt_compiler(); ?>\n";
const CYCLES = ['Einmalig','Monatlich','Jährlich','Projektbezogen'];
$offerModules = __DIR__ . '/private/offers-modular.php';
require is_file($offerModules) ? $offerModules : __DIR__ . '/offers-modular.php';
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
function catalogConstraints(array $release):array{
 $out=[];
 foreach (['requires','requiresAny','includes','excludes'] as $name) {
  foreach (($release[$name]??[]) as $ref) {
   $pair=is_string($ref)?json_decode($ref,true):$ref;
   if(is_array($pair)&&array_is_list($pair)&&count($pair)===2&&is_string($pair[0])&&is_string($pair[1]))$out[$name][]=jsonOut($pair);
  }
 }
 return $out;
}
function catalogItems(array $state, array $published=[]):array{
 $released=[];
 if (($published['active']??false) === true) {
  foreach ($published['catalog']['services']??[] as $service) foreach ($service['packages']??[] as $pkg) {
   $released[jsonOut([$service['id'],$pkg['id']])] = $pkg;
  }
 }
 $out=[];foreach($state['state']['draft']['services']??[] as $s)foreach($s['packages']??[] as $p){
 if(!is_string($s['id']??null)||!is_string($p['id']??null))continue;
 $k=jsonOut([$s['id'],$p['id']]);$cycle=in_array($s['cycle']??null,CYCLES,true)?$s['cycle']:'Einmalig';
 $billing=is_array($p['billing']??null)?$p['billing']:[];$billingMode=in_array($billing['mode']??null,['flat','unit'],true)?$billing['mode']:'flat';$unit=$billingMode==='unit'&&is_string($billing['unit']??null)?trim($billing['unit']):'';$defaultQuantity=is_int($billing['quantity']??null)&&$billing['quantity']>=1&&$billing['quantity']<=100000?$billing['quantity']:1;
 $public=$released[$k]??null;
  $out[$k]=['ref'=>$k,'group'=>$s['name']??'','version'=>$public===null?null:($published['catalog']['version']??null),'priceMode'=>$public['priceMode']??($p['release']['mode']??'fixed'),'constraints'=>catalogConstraints(array_replace($p['release']??[], $public??[])),'name'=>($s['name']??'').' – '.($p['name']??''),'description'=>implode("\n",array_filter($p['features']??[],'is_string')),'unit'=>$unit,'defaultQuantity'=>$defaultQuantity,'unitCents'=>$public===null?euroCents($p['price']??null):($public['priceCents']??null),'costCents'=>euroCents($p['cost']??null),'minimumMargin'=>is_numeric($s['minimumMargin']??null)?(float)$s['minimumMargin']:null,'cycle'=>$cycle,'confirmed'=>($s['status']??'')==='confirmed'];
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
 $lines=[];$ids=[];$defaults=[];$totals=array_fill_keys(CYCLES,0);$subtotal=$totals;$warnings=[];$limit=0;
 foreach($rows as $row){
  check(is_array($row),'Ungültige Position.');$id=field($row['id']??'',100,true);check(!isset($ids[$id]),'Doppelte Position.');$ids[$id]=true;
  $ref=field($row['ref']??'',1000);$title=field($row['title']??'',300,true);$desc=field($row['description']??'',8000);$unit=field($row['unit']??'',120);
  $qty=integer($row['quantity']??null,1,100000,'Ungültige Menge.');$price=$row['unitCents']??null;if($price!==null)$price=integer($price,0,MAX_OFFER_CENTS,'Ungültiger Einzelpreis.');$discount=integer($row['discountBp']??null,0,10000,'Rabatt muss zwischen 0 und 100 % liegen.');
  $cycle=$row['cycle']??'';check(in_array($cycle,CYCLES,true),'Ungültiger Abrechnungszeitraum.');
  $group=field($row['choiceGroup']??'',120);$due=field($row['due']??'',300);
  $comboRole=$row['comboRole']??'';check(in_array($comboRole,['','seo','social'],true),'Ungültige Kombirabatt-Kategorie.');
  check($comboRole===''||$cycle==='Monatlich','Kombirabatt nur für monatliche Leistungen markieren.');
  $recommended=($row['recommended']??false)===true;
  $defaultSelected=($row['defaultSelected']??false)===true;
  if($defaultSelected){check($group!==''&&!isset($defaults[$group]),'Je Paketgruppe ist höchstens eine ausdrückliche Vorauswahl erlaubt.');$defaults[$group]=true;}
  $referenceCents=$row['referenceCents']??null;
  if($referenceCents!==null)$referenceCents=integer($referenceCents,1,MAX_OFFER_CENTS,'Ungültiger Vergleichspreis.');
  $referenceLabel=field($row['referenceLabel']??'',300);
  check($referenceCents===null||($price!==null&&$referenceLabel!==''),'Vergleichspreis erfordert einen bekannten Preis und eine nachvollziehbare Vergleichsgrundlage.');
  $displayQuantity=field($row['displayQuantity']??'',160);
  $contentUnits=$row['contentUnits']??null;
  if($contentUnits!==null)$contentUnits=integer($contentUnits,1,100000,'Ungültige Inhaltsmenge.');
  $contentUnitLabel=field($row['contentUnitLabel']??'',120);
  check($contentUnits===null||$contentUnitLabel!=='','Bitte Einheit für den Stückpreis angeben.');
  $reason=field($row['priceReason']??'',500);
  $mode=$price===null?'request':($row['priceMode']??'fixed');
  check(in_array($mode,['request','from','fixed'],true)&&($mode!=='request'||$price===null),'Preisstatus und Betrag stimmen nicht überein.');
  $gross=$qty*($price??0);$limit+=$gross;
  check($limit<=MAX_OFFER_CENTS,'Gesamtwert aller Positionen überschreitet 10.000.000,00 €.');
  $net=$price===null?null:roundedOfferPart($gross,10000-$discount);
  $subtotal[$cycle]+=$gross;$totals[$cycle]+=$net??0;
  if($price===null)$warnings[]=$title.': Preis auf Anfrage.';
  $source=null;
  if($ref!==''){
   if(isset($previous[$id])&&$previous[$id]['ref']===$ref)$source=$previous[$id]['source'];
   else{check(isset($catalog[$ref]),'Katalogposition nicht mehr vorhanden. Bitte neu auswählen.');$p=$catalog[$ref];$source=['costCents'=>$p['costCents'],'minimumMargin'=>$p['minimumMargin'],'confirmed'=>$p['confirmed'],'catalogUnitCents'=>$p['unitCents'],'catalogUnit'=>$p['unit']??'','catalogVersion'=>$p['version']??null,'constraints'=>$p['constraints']??[]];}
  }
  $margin=null;
  if($source===null||$source['costCents']===null)$warnings[]=$title.': interne Kosten nicht hinterlegt.';
  elseif($net!==null){$margin=$net>0?round(($net-$source['costCents']*$qty)*100/$net,2):($source['costCents']>0?-100.0:0.0);
    if($net<$source['costCents']*$qty)$warnings[]=$title.': Verkauf unter internen Kosten.';
    if($source['minimumMargin']!==null&&$margin<$source['minimumMargin'])$warnings[]=$title.': Mindestmarge unterschritten.';
  }
  if($mode==='from')$warnings[]=$title.': Ab-Preis prüfen.';
  if($source!==null&&!$source['confirmed'])$warnings[]=$title.': Katalogpreis nicht bestätigt.';
  if($source!==null&&$price!==$source['catalogUnitCents']&&$reason==='')$warnings[]=$title.': Abweichung vom Katalogpreis begründen.';
  $lines[]=['id'=>$id,'ref'=>$ref,'title'=>$title,'description'=>$desc,'unit'=>$unit,'quantity'=>$qty,'unitCents'=>$price,'discountBp'=>$discount,'cycle'=>$cycle,'netCents'=>$net,'source'=>$source,'margin'=>$margin,'choiceGroup'=>$group,'comboRole'=>$comboRole,'recommended'=>$recommended,'defaultSelected'=>$defaultSelected,'referenceCents'=>$referenceCents,'referenceLabel'=>$referenceLabel,'displayQuantity'=>$displayQuantity,'contentUnits'=>$contentUnits,'contentUnitLabel'=>$contentUnitLabel,'due'=>$due,'priceReason'=>$reason,'priceMode'=>$mode];
 }
 $conditions=offerConditions(is_array($in['conditions']??null)?$in['conditions']:[]);
 $warnings=array_merge($warnings,discountMarginWarnings($lines,$conditions));
 return ['customer'=>$c,'subject'=>$subject,'validUntil'=>$valid,'lines'=>$lines,'subtotal'=>$subtotal,'totals'=>$totals,'warnings'=>array_values(array_unique($warnings)),'terms'=>field($in['terms']??'',8000),'internalNote'=>field($in['internalNote']??'',8000),
  'conditions'=>$conditions,
  'requestQuote'=>field($in['requestQuote']??'',10000)];
}
// Conservative per-position stress test, not a customer-facing allocation.
// All permitted V16 discounts are assumed active at the highest offered rate.
// Floor each remaining amount; aggregate cent rounding is not a per-line allocation.
function discountMarginWarnings(array $lines,array $rules):array{
 $warnings=[];
 $included=[];
 foreach($lines as $line)foreach($line['source']['constraints']['includes']??[] as $ref)$included[$ref]=true;
 foreach($lines as $line){
  $net=$line['netCents']??null;$source=$line['source']??null;
  if($net===null||$source===null||($source['costCents']??null)===null)continue;
  $rates=[];
  if(($rules['discountBp']??0)>0)$rates[]=$rules['discountBp'];
  if($line['cycle']==='Monatlich'){
   if(($rules['seoSocialCombo']??false)&&in_array($line['comboRole']??'',['seo','social'],true))$rates[]=$rules['comboBp']??500;
   if($rules['v16Contract']??false)array_push($rates,$rules['term12Bp']??500,$rules['prepayBp']??500,$rules['personalBp']??0);
  }
  $effective=$net;
  foreach($rates as $bp)$effective=intdiv($effective*(10000-$bp),10000);
  $cost=$source['costCents']*$line['quantity'];
  $margin=$effective>0?($effective-$cost)*100/$effective:($cost>0?-100:0);
  if($effective<$net&&($effective<$cost||($source['minimumMargin']!==null&&$margin<$source['minimumMargin'])))
   $warnings[]=$line['title'].': mögliche Kosten-/Margenunterschreitung bei maximalen Angebotsrabatten (konservative Einzelpositionsprüfung).';
  if($line['ref']!==''&&isset($included[$line['ref']])&&$cost>0)
   $warnings[]=$line['title'].': möglicherweise in anderem Paket enthalten; Gesamtkosten der Kombination separat prüfen.';
 }
 return array_values(array_unique($warnings));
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
  $warnings=array_values(array_unique(array_merge($old['warnings']??[],discountMarginWarnings($old['lines'],offerConditions($old['conditions']??[])))));
  check(!$warnings||($in['acknowledge']??false)===true,'Bitte interne Prüfhinweise einschließlich möglicher Rabatt-/Margenrisiken bestätigen.');
  foreach ($old['lines'] as $line) {
   check(($line['source']??null)===null||$line['unitCents']===$line['source']['catalogUnitCents']||!empty($line['priceReason']),
      'Bitte Preisabweichungen ausdrücklich begründen.');
  }
  $next=array_replace($old,['warnings'=>$warnings,'status'=>'approved','approvedAt'=>gmdate('c'),'revision'=>$old['revision']+1,'updatedAt'=>gmdate('c')]);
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
 $in['lines'][0]['unitCents']=null;
 $in['lines'][0]['cycle']='Projektbezogen';
 $in['lines'][0]['due']='Nach Abnahme des Entwurfs';
 $module=cleanOffer($in,$cat,null);
 check($module['lines'][0]['netCents']===null&&$module['lines'][0]['due']==='Nach Abnahme des Entwurfs','Open project price and milestone were lost.');
 $limit=$in;
 $limit['lines'][0]['unitCents']=MAX_OFFER_CENTS;
 $reject(fn()=>cleanOffer($limit,$cat,null));
 $o['internalNote']='private-test-note';
 $o['requestQuote']='private-test-request';
 $comboInput=$in;
 $comboInput['conditions']=['seoSocialCombo'=>true,'discountBp'=>0];
 $comboInput['lines'][0]['comboRole']='seo';
 $comboInput['lines'][0]['cycle']='Monatlich';
 $comboInput['lines'][1]['comboRole']='social';
 $comboOffer=cleanOffer($comboInput,$cat,null);
 check($comboOffer['conditions']['seoSocialCombo']===true&&$comboOffer['lines'][0]['comboRole']==='seo'&&$comboOffer['lines'][1]['comboRole']==='social','Combo condition or role lost.');
 $badCombo=$comboInput;$badCombo['conditions']['discountBp']=100;
 $reject(fn()=>cleanOffer($badCombo,$cat,null));
 $badCombo=$comboInput;$badCombo['lines'][0]['cycle']='Einmalig';
 $reject(fn()=>cleanOffer($badCombo,$cat,null));
 check(offerConditions([])['seoSocialCombo']===false&&offerConditions([])['v16Contract']===false,'Legacy offers must not get a new discount.');
 $v16=offerConditions(['v16Contract'=>true,'termMonths'=>12,'monthlyPayment'=>'prepaid','seoSocialCombo'=>true,'personalBp'=>300]);
 check($v16['term12Bp']===500&&$v16['prepayBp']===500&&$v16['comboBp']===500&&$v16['personalBp']===300,'V16 discount defaults or personal rate lost.');
 $reject(fn()=>offerConditions(['v16Contract'=>true,'termMonths'=>7]));
 $reject(fn()=>offerConditions(['v16Contract'=>true,'termMonths'=>12,'personalBp'=>10001]));
 $risk=['title'=>'Rabatt-Test','ref'=>'ref','cycle'=>'Monatlich','comboRole'=>'seo','netCents'=>10000,'quantity'=>1,'source'=>['costCents'=>8000,'minimumMargin'=>20.0,'constraints'=>[]]];
 check(count(discountMarginWarnings([$risk],$v16))===1,'Combined discounts must trigger margin warning.');
 check(discountMarginWarnings([$risk],offerConditions([]))===[],'No additional discount must not create warning.');
 $risk['cycle']='Einmalig';$risk['comboRole']='';
 check(discountMarginWarnings([$risk],$v16)===[],'V16 monthly discounts must not affect setup.');
 check(count(discountMarginWarnings([$risk],offerConditions(['discountBp'=>1000])))===1,'Generic discount margin warning missing.');
 $public=offerPublicConfig($o);
 check($public['schemaVersion']===2&&!isset($public['lines'][0]['source'],$public['internalNote'],$public['requestQuote']),'Private fields in customer snapshot.');
 $template=dirname(__DIR__,2).'/templates/angebote/master-template.html';
 if(is_file($template)){
  $linkDir=sys_get_temp_dir().'/creaid-offer-link-'.bin2hex(random_bytes(16));
  if(!mkdir($linkDir,0700))throw new RuntimeException('Could not create fixture dir');
  $now=new DateTimeImmutable('2029-12-01T00:00:00+00:00');
  try{
   $res=manageOfferLink($o,['action'=>'publishLink','days'=>3],$linkDir,$template,$now);
   $hash=$o['linkHash'];
   $before=offerLinkRecord($linkDir,$hash);
   check($before['schemaVersion']===2&&str_starts_with($res['url'],'/angebote/?t=')&&!str_contains($before['html'],'private-test-'),'Invalid customer snapshot.');
   manageOfferLink($o,['action'=>'renewLink','days'=>7],$linkDir,$template,$now);
   $after=offerLinkRecord($linkDir,$hash);
   check($before['htmlSha256']===$after['htmlSha256']&&$before['expiresAt']<$after['expiresAt'],'Renewal changed the offer snapshot.');
   manageOfferLink($o,['action'=>'revokeLink'],$linkDir,$template,$now);
   check(offerLinkRecord($linkDir,$hash)===null&&isset($o['linkRevokedAt']),'Revocation failed.');
  }finally{
   foreach(glob($linkDir.'/*.json')?:[] as $fixture)unlink($fixture);
   rmdir($linkDir);
  }
 }
 echo "Offer tests passed: numbering, totals, discounts, snapshots, conflict, approval protected storage and modular link lifecycle.\n";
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
$template=$dir.'/offer-master.html';$linkDir=$dir.'/customer-offers';
function withOfferLinkStatus(array $offer,string $dir): array {
 $offer['link']=offerLinkStatus($dir,$offer);
 unset($offer['linkHash']);
 return $offer;
}
function loadOfferCatalog(string $dir): array {
 return catalogItems(readDoc($dir.'/state.php',[]),readDoc($dir.'/published-catalog.php',[]));
}
try{
 if($action==='data'&&$method==='GET'){
  $s=readDoc($file,initialStore());$cat=loadOfferCatalog($dir);$options=[];
  foreach($cat as $p){unset($p['costCents'],$p['minimumMargin']);$options[]=$p;}
  send(200,['offers'=>array_map(fn($item)=>withOfferLinkStatus($item,$linkDir),array_values($s['offers'])),'catalog'=>$options]);
 }
 if($action==='preview'&&$method==='POST'){
  $raw=file_get_contents('php://input',false,null,0,1200001);
  check(is_string($raw)&&strlen($raw)<=1200000,'Anfrage zu groß.');
  $in=json_decode($raw,true);check(is_array($in),'Ungültige Anfrage.');
  $stored=readDoc($file,initialStore())['offers'][$in['id']??'']??null;
  if(($stored['status']??'draft')==='draft'){
   $preview=cleanOffer($in,loadOfferCatalog($dir),$stored);
   $preview+=['number'=>$stored['number']??'Entwurf','status'=>'draft'];
  }else $preview=$stored;
  send(200,['html'=>renderModularOffer($preview,$template)]);
 }
 if($action==='change'&&$method==='POST'){
  $raw=file_get_contents('php://input',false,null,0,1200001);check(is_string($raw)&&strlen($raw)<=1200000,'Anfrage zu groß.');$in=json_decode($raw,true);check(is_array($in),'Ungültige Anfrage.');
  $lock=fopen($dir.'/offers-v1.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Lock failed');
  try {
   $s=readDoc($file,initialStore());
   $now=new DateTimeImmutable('now',new DateTimeZone('Europe/Berlin'));
   $result=[];
   if (in_array($in['action']??'', ['publishLink','renewLink','revokeLink'], true)) {
    $id=field($in['id']??'',100,true);$o=$s['offers'][$id]??null;
    check(is_array($o)&&$o['revision']===($in['revision']??null),'Angebot wurde inzwischen geändert. Bitte neu laden.');
    $result=manageOfferLink($o,$in,$linkDir,$template,$now);
    $o['revision']++;
    $o['updatedAt']=$now->format(DateTimeInterface::ATOM);
    $s['offers'][$id]=$o;
   } else $o=change($s,$in,loadOfferCatalog($dir),$now->format('Y-m-d'));
   try {
    writeDoc($file,$s);
   } catch (Throwable $e) {
    if (isset($result['rollback'])) {
     [$path,$before]=$result['rollback'];
     if ($before===null) @unlink($path);
     else offerWriteLink($path,$before);
    }
    throw $e;
   }
  } finally {flock($lock,LOCK_UN);fclose($lock);}
  send(200,['offer'=>withOfferLinkStatus($o,$linkDir),'url'=>$result['url']??null]);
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
const money=n=>n===null?'Auf Anfrage':new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(n/100);
const cycles=['Einmalig','Monatlich','Jährlich','Projektbezogen'];
const stateLabels={draft:'Entwurf',approved:'Freigegeben',archived:'Archiviert'};
const uid=()=>crypto.randomUUID();
const today=()=>{const d=new Date();d.setDate(d.getDate()+30);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0')};
const blank=()=>({id:'',revision:0,status:'draft',subject:'',validUntil:today(),customer:{company:'',contact:'',email:'',address:''},lines:[],terms:'',internalNote:'',requestQuote:'',conditions:{termMonths:0,monthlyPayment:'monthly',discountBp:0,seoSocialCombo:false,comboBp:500,v16Contract:false,term12Bp:500,prepayBp:500,personalBp:0,paymentTerms:'',reverseCharge:false}});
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
function totals(){
 const t=$('totals');if(!t)return;t.replaceChildren();
 const rules=current.conditions??{};
 if((rules.seoSocialCombo||rules.v16Contract)&&rules.discountBp){t.append(el('p','warning','Für V16 bitte den persönlichen statt des allgemeinen Angebotsrabatts verwenden.'));return;}
 if(rules.v16Contract&&![6,12].includes(rules.termMonths)){t.append(el('p','warning','V16: 6 oder 12 Monate als Vorauswahl einstellen.'));return;}
 if([rules.comboBp??500,rules.term12Bp??500,rules.prepayBp??500,rules.personalBp??0].some(v=>!Number.isInteger(v)||v<0||v>10000)){t.append(el('p','warning','Rabatte zwischen 0 und 100 % eingeben.'));return;}
 if(current.lines.some(l=>l.comboRole&&l.cycle!=='Monatlich')){t.append(el('p','warning','Kombirabatt-Kategorien nur für monatliche Leistungen verwenden.'));return;}
 const net=Object.fromEntries(cycles.map(c=>[c,0]));
 const groups=new Set(),shown=new Set(),open=new Set();
 const defaults=new Map(current.lines.filter(l=>l.choiceGroup&&l.defaultSelected).map(l=>[l.choiceGroup,l.id]));
 const combo={seo:0,social:0},comboKnown=new Set();
 let limit=0;
 for(const l of current.lines){
  const price=l.unitCents, gross=l.quantity*(price??0);
  limit+=gross;
  if(!Number.isInteger(l.quantity)||l.quantity<1||l.quantity>100000||price!==null&&(!Number.isSafeInteger(price)||price<0)||!Number.isInteger(l.discountBp)||l.discountBp<0||l.discountBp>10000||limit>1000000000){
   t.append(el('p','warning','Menge, Preis, Rabatt und Gesamtgrenze prüfen.'));return;
  }
  if(l.choiceGroup){
   if(defaults.has(l.choiceGroup)&&defaults.get(l.choiceGroup)!==l.id)continue;
   if(groups.has(l.choiceGroup))continue;
   groups.add(l.choiceGroup);
  }
  shown.add(l.cycle);
  if(price===null)open.add(l.cycle);
  else {
   const amount=Math.floor((gross*(10000-l.discountBp)+5000)/10000);
   net[l.cycle]+=amount;
   if(l.cycle==='Monatlich'&&['seo','social'].includes(l.comboRole)){combo[l.comboRole]+=amount;comboKnown.add(l.comboRole);}
  }
 }
 for(const c of cycles.filter(x=>shown.has(x))){
  const part=(amount,bp)=>Math.floor((amount*bp+5000)/10000);
  const comboReduction=c==='Monatlich'&&rules.seoSocialCombo&&comboKnown.size===2?part(combo.seo+combo.social,rules.comboBp??500):0;
  let amount=net[c]-part(net[c],rules.discountBp??0)-comboReduction;
  if(c==='Monatlich'&&rules.v16Contract){
   amount-=part(amount,rules.termMonths===12?(rules.term12Bp??500):0);
   amount-=part(amount,rules.monthlyPayment==='prepaid'?(rules.prepayBp??500):0);
   amount-=part(amount,rules.personalBp??0);
  }
  row(t,c+' · Vorauswahl',open.has(c)?'Bekannt: '+money(amount)+' + offene Positionen':money(amount));
  if(c==='Monatlich'&&rules.v16Contract)row(t,'Vertragswert · '+rules.termMonths+' Monate',money(amount*rules.termMonths)+(open.has(c)?' + offene Positionen':''));
 }
}
function list(){const q=$('search').value.toLowerCase(),f=$('filter').value,l=$('list');l.replaceChildren();const arr=offers.filter(o=>(f?o.status===f:o.status!=='archived')&&[o.number,o.subject,o.customer.company,o.customer.contact].join(' ').toLowerCase().includes(q)).sort((a,b)=>b.updatedAt.localeCompare(a.updatedAt));for(const o of arr){const b=btn(o.number+' · '+(o.customer.company||o.customer.contact),()=>{if(discard()){current=clone(o);dirty=false;note('');render()}},'entry'+(o.id===current.id?' active':''));b.append(el('small','',stateLabels[o.status]+' · '+o.subject));l.append(b)}if(!arr.length)l.append(el('p','muted','Keine passenden Angebote.'))}
function add(p){if(current.status!=='draft'||busy)return;current.lines.push({id:uid(),ref:p?.ref||'',title:p?.name||'',description:p?.description||'',unit:p?.unit||'',quantity:p?.defaultQuantity??1,unitCents:p?.unitCents??null,priceMode:p?.priceMode==='from'?'from':'fixed',discountBp:0,cycle:p?.cycle||'Einmalig',choiceGroup:'',due:'',priceReason:''});mark();render();if(p&&p.unitCents===null)note('Kein Katalogpreis hinterlegt. Bitte Einzelpreis manuell festlegen.')}
function remove(i){if(!confirm('Diese Position wirklich entfernen?'))return;const deleted=current.lines.splice(i,1)[0];clearTimeout(timer);const owner=current;undo=()=>{if(current!==owner||busy||current.status!=='draft')return;current.lines.splice(Math.min(i,current.lines.length),0,deleted);undo=null;mark();render()};mark();render();timer=setTimeout(()=>{undo=null;$('undo')?.remove()},10000)}
function render(){const c=current,edit=$('editor');edit.replaceChildren();$('heading').textContent=c.number||'Neues Angebot';$('meta').textContent=(c.number||'Noch ohne Nummer')+' · '+stateLabels[c.status]+(dirty?' · ungespeichert':'');const g=el('div','grid');g.append(input('Firma',c.customer.company,v=>c.customer.company=v),input('Ansprechpartner',c.customer.contact,v=>c.customer.contact=v),input('E-Mail',c.customer.email,v=>c.customer.email=v,{type:'email'}),input('Gültig bis',c.validUntil,v=>c.validUntil=v,{type:'date'}));const addr=input('Anschrift',c.customer.address,v=>c.customer.address=v,{area:true}),subject=input('Betreff / Projekt',c.subject,v=>c.subject=v);addr.classList.add('full');subject.classList.add('full');g.append(addr,subject);edit.append(g);
 const section=el('div','section');section.append(el('h2','','Positionen'));if(c.status==='draft'){const bar=el('div','catalogbar'),s=el('select');s.setAttribute('aria-label','Katalogposition');s.append(el('option','','Katalogposition wählen …'));s.options[0].value='';for(const p of catalog){const o=el('option','',p.name+(p.unit?' · '+p.unit:'')+' · '+(p.unitCents===null?'Preis offen':money(p.unitCents))+(p.confirmed?'':' · Prüfung offen'));o.value=p.ref;s.append(o)}s.disabled=busy;const b=btn('Hinzufügen',()=>{const p=catalog.find(x=>x.ref===s.value);if(p)add(p);else note('Bitte eine Katalogposition auswählen.')});bar.append(s,b);section.append(bar,btn('+ Freie Position',()=>add(null)));if(undo){const u=btn('Entfernen rückgängig machen',()=>undo?.());u.id='undo';section.append(u)}}
 c.lines.forEach((l,i)=>{const a=el('div','line'),title=el('div','line-title');title.append(el('h3','','Position '+(i+1)));if(c.status==='draft')title.append(btn('Entfernen',()=>remove(i),'danger'));a.append(title,input('Bezeichnung',l.title,v=>l.title=v),input('Leistungsumfang / Beschreibung',l.description,v=>l.description=v,{area:true}));const g=el('div','linegrid');g.append(select('Abrechnung',l.cycle,cycles,v=>l.cycle=v),input('Menge',l.quantity,v=>l.quantity=v===''?NaN:Number(v),{type:'number',min:1,max:100000,step:1}),input('Einheit (optional)',l.unit||'',v=>l.unit=v),input('Einzelpreis € netto',Number.isFinite(l.unitCents)?l.unitCents/100:'',v=>l.unitCents=v===''?null:Math.round(Number(v)*100),{type:'number',min:0,step:.01}),input('Rabatt %',Number.isFinite(l.discountBp)?l.discountBp/100:'',v=>l.discountBp=v===''?NaN:Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}));g.append(select('Preisdarstellung',l.priceMode==='from'?'Ab-Preis':'Festpreis oder offen',['Festpreis oder offen','Ab-Preis'],v=>l.priceMode=v==='Ab-Preis'?'from':'fixed'),input('Paketgruppe · für Alternativen',l.choiceGroup||'',v=>l.choiceGroup=v),
 select('Kombirabatt-Kategorie (nur monatlich)',({seo:'SEO',social:'Social Media'})[l.comboRole]||'Keine',['Keine','SEO','Social Media'],v=>l.comboRole=({SEO:'seo','Social Media':'social'})[v]||''),
 select('Paketempfehlung',l.recommended?'Empfohlen':'Keine',['Keine','Empfohlen'],v=>l.recommended=v==='Empfohlen'),
 select('Vorauswahl in Paketgruppe',l.defaultSelected?'Vorausgewählt':'Automatisch',['Automatisch','Vorausgewählt'],v=>{l.defaultSelected=v==='Vorausgewählt';if(l.defaultSelected&&l.choiceGroup){for(const other of c.lines)if(other!==l&&other.choiceGroup===l.choiceGroup)other.defaultSelected=false;}render();}),
 input('Vergleichspreis für gleichen Umfang (€ netto, optional)',l.referenceCents==null?'':l.referenceCents/100,v=>l.referenceCents=v===''?null:Math.round(Number(v)*100),{type:'number',min:.01,step:.01}),
 input('Vergleichsgrundlage (z. B. gleicher Umfang zum Kompaktpreis)',l.referenceLabel||'',v=>l.referenceLabel=v),
 input('Leistungsmenge für Kunden (optional)',l.displayQuantity||'',v=>l.displayQuantity=v),
 input('Anzahl für Stückpreis (optional)',l.contentUnits??'',v=>l.contentUnits=v===''?null:Number(v),{type:'number',min:1,max:100000,step:1}),
 input('Einheit für Stückpreis (z. B. pro Blogartikel)',l.contentUnitLabel||'',v=>l.contentUnitLabel=v),
 input('Fälligkeit / Meilenstein',l.due||'',v=>l.due=v),
 input('Begründung bei Preisabweichung',l.priceReason||'',v=>l.priceReason=v));
 if(l.source?.catalogVersion)a.append(el('p','muted','Katalogstand: '+l.source.catalogVersion));
 a.append(g);section.append(a)});if(!c.lines.length)section.append(el('p','muted','Noch keine Positionen. Katalogposition oder freie Position hinzufügen.'));const t=el('div');t.id='totals';section.append(t);edit.append(section);
 c.conditions??=blank().conditions;
 const terms=el('div','section'), rules=c.conditions;terms.append(el('h2','','Zahlung und Angebotsrabatt'));
 const ruleGrid=el('div','grid');
 const payment=select('Monatliche Positionen',rules.monthlyPayment==='prepaid'?'Vorauszahlung':'Monatlich', ['Monatlich','Vorauszahlung'],v=>rules.monthlyPayment=v==='Vorauszahlung'?'prepaid':'monthly');
 const tax=select('Reverse-Charge-Hinweis',rules.reverseCharge?'Anwendbarkeit bestätigt':'Aus',['Aus','Anwendbarkeit bestätigt'],v=>rules.reverseCharge=v!=='Aus');
 ruleGrid.append(input('Vertragslaufzeit in Monaten · 0 = offen',rules.termMonths,v=>rules.termMonths=Number(v),{type:'number',min:0,max:60,step:1}),payment,
 input('Angebotsrabatt %',rules.discountBp/100,v=>rules.discountBp=Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}),tax,
 select('Kombirabatt SEO + Social Media',rules.seoSocialCombo?'Aktiv':'Aus',['Aus','Aktiv'],v=>rules.seoSocialCombo=v==='Aktiv'),
 input('Kombirabatt %',(rules.comboBp??500)/100,v=>rules.comboBp=Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}),
 select('V16 · Kunde wählt 6/12 Monate und Zahlungsweise',rules.v16Contract?'Aktiv':'Aus',['Aus','Aktiv'],v=>{rules.v16Contract=v==='Aktiv';if(rules.v16Contract&&![6,12].includes(rules.termMonths)){rules.termMonths=12;render();}}),
 input('12 Monate · Rabatt %',(rules.term12Bp??500)/100,v=>rules.term12Bp=Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}),
 input('Vorauszahlung · Rabatt %',(rules.prepayBp??500)/100,v=>rules.prepayBp=Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}),
 input('V16 · persönlicher Rabatt %',(rules.personalBp??0)/100,v=>rules.personalBp=Math.round(Number(v)*100),{type:'number',min:0,max:100,step:.01}));
 terms.append(el('p','muted','V16: Kombi → Laufzeit → Vorauszahlung → persönlich. Nur monatliche Leistungen; einmalige, jährliche und projektbezogene Positionen separat. 6 Monate und monatliche Zahlung ohne jeweiligen Zusatzrabatt. 0 % deaktiviert einen Rabatt. Allgemeiner Angebotsrabatt bleibt für Angebote ohne V16 und Kombi verfügbar.'));
 terms.append(ruleGrid,input('Zahlungsbedingungen',rules.paymentTerms,v=>rules.paymentTerms=v,{area:true}),
 input('Ursprüngliche Kalkulation aus Kundenanfrage · intern',c.requestQuote||'',v=>c.requestQuote=v,{area:true}));
 if(c.status==='draft')terms.append(btn('Positionen aus Anfrage übernehmen',importRequest));
 terms.append(input('Konditionen / Hinweise für den Kunden',c.terms,v=>c.terms=v,{area:true}),input('Interne Notiz (nicht im PDF)',c.internalNote,v=>c.internalNote=v,{area:true}));edit.append(terms);if(c.warnings?.length&&!dirty){const w=el('div','warning');w.append(el('strong','','Interne Prüfhinweise'));for(const x of c.warnings)w.append(el('div','',x));edit.append(w)}
 const b=$('buttons');b.replaceChildren();if(c.status==='draft')b.append(btn('Entwurf speichern',()=>change('save'),'primary'));b.append(btn('V16-Kundenvorschau',previewOffer));if(c.id){const clean=(label,fn,cls='')=>{const x=btn(label,fn,cls);x.dataset.clean='1';x.disabled=busy||dirty;b.append(x)};if(c.status==='draft')clean('Intern freigeben',()=>{if(confirm('Angebot einfrieren und intern freigeben? Es wird nichts versendet.')){const acknowledge=!c.warnings?.length||confirm('Interne Kosten-/Margenhinweise wurden geprüft?');if(acknowledge)change('approve',true)}});clean('Drucken / PDF speichern',printOffer);clean('Duplizieren',()=>{if(!discard())return;const x=clone(c);current={...blank(),customer:x.customer,subject:x.subject,lines:x.lines.map(l=>({...l,id:uid()})),terms:x.terms,internalNote:x.internalNote,conditions:x.conditions,requestQuote:x.requestQuote};dirty=true;undo=null;note('Neue Kopie · bitte Preise erneut prüfen.');render()});if(c.link?.state==='active'){
 clean('Link verlängern',()=>linkAction('renewLink'));
 clean('Link widerrufen',()=>{if(confirm('Kundenlink widerrufen?'))change('revokeLink')});
 }else if(c.status==='approved')clean('Kundenlink veröffentlichen',()=>linkAction('publishLink'),'primary');
 if(c.link?.expiresAt)b.append(el('span','muted','Kundenlink: '+({active:'aktiv',expired:'abgelaufen',revoked:'widerrufen'}[c.link.state]||'inaktiv')+' · '+new Date(c.link.expiresAt).toLocaleDateString('de-DE')));
 if(c.status!=='archived')clean('Archivieren',()=>{if(confirm('Angebot archivieren? Es bleibt in der Historie erhalten.'))change('archive')})}totals();list()}
function importRequest(){
 try{
  const raw=(current.requestQuote||'').split('\n').find(s=>s.startsWith('Auswahldaten: '));
  if(!raw)throw Error('Keine strukturierten Auswahldaten. Bitte die Positionen manuell wählen.');
  const request=JSON.parse(raw.slice('Auswahldaten: '.length));
  if(!Array.isArray(request.selection)||request.selection.length>100)throw Error('Ungültige Paketauswahl.');
  const lines=[];
  const seen=new Set(current.lines.map(l=>l.ref));
  for(const item of request.selection){
   if(!Array.isArray(item)||item.length!==3||!Number.isInteger(item[2])||item[2]<1||item[2]>100000)throw Error('Ungültige Menge oder Position.');
   const ref=JSON.stringify(item.slice(0,2));
   if(seen.has(ref))continue;
   const pkg=catalog.find(p=>p.ref===ref);
   if(!pkg)throw Error('Eine Position ist nicht mehr im Katalog. Bitte den ursprünglichen Stand vergleichen.');
   seen.add(ref);
   lines.push({id:uid(),ref,title:pkg.name,description:pkg.description,unit:pkg.unit,quantity:item[2],unitCents:pkg.unitCents,priceMode:pkg.priceMode==='from'?'from':'fixed',discountBp:0,cycle:pkg.cycle,choiceGroup:'',due:'',priceReason:''});
  }
  current.lines.push(...lines);mark();render();
  note('Positionen zum aktuellen Katalog übernommen. Bitte ursprüngliche Preise, Rabatte und Preisversion '+String(request.version||'')+' prüfen.');
 }catch(error){note(error.message);}
}
async function previewOffer(){
 if(busy)return;
 const tab=window.open('about:blank','_blank');if(!tab){note('Bitte Vorschaufenster im Browser erlauben.');return;}
 tab.opener=null;
 try {
  const r=await api('preview',current);
  const url=URL.createObjectURL(new Blob([r.html],{type:'text/html'}));
  tab.location.replace(url);
  setTimeout(()=>URL.revokeObjectURL(url),60000);
 }catch(e){tab.close();note(e.message);}
}
function linkAction(action){
 const renewal=action==='renewLink';
 const answer=prompt(renewal?'Neue Restlaufzeit in Tagen, maximal 60:':'Freigegebenes Angebot als persönlichen Link veröffentlichen. Laufzeit in Tagen, maximal 60:',renewal?'45':'30');
 if(answer===null)return;
 const days=Number(answer);
 if(!Number.isInteger(days)||days<1||days>60){note('Bitte 1 bis 60 Tage eingeben.');return;}
 change(action,false,days);
}
function showLink(url) {
 const status=$('status');
 const address=new URL(url,location.origin).href;
 const field=el('input');field.value=address;field.readOnly=true;field.setAttribute('aria-label','Persönlicher Kundenlink');
 const copy=btn('Link kopieren',async()=>{try{await navigator.clipboard.writeText(address);copy.textContent='Kopiert'}catch{field.focus();field.select()}});
 status.append(field,copy);field.focus();field.select();
}
async function change(action,acknowledge=false,days){
 if(busy)return;
 if(action!=='save'&&dirty){note('Zuerst den Entwurf speichern.');return;}
 busy=true;render();
 let link=null;
 try{
  const req=action==='save'?{...current,action}:{action,id:current.id,revision:current.revision,acknowledge,days};
  const r=await api('change',req);const o=r.offer;
  offers=offers.filter(x=>x.id!==o.id);offers.push(o);current=clone(o);dirty=false;undo=null;link=r.url;
  note({save:'Entwurf gespeichert.',approve:'Intern freigegeben.',archive:'Angebot archiviert.',publishLink:'Kundenlink veröffentlicht. Bitte jetzt kopieren.',renewLink:'Kundenlink verlängert.',revokeLink:'Kundenlink widerrufen.'}[action]);
 }catch(e){note(e.message)}
 finally{busy=false;render();if(link)showLink(link)}
}
function printOffer(){if(dirty||!current.id)return;const c=current;if(c.lines.some(l=>l.choiceGroup||l.unitCents===null)||c.conditions?.discountBp||c.conditions?.seoSocialCombo||c.conditions?.v16Contract){previewOffer();return}const p=$('print');p.replaceChildren();const h=el('div','printhead'),brand=el('strong','','CreAid-Media');h.append(brand,el('small','','Erste Hilfe für Ihre Marke'));p.append(h);const m=el('div','printmeta');m.append(el('p','',[c.customer.company,c.customer.contact,c.customer.address,c.customer.email].filter(Boolean).join('\n')),el('p','','Angebotsnummer: '+c.number+'\nErstellt: '+new Date(c.createdAt).toLocaleDateString('de-DE')+'\nGültig bis: '+c.validUntil.split('-').reverse().join('.')));p.append(m,el('h1','',c.subject));if(c.status!=='approved')p.append(el('p','draft',c.status==='archived'?'ARCHIVKOPIE':'ENTWURF – NICHT FREIGEGEBEN'));for(const [i,l] of c.lines.entries()){const n=el('div','printline');n.append(el('h3','',(i+1)+'. '+l.title));if(l.description)n.append(el('p','pre',l.description));row(n,l.cycle+' · '+l.quantity+(l.unit?' '+l.unit:'')+' × '+money(l.unitCents)+(l.discountBp?' · '+(l.discountBp/100).toLocaleString('de-DE')+' % Rabatt':''),money(l.netCents));p.append(n)}const t=el('div','printtotals');for(const cycle of cycles.filter(x=>c.lines.some(l=>l.cycle===x))){if(c.subtotal[cycle]!==c.totals[cycle])row(t,cycle+' · vor Rabatt',money(c.subtotal[cycle]));row(t,cycle+' · netto',money(c.totals[cycle]))}p.append(t,el('p','muted','Alle Beträge in EUR netto, ggf. zzgl. gesetzlich anfallender Steuern. Nur für Geschäftskunden.'));if(c.terms)p.append(el('h2','','Konditionen'),el('p','pre',c.terms));p.append(el('div','printfoot','CreAid-Media · info@creaid-media.de · creaid-media.de · Unternehmensangaben: creaid-media.de/impressum'));p.setAttribute('aria-hidden','false');window.print();p.setAttribute('aria-hidden','true')}
$('new').onclick=()=>{if(discard()){current=blank();dirty=false;undo=null;note('');render()}};$('search').oninput=list;$('filter').onchange=list;window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
(async()=>{busy=true;render();try{const r=await api('data');offers=r.offers;catalog=r.catalog;note(catalog.length?'':'Noch kein gespeicherter Leistungskatalog. Freie Positionen sind möglich.')}catch(e){note(e.message)}finally{busy=false;render()}})();
</script></body></html>