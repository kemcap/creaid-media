<?php
declare(strict_types=1);
// V2.4: explicit publication of allowlisted fields from persisted drafts.
// No public reads of state.php, config.php, history, costs or unapproved prices.
const ENVELOPE = "<?php http_response_code(404); exit; __halt_compiler(); ?>\n";
const CYCLES = ['Einmalig','Monatlich','Jährlich'];
final class CatalogError extends RuntimeException {}
function ensure(bool $ok,string $message): void {if(!$ok)throw new CatalogError($message);}
function enc(mixed $v): string {return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_LINE_TERMINATORS);}
function readProtected(string $path): ?array {
    if(!is_file($path))return null;
    $raw=file_get_contents($path);
    if($raw===false||!str_starts_with($raw,ENVELOPE))throw new RuntimeException('Invalid envelope');
    $v=json_decode(substr($raw,strlen(ENVELOPE)),true,512,JSON_THROW_ON_ERROR);
    if(!is_array($v))throw new RuntimeException('Invalid document');
    return $v;
}
function writeProtected(string $path,array $value): void {
    $tmp=dirname($path).'/.catalog-'.bin2hex(random_bytes(16)).'.php';
    try {
        $raw=ENVELOPE.enc($value);
        if(file_put_contents($tmp,$raw)!==strlen($raw)||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Write failed');
    } finally {if(is_file($tmp))unlink($tmp);}
}
function txt(mixed $v,int $limit=4000): string {
    ensure(is_string($v)&&strlen($v)<=$limit,'Ungültiges öffentliches Textfeld.');
    return $v;
}
function pair(mixed $v): string {
    ensure(is_array($v)&&array_is_list($v)&&count($v)===2&&is_string($v[0])&&is_string($v[1])&&strlen($v[0])<=300&&strlen($v[1])<=300&&$v[0]!==''&&$v[1]!=='','Ungültige Paket-ID.');
    return enc($v);
}
function refs(mixed $v): array {
    ensure(is_array($v)&&array_is_list($v)&&count($v)<=500,'Ungültige Kombinationsregel.');
    $out=[];
    foreach($v as $r){ensure(is_string($r),'Ungültige Referenz.');$a=json_decode($r,true);$k=pair($a);$out[$k]=$a;}
    return array_values($out);
}
function cents(mixed $v): int {
    ensure((is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0&&$v<=100000000&&abs($v*100-round($v*100))<0.0001,'Preis muss eine gültige Euro-Zahl mit höchstens zwei Nachkommastellen sein.');
    return (int)round($v*100);
}
function approvedAdditionalDiscounts(array $draft): ?array {
    if (($draft['approved'] ?? false) !== true) return null;
    $rate = static function(mixed $value): int|float {
        ensure((is_int($value) || is_float($value)) && is_finite((float)$value) &&
            $value >= 0 && $value < 100 && abs($value * 100 - round($value * 100)) < 0.0001,
            'Ungültiger freigegebener Rabattsatz.');
        return $value;
    };
    $volume = $draft['volume'] ?? null;
    ensure(is_array($volume) && array_is_list($volume) && count($volume) === 3, 'Ungültige Mengenrabattstaffel.');
    $volume = array_map($rate, $volume);
    ensure($volume[0] <= $volume[1] && $volume[1] <= $volume[2], 'Die Mengenrabattstaffel muss aufsteigend sein.');
    return ['volume'=>$volume, 'seoSocial'=>$rate($draft['seoSocial'] ?? null),
        'halfYear'=>$rate($draft['halfYear'] ?? null), 'year'=>$rate($draft['year'] ?? null)];
}
function roundedDiscount(int $cents, float $rate): int {
    $basisPoints = (int)round($rate * 100);
    return intdiv($cents, 10000) * $basisPoints + intdiv(($cents % 10000) * $basisPoints + 5000, 10000);
}
function compileCatalog(array $draft): array {
    $services=$draft['services']??null;
    ensure(is_array($services)&&count($services)<=1000,'Ungültiger Leistungskatalog.');
    $discountDraft=$draft['discounts']??[];
    $packageBookingApproved=($discountDraft['packageBookingApproved']??false)===true;
    $additional=approvedAdditionalDiscounts($discountDraft);
    $combination=null;
    if($packageBookingApproved){
        $combination=$discountDraft['combination']??null;
        ensure(is_array($combination)&&array_is_list($combination)&&count($combination)===6,'Ungültige Paketbuchungs-Rabattstaffel.');
        foreach($combination as $i=>$rate){
            ensure((is_int($rate)||is_float($rate))&&is_finite((float)$rate)&&$rate>=0&&$rate<=8,'Paketbuchungsrabatt darf höchstens 8 % betragen.');
            if($i===0)ensure((float)$rate===0.0,'Die erste Rabattstufe muss 0 % betragen.');
            if($i>0)ensure($rate>=$combination[$i-1],'Paketbuchungsrabatte müssen monoton steigen.');
        }
    }
    if($additional!==null)ensure(max($combination??[0])+$additional['seoSocial']+max($additional['volume'])<100,
        'Kombinierte Rabatte müssen unter 100 % bleiben.');
    $out=[];$all=[];$serviceIds=[];
    foreach($services as $s){
        ensure(is_array($s),'Ungültige Leistung.');
        $sid=txt($s['id']??null,300);ensure($sid!==''&&!isset($serviceIds[$sid]),'Doppelte Leistungs-ID.');$serviceIds[$sid]=true;
        if(($s['status']??null)!=='confirmed')continue;
        $packages=[];$volumeTier=0;
        foreach($s['packages']??[] as $p){
            ensure(is_array($p),'Ungültiges Paket.');
            $r=$p['release']??[];
            ensure(is_array($r),'Ungültige Freigabe.');
            $tier=($r['role']??'base')==='base'?min($volumeTier++,2):null;
            $billing=$p['billing']??[];ensure(is_array($billing),'Ungültige interne Preisgestaltung.');
            $web=($s['website']??false)===true&&($r['website']??false)===true;
            $calc=($s['calculator']??false)===true&&($r['calculator']??false)===true;
            if(!$web&&!$calc)continue;
            $pid=txt($p['id']??null,300);$key=pair([$sid,$pid]);ensure(!isset($all[$key]),'Doppelte Paket-ID.');
            $name=txt($p['name']??null,300);ensure(trim($name)!=='','Paketname fehlt.');
            $legacyMode=$r['mode']??'inherit';
            $billingMode=$billing['mode']??null;
            if(!in_array($billingMode,['flat','unit'],true))$billingMode=($legacyMode==='quantity'||($legacyMode==='inherit'&&($s['type']??'')==='Mengenpreis'))?'unit':'flat';
            if($legacyMode==='quantity')$billingMode='unit';
            $displayMode=in_array($legacyMode,['from','request'],true)?$legacyMode:'inherit';
            if(($r['showPrice']??true)===false)$displayMode='request';
            if($displayMode==='inherit'&&($s['type']??'')==='Auf Anfrage')$displayMode='request';
            ensure(in_array($billingMode,['flat','unit'],true),'Ungültiges internes Abrechnungsmodell.');
            ensure(in_array($displayMode,['inherit','from','request'],true),'Ungültige Kunden-Preisangabe.');
            $mode=$displayMode==='request'?'request':($displayMode==='from'?'from':($billingMode==='unit'?'quantity':'fixed'));
            $cycle=$s['cycle']??'';ensure(in_array($cycle,CYCLES,true),'Ungültiger Abrechnungszeitraum.');
            $show=$mode!=='request';
            $price=$show?cents($p['price']??null):null;
            // Do not publish a price below a configured minimum gross margin.
            if($show&&isset($s['minimumMargin'])){
                $margin=$s['minimumMargin'];
                ensure((is_int($margin)||is_float($margin))&&$margin>=0&&$margin<=100,'Ungültige interne Margenvorgabe.');
                if($margin>0){
                    $cost=cents($p['cost']??null);
                    ensure($price>0&&(($price-$cost)*100/$price+0.000001)>=$margin,'Mindestmarge nicht erfüllt oder interne Kosten fehlen: '.$name);
                }
            }
            $quantity=null;
            if($billingMode==='unit'){
                $customerSelectable=array_key_exists('customerQuantity',$r)?$r['customerQuantity']===true:($legacyMode==='quantity'||($legacyMode==='inherit'&&($s['type']??'')==='Mengenpreis'));
                $unit=trim(txt($billing['unit']??'',120));if($unit==='')$unit=trim(txt($r['unit']??'',120));
                $min=$customerSelectable?($r['min']??1):1;$max=$customerSelectable?($r['max']??null):null;
                ensure(is_int($min)&&$min>=1&&$min<=100000&&($max===null||(is_int($max)&&$max>=$min&&$max<=100000)),'Ungültiger Mengenbereich: '.$name);
                $storedDefault=$billing['quantity']??null;$defaultQuantity=is_int($storedDefault)?$storedDefault:($customerSelectable?$min:1);
                ensure($defaultQuantity>=1&&$defaultQuantity<=100000,'Ungültige interne Vorgabemenge: '.$name);
                if($customerSelectable)ensure($defaultQuantity>=$min&&($max===null||$defaultQuantity<=$max),'Interne Vorgabemenge außerhalb des Kunden-Mengenbereichs: '.$name);
                $quantity=['unit'=>$unit,'min'=>$min,'max'=>$max,'defaultQuantity'=>$defaultQuantity,'customerSelectable'=>$customerSelectable];
            }
            $features=$p['features']??[];ensure(is_array($features)&&array_is_list($features)&&count($features)<=200,'Ungültiger Leistungsumfang.');
            $item=['id'=>$pid,'name'=>$name,'priceCents'=>$price,'priceMode'=>$mode,'billingMode'=>$billingMode,'showPrice'=>$show,'features'=>array_map(fn($x)=>txt($x),$features),'description'=>txt($r['description']??''),'website'=>$web,'calculator'=>$calc,'recommended'=>($r['recommended']??false)===true,'quantity'=>$quantity];
            if($calc){
                $role=$r['role']??'base';ensure(in_array($role,['base','addon'],true),'Ungültige Paketrolle.');
                $item['role']=$role;$item['selectionGroup']=$role==='base'?$sid:null;
                if($additional!==null&&($s['volume']??false)===true&&$tier!==null)$item['volumeTier']=$tier;
                foreach(['requires','requiresAny','includes','excludes'] as $field)$item[$field]=refs($r[$field]??[]);
            }
            $packages[]=$item;$all[$key]=$item+['serviceId'=>$sid,'cycle'=>$cycle,'main'=>($s['main']??false)===true,'combo'=>($s['combo']??false)===true];
        }
        if($packages)$out[]=['id'=>$sid,'name'=>txt($s['name']??null,300),'category'=>txt($s['category']??null,300),'cycle'=>$s['cycle'],'main'=>($s['main']??false)===true,'combo'=>$packageBookingApproved&&($s['combo']??false)===true,
            'advance'=>$additional!==null&&($s['advance']??false)===true&&$s['cycle']==='Monatlich','packages'=>$packages];
    }
    foreach($all as $key=>$p){
        if(!$p['calculator'])continue;
        foreach(['requires','requiresAny','includes','excludes'] as $field)foreach($p[$field] as $ref){
            $k=pair($ref);
            ensure($key!==$k&&isset($all[$k])&&$all[$k]['calculator'],'Ungültige oder nicht freigegebene Paketreferenz.');
            if($field!=='excludes')ensure(!in_array($ref,$p['excludes'],true)&&!in_array(json_decode($key,true),$all[$k]['excludes'],true),'Widersprüchliche Kombinationsregel.');
            if($field==='includes')ensure($all[$k]['billingMode']!=='unit','Mengenpakete benötigen eine eigene Mengenwahl und dürfen nicht pauschal enthalten sein.');
        }
        if($p['role']==='addon'){
            $base=false;foreach(array_merge($p['requires'],$p['requiresAny']) as $ref)if(($all[pair($ref)]['role']??'')==='base')$base=true;
            ensure($base,'Zusatzmodul benötigt ein Basispaket.');
        }
        foreach(array_merge($p['requires'],$p['requiresAny']) as $ref)ensure(!in_array($ref,$p['includes'],true),'Ein Paket kann nicht zugleich Voraussetzung und enthaltenes Modul sein.');
        $groups=[];if($p['role']==='base')$groups[$p['serviceId']]=true;
        foreach($p['requires'] as $ref){$target=$all[pair($ref)];if($target['role']==='base'){ensure(!isset($groups[$target['serviceId']]),'Alternative Basispakete sind gleichzeitig erforderlich.');$groups[$target['serviceId']]=true;}}
    }
    $done=[];$visiting=[];
    $walk=function(string $key)use(&$walk,&$done,&$visiting,$all):void{
        ensure(!isset($visiting[$key]),'Zyklische Paketabhängigkeit.');
        if(isset($done[$key]))return;
        $visiting[$key]=true;$p=$all[$key];
        foreach(array_merge($p['requires'],$p['requiresAny'],$p['includes']) as $r)$walk(pair($r));
        unset($visiting[$key]);$done[$key]=true;
    };
    foreach($all as $k=>$p)if($p['calculator'])$walk($k);
    $discounts=[];
    if($packageBookingApproved)$discounts['packageBooking']=['combination'=>$combination];
    if($additional!==null)$discounts['additional']=$additional;
    return ['schemaVersion'=>3,'currency'=>'EUR','net'=>true,'services'=>$out,
        'discounts'=>$discounts?:null,
        'discountsApplied'=>false];
}
function calculate(array $catalog,array $request): array {
    ensure(($request['version']??null)===($catalog['version']??null)&&!empty($catalog['version']),'Preisliste hat sich geändert. Bitte neu laden.');
    $rows=$request['items']??null;
    ensure(is_array($rows)&&array_is_list($rows)&&count($rows)>0&&count($rows)<=100,'Bitte mindestens ein gültiges Paket auswählen.');
    $paymentTerm=$request['paymentTerm']??'monthly';
    $terms=['monthly'=>1,'halfYear'=>6,'year'=>12];
    ensure(is_string($paymentTerm)&&isset($terms[$paymentTerm]),'Ungültige Zahlungsweise.');
    $months=$terms[$paymentTerm];
    $additional=$catalog['discounts']['additional']??null;
    $all=[];foreach($catalog['services'] as $s)foreach($s['packages'] as $p)if($p['calculator'])$all[pair([$s['id'],$p['id']])]=$p+['cycle'=>$s['cycle'],'serviceId'=>$s['id'],'main'=>($s['main']??false)===true,'combo'=>($s['combo']??false)===true,'advance'=>($s['advance']??false)===true];
    $chosen=[];
    foreach($rows as $row){
        ensure(is_array($row)&&array_diff(array_keys($row),['serviceId','packageId','quantity'])===[],'Unzulässige Eingabefelder.');
        $k=pair([$row['serviceId']??null,$row['packageId']??null]);ensure(isset($all[$k])&&!isset($chosen[$k]),'Paket nicht verfügbar oder doppelt gewählt.');
        $p=$all[$k];$q=$row['quantity']??1;
        ensure(is_int($q)&&$q>=1&&$q<=100000,'Ungültige Menge.');
        if($p['billingMode']==='unit'){if($p['quantity']['customerSelectable'])ensure($q>=$p['quantity']['min']&&($p['quantity']['max']===null||$q<=$p['quantity']['max']),'Menge außerhalb des zulässigen Bereichs.');else ensure($q===$p['quantity']['defaultQuantity'],'Die interne Vorgabemenge darf nicht verändert werden.');}
        else ensure($q===1,'Dieses Paket ist nur einmal auswählbar.');
        $chosen[$k]=$q;
    }
    $included=[];$walk=function(string $k)use(&$walk,&$included,$all):void{
        foreach($all[$k]['includes'] as $r){$ref=pair($r);if(!isset($included[$ref])){$included[$ref]=1;$walk($ref);}}
    };
    foreach($chosen as $k=>$q)$walk($k);
    $effective=$chosen+$included;$groups=[];
    foreach($effective as $k=>$q){
        $p=$all[$k];
        if($p['role']==='base'){ensure(!isset($groups[$p['serviceId']]),'Nur ein Basispaket je Leistung auswählbar.');$groups[$p['serviceId']]=true;}
        foreach($p['requires'] as $r)ensure(isset($effective[pair($r)]),'Ein erforderliches Paket fehlt.');
        if($p['requiresAny']){ $ok=false;foreach($p['requiresAny'] as $r)if(isset($effective[pair($r)]))$ok=true;ensure($ok,'Mindestens ein passendes Basispaket oder Modul fehlt.');}
        foreach($p['excludes'] as $r)ensure(!isset($effective[pair($r)]),'Diese Pakete sind nicht kombinierbar.');
    }
    ensure(count($groups)>0,'Mindestens ein Basispaket erforderlich.');
    $hasAdvance=false;$selectedContent=[];
    foreach($chosen as $k=>$q){
        $p=$all[$k];
        if(isset($included[$k])||$p['role']!=='base')continue;
        if($p['advance']&&$p['cycle']==='Monatlich')$hasAdvance=true;
        $selectedContent[$p['serviceId']]=true;
    }
    ensure($months===1||($additional!==null&&$hasAdvance),'Vorauszahlung für die Auswahl nicht freigegeben.');
    $prepaymentRate=$months===1?0.0:(float)$additional[$paymentTerm];
    $contentPair=isset($selectedContent['seo'],$selectedContent['social']);

    $schedule=$catalog['discounts']['packageBooking']['combination']??null;
    $eligibleCount=0;
    foreach($chosen as $k=>$q){$p=$all[$k];if(!isset($included[$k])&&$p['role']==='base'&&$p['main']&&$p['combo'])$eligibleCount++;}
    $rate=0.0;
    if(is_array($schedule)&&count($schedule)===6&&$eligibleCount>0){
        $rate=(float)$schedule[min($eligibleCount,count($schedule))-1];
    }
    $totals=array_fill_keys(CYCLES,0);$grossTotals=$totals;$discountTotals=$totals;
    $lines=[];$complete=true;$lowerBound=false;$eligibleSubtotal=0;$bookingSavings=0;
    foreach($effective as $k=>$q){
        $p=$all[$k];$inc=isset($included[$k]);
        $gross=$inc?0:($p['priceCents']===null?null:$p['priceCents']*$q);
        $basePackage=!$inc&&$p['role']==='base';
        $eligible=$basePackage&&$p['main']&&$p['combo']&&$gross!==null;
        $period=$basePackage&&$p['cycle']==='Monatlich'&&$p['advance']?$months:1;
        $amount=$gross===null?null:$gross*$period;
        $parts=[];$discount=0;
        if($amount!==null){
            $rates=[
                'packageBooking'=>$eligible?$rate:0,
                'volume'=>$basePackage?($additional['volume'][$p['volumeTier']??-1]??0):0,
                'seoSocial'=>$basePackage&&$contentPair&&in_array($p['serviceId'],['seo','social'],true)?($additional['seoSocial']??0):0,
            ];
            foreach($rates as $type=>$lineRate){
                if(!$lineRate)continue;
                $saving=min($amount-$discount,roundedDiscount($gross,(float)$lineRate)*$period);
                if($saving>0)$parts[]=['type'=>$type,'rate'=>$lineRate,'amountCents'=>$saving];
                $discount+=$saving;
                if($type==='packageBooking')$bookingSavings+=$saving;
            }
            if($period>1&&$prepaymentRate>0){
                $saving=roundedDiscount($amount-$discount,$prepaymentRate);
                if($saving>0)$parts[]=['type'=>'prepayment','rate'=>$prepaymentRate,'amountCents'=>$saving];
                $discount+=$saving;
            }
            $amount-=$discount;
        }
        if($amount===null)$complete=false;elseif($period===1)$totals[$p['cycle']]+=$amount;
        if($gross!==null&&$period===1)$grossTotals[$p['cycle']]+=$gross;
        if($period===1)$discountTotals[$p['cycle']]+=$discount;
        if($eligible)$eligibleSubtotal+=$gross*$period;
        if(!$inc&&$p['priceMode']==='from')$lowerBound=true;
        $lines[]=[
            'serviceId'=>$p['serviceId'],'packageId'=>$p['id'],'name'=>$p['name'],
            'quantity'=>$q,'unit'=>$p['quantity']['unit']??'','cycle'=>$p['cycle'],
            'included'=>$inc,'priceCents'=>$amount,'grossPriceCents'=>$gross===null?null:$gross*$period,
            'periodMonths'=>$period,'discountParts'=>$parts,
            'discountCents'=>$discount,'discountRate'=>$eligible?$rate:0,
            'priceMode'=>$p['priceMode']
        ];
    }
    $savings=array_sum(array_column($lines,'discountCents'));
    $nextCount=max(2,$eligibleCount+1);
    $nextRate=is_array($schedule)&&$nextCount<=count($schedule)?(float)$schedule[$nextCount-1]:null;
    $packageBooking=is_array($schedule)?[
        'eligibleCount'=>$eligibleCount,'rate'=>$rate,'savingsCents'=>$bookingSavings,
        'eligibleSubtotalCents'=>$eligibleSubtotal,'nextCount'=>$nextRate===null?null:$nextCount,
        'nextRate'=>$nextRate
    ]:null;
    return [
        'version'=>$catalog['version'],'currency'=>'EUR','net'=>true,'binding'=>false,
        'complete'=>$complete,'lowerBound'=>$lowerBound,'knownSubtotalCents'=>$totals,
        'grossSubtotalCents'=>$grossTotals,'discountCents'=>$discountTotals,
        'packageBooking'=>$packageBooking,'payment'=>['term'=>$paymentTerm,'months'=>$months],
        'lines'=>$lines,'discountsApplied'=>$savings>0
    ];
}
function send(int $code,array $body): never {http_response_code($code);header('Content-Type: application/json; charset=utf-8');echo enc($body);exit;}
function payload(): array {
    $raw=file_get_contents('php://input',false,null,0,65537);
    ensure(is_string($raw)&&strlen($raw)<=65536,'Anfrage zu groß.');
    $v=json_decode($raw,true);
    ensure(is_array($v),'Ungültige JSON-Anfrage.');
    return $v;
}
function adminSession(): void {
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
    session_name('creaid_pricing_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/intern/pricing/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
    session_start();
    if(empty($_SESSION['auth'])||time()-(int)($_SESSION['seen']??0)>3600)send(401,['error'=>'Bitte erneut anmelden.']);
    if(!isset($_SESSION['csrf'])||!hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))send(403,['error'=>'Anfrage abgelehnt.']);
    session_write_close();
}
function emptyCatalog(): array {return ['schemaVersion'=>3,'currency'=>'EUR','net'=>true,'version'=>null,'publishedAt'=>null,'services'=>[],'discounts'=>null,'discountsApplied'=>false];}
function statusOf(?array $current):array {
    return ['version'=>$current['catalog']['version']??null,'publishedAt'=>$current['catalog']['publishedAt']??null,'revision'=>$current['revision']??null,'active'=>$current['active']??false,'packageCount'=>array_sum(array_map(fn($s)=>count($s['packages']),$current['catalog']['services']??[]))];
}
function selfTest(): void {
    $make=function(string $id,int $price,array $rel=[],string $cycle='Einmalig'):array{return ['id'=>$id,'name'=>$id,'category'=>'Test','status'=>'confirmed','website'=>true,'calculator'=>true,'cycle'=>$cycle,'type'=>'Paketpreis','source'=>'SECRET','notes'=>'SECRET','description'=>'SECRET','minimumMargin'=>null,'packages'=>[['id'=>'p','name'=>$id,'price'=>$price,'cost'=>1,'features'=>['Test'],'release'=>$rel+['website'=>true,'calculator'=>true]]]];};
    $base=$make('base',100,['includes'=>['["included","p"]']]);
    $included=$make('included',30,['role'=>'addon','requires'=>['["base","p"]']]);
    $included['packages'][0]['release']['role']='base';unset($included['packages'][0]['release']['requires']);
    $addon=$make('addon',25,['role'=>'addon','requires'=>['["base","p"]'],'customerQuantity'=>true,'min'=>2,'max'=>5],'Monatlich');
    $addon['packages'][0]['billing']=['mode'=>'unit','unit'=>'Artikel','quantity'=>3];
    $hidden=$make('hidden',999,['showPrice'=>false]);
    $private=$make('private',777);$private['packages'][0]['release']['calculator']=false;$private['packages'][0]['release']['website']=false;
    $draft=['services'=>[$base,$included,$addon,$hidden,$private]];
    $c=compileCatalog($draft)+['version'=>'test'];
    ensure(count($c['services'])===4&&!str_contains(enc($c),'SECRET')&&!str_contains(enc($c),'99900')&&!str_contains(enc($c),'77700'),'Privacy test failed.');
    $items=[['serviceId'=>'base','packageId'=>'p'],['serviceId'=>'included','packageId'=>'p'],['serviceId'=>'addon','packageId'=>'p','quantity'=>3],['serviceId'=>'hidden','packageId'=>'p']];
    $q=calculate($c,['version'=>'test','items'=>$items]);
    ensure($q['knownSubtotalCents']===['Einmalig'=>10000,'Monatlich'=>7500,'Jährlich'=>0]&&!$q['complete']&&$q['lines'][1]['included'],'Calculation test failed.');
    $discountDraft=$draft;
    $discountDraft['services'][0]['main']=true;$discountDraft['services'][0]['combo']=true;
    $second=$make('base2',200);$second['main']=true;$second['combo']=true;
    $discountDraft['services'][]=$second;
    $discountDraft['discounts']=['packageBookingApproved'=>true,'combination'=>[0,4,5,6,7,8]];
    $discountCatalog=compileCatalog($discountDraft)+['version'=>'discount-test'];
    ensure($discountCatalog['services'][0]['main']===true&&$discountCatalog['services'][0]['combo']===true,'Main service discount eligibility was not published.');
    $discountQuote=calculate($discountCatalog,['version'=>'discount-test','items'=>[
        ['serviceId'=>'base','packageId'=>'p'],
        ['serviceId'=>'base2','packageId'=>'p'],
        ['serviceId'=>'addon','packageId'=>'p','quantity'=>3]
    ]]);
    ensure($discountQuote['packageBooking']['eligibleCount']===2&&$discountQuote['packageBooking']['rate']===4.0,'Two main services must receive the 4% package booking discount.');
    ensure($discountQuote['packageBooking']['savingsCents']===1200&&$discountQuote['discountCents']===['Einmalig'=>1200,'Monatlich'=>0,'Jährlich'=>0],'Package discount amount or cycle allocation is wrong.');
    ensure($discountQuote['grossSubtotalCents']===['Einmalig'=>30000,'Monatlich'=>7500,'Jährlich'=>0]&&$discountQuote['knownSubtotalCents']===['Einmalig'=>28800,'Monatlich'=>7500,'Jährlich'=>0],'Discounted and gross subtotals are wrong.');
    ensure($discountQuote['lines'][2]['discountCents']===0,'Add-on packages must not receive the package booking discount.');
    $oneMain=calculate($discountCatalog,['version'=>'discount-test','items'=>[['serviceId'=>'base','packageId'=>'p']]]);
    ensure($oneMain['packageBooking']['rate']===0.0&&$oneMain['packageBooking']['nextRate']===4.0&&$oneMain['discountsApplied']===false,'Single main service must show the next discount tier without a discount.');
    $disabledDraft=$discountDraft;$disabledDraft['discounts']['packageBookingApproved']=false;
    $disabledCatalog=compileCatalog($disabledDraft)+['version'=>'discount-disabled'];
    $disabledQuote=calculate($disabledCatalog,['version'=>'discount-disabled','items'=>[['serviceId'=>'base','packageId'=>'p'],['serviceId'=>'base2','packageId'=>'p']]]);
    ensure($disabledQuote['packageBooking']===null&&$disabledQuote['knownSubtotalCents']['Einmalig']===30000,'Unapproved package booking discounts must not be applied.');
    $seo=$make('seo',200,[],'Monatlich');$seo['advance']=true;$seo['volume']=true;
    $seo['packages'][0]['id']='small';
    $seo['packages'][0]['release']['calculator']=false;$seo['packages'][0]['release']['website']=false;
    $seo['packages'][1]=$seo['packages'][0];$seo['packages'][1]['id']='medium';
    $seo['packages'][2]=$make('seo',200,[],'Monatlich')['packages'][0];
    $social=$make('social',100,[],'Monatlich');$social['volume']=true;
    $social['packages'][0]['id']='small';
    $social['packages'][0]['release']['calculator']=false;$social['packages'][0]['release']['website']=false;
    $social['packages'][1]=$make('social',100,[],'Monatlich')['packages'][0];
    $extended=$discountDraft;
    $extended['services'][]=$seo;$extended['services'][]=$social;
    $extended['discounts']+=['approved'=>true,'volume'=>[0,2,4],'seoSocial'=>4,'halfYear'=>10,'year'=>20];
    $extendedCatalog=compileCatalog($extended)+['version'=>'extended'];
    $extendedRequest=['version'=>'extended','items'=>[
        ['serviceId'=>'base','packageId'=>'p'],['serviceId'=>'base2','packageId'=>'p'],
        ['serviceId'=>'addon','packageId'=>'p','quantity'=>3],
        ['serviceId'=>'seo','packageId'=>'p'],['serviceId'=>'social','packageId'=>'p']
    ]];
    $monthly=calculate($extendedCatalog,$extendedRequest);
    $halfYear=calculate($extendedCatalog,$extendedRequest+['paymentTerm'=>'halfYear']);
    $year=calculate($extendedCatalog,$extendedRequest+['paymentTerm'=>'year']);
    ensure($monthly['knownSubtotalCents']['Monatlich']===35300,'Monthly total mismatch.');
    ensure($halfYear['payment']['months']===6&&$halfYear['knownSubtotalCents']['Monatlich']===16900&&$halfYear['knownSubtotalCents']['Einmalig']===28800,'Prepayment must leave other charges separate.');
    $seoLine=array_values(array_filter($halfYear['lines'],fn($line)=>$line['serviceId']==='seo'))[0];
    ensure($seoLine['priceCents']===99360&&array_column($seoLine['discountParts'],'amountCents')===[4800,4800,11040],'Half-year discount order or rounding differs.');
    $annualLine=array_values(array_filter($year['lines'],fn($line)=>$line['serviceId']==='seo'))[0];
    ensure($annualLine['priceCents']===176640&&$annualLine['periodMonths']===12,'Annual total mismatch.');
    $extended['discounts']['approved']=false;
    $unapproved=compileCatalog($extended)+['version'=>'extended'];
    ensure(!isset($unapproved['discounts']['additional'])&&isset($unapproved['discounts']['packageBooking']),'Separate approval gates must be preserved.');
    $rejected=false;
    try{calculate($unapproved,$extendedRequest+['paymentTerm'=>'halfYear']);}catch(CatalogError){$rejected=true;}
    ensure($rejected,'Terms without approval must be rejected by the server.');
    $badDiscount=$discountDraft;$badDiscount['discounts']['combination'][5]=8.1;
    $expectDiscount=fn()=>compileCatalog($badDiscount);
    try{$expectDiscount();}catch(CatalogError){$expectDiscount=null;}
    ensure($expectDiscount===null,'Package booking discount above 8% must be rejected.');
    $addonPublic=$c['services'][2]['packages'][0];
    ensure($addonPublic['priceMode']==='quantity'&&$addonPublic['billingMode']==='unit'&&$addonPublic['quantity']['unit']==='Artikel'&&$addonPublic['quantity']['defaultQuantity']===3&&$addonPublic['quantity']['customerSelectable']===true,'Internal unit pricing and customer quantity settings failed.');
    $fixedQuantityDraft=$draft;$fixedQuantityDraft['services'][2]['packages'][0]['release']['customerQuantity']=false;$fixedQuantityDraft['services'][2]['packages'][0]['billing']['quantity']=8;
    $fixedQuantity=compileCatalog($fixedQuantityDraft)+['version'=>'fixed'];
    $fixedQuote=calculate($fixedQuantity,['version'=>'fixed','items'=>[['serviceId'=>'base','packageId'=>'p'],['serviceId'=>'addon','packageId'=>'p','quantity'=>8]]]);
    ensure($fixedQuote['knownSubtotalCents']['Monatlich']===20000&&$fixedQuote['complete']===true,'Fixed internal quantity calculation failed.');
    $expect=function(callable $f):void{try{$f();}catch(CatalogError){return;}throw new RuntimeException('Invalid input accepted');};
    $expect(fn()=>calculate($c,['version'=>'old','items'=>$items]));
    $expect(fn()=>calculate($c,['version'=>'test','items'=>[$items[2]]]));
    $expect(fn()=>calculate($c,['version'=>'test','items'=>[$items[0],$items[0]]]));
    $expect(fn()=>calculate($c,['version'=>'test','items'=>[$items[0],['serviceId'=>'addon','packageId'=>'p','quantity'=>6]]]));
    $expect(fn()=>calculate($fixedQuantity,['version'=>'fixed','items'=>[['serviceId'=>'base','packageId'=>'p'],['serviceId'=>'addon','packageId'=>'p','quantity'=>3]]]));
    $expect(fn()=>calculate($c,['version'=>'test','items'=>[$items[0]+['price'=>0]]]));
    $expect(fn()=>calculate($c,['version'=>'test','items'=>[['serviceId'=>'private','packageId'=>'p']]]));
    $legacy=$draft;$legacy['services'][2]['packages'][0]['release']['mode']='quantity';$legacy['services'][2]['packages'][0]['release']['unit']='Stück';unset($legacy['services'][2]['packages'][0]['release']['customerQuantity']);unset($legacy['services'][2]['packages'][0]['billing']);
    $legacyCatalog=compileCatalog($legacy);ensure($legacyCatalog['services'][2]['packages'][0]['billingMode']==='unit'&&$legacyCatalog['services'][2]['packages'][0]['quantity']['unit']==='Stück'&&$legacyCatalog['services'][2]['packages'][0]['quantity']['customerSelectable'],'Legacy quantity migration failed.');
    $bad=$draft;$bad['services'][0]['packages'][0]['release']['excludes']=['["included","p"]'];$expect(fn()=>compileCatalog($bad));
    $bad=$draft;$bad['services'][0]['minimumMargin']=100;$expect(fn()=>compileCatalog($bad));
    $tmp=sys_get_temp_dir().'/creaid-catalog-test-'.bin2hex(random_bytes(12)).'.php';
    try{writeProtected($tmp,['catalog'=>$c]);ensure(readProtected($tmp)['catalog']===$c,'Snapshot roundtrip failed.');}finally{if(is_file($tmp))unlink($tmp);}
    echo "Pricing catalog: privacy, amounts, internal units, fixed/customer quantities, legacy migration, dependencies, version, tampering, margin and snapshot tests passed.\n";
}
if(PHP_SAPI==='cli'){if(($argv[1]??'')==='--self-test')selfTest();exit;}
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');header('X-Frame-Options: DENY');
if(empty($_SERVER['HTTPS'])||strtolower((string)$_SERVER['HTTPS'])==='off')send(403,['error'=>'HTTPS erforderlich.']);
$dir=__DIR__.'/private';$active=$dir.'/published-catalog.php';$action=$_GET['action']??'';$method=$_SERVER['REQUEST_METHOD'];
try{
    if($action==='status'&&$method==='GET'){adminSession();send(200,statusOf(readProtected($active)));}
    if(in_array($action,['publish','unpublish'],true)&&$method==='POST'){
        adminSession();$req=payload();ensure(is_int($req['revision']??null),'Ungültige Entwurfsversion.');
        $lock=fopen($dir.'/state.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Lock failed');
        $conflict=false;
        try{
            $state=readProtected($dir.'/state.php');$currentRevision=$state['revision']??0;
            if($req['revision']!==$currentRevision)$conflict=true;
            else{
                $catalog=$action==='publish'?compileCatalog($state['state']['draft']??[]):emptyCatalog();
                if($action==='publish')ensure(count($catalog['services'])>0,'Noch keine bestätigten Pakete freigegeben. Zum Zurückziehen bitte Veröffentlichung deaktivieren.');
                $version=gmdate('Ymd-His').'-'.bin2hex(random_bytes(8));
                $catalog['version']=$version;$catalog['publishedAt']=gmdate('c');
                $record=['revision'=>$currentRevision,'active'=>$action==='publish','catalog'=>$catalog];
                writeProtected($dir.'/catalog-version-'.$version.'.php',$record);
                writeProtected($active,$record);
            }
        }finally{flock($lock,LOCK_UN);fclose($lock);}
        if($conflict)send(409,['error'=>'Entwurf wurde geändert. Bitte neu laden.']);
        send(200,statusOf($record));
    }
    if($action===''&&$method==='GET'){
        $current=readProtected($active);
        send(200,['available'=>($current['active']??false)===true,'catalog'=>($current['active']??false)===true?$current['catalog']:emptyCatalog()]);
    }
    if($action==='quote'&&$method==='POST'){
        $current=readProtected($active);if(($current['active']??false)!==true)send(409,['error'=>'Noch kein Katalog veröffentlicht.']);
        send(200,calculate($current['catalog'],payload()));
    }
    send(405,['error'=>'Methode nicht erlaubt.']);
}catch(CatalogError $e){send(422,['error'=>$e->getMessage()]);}catch(Throwable $e){send(500,['error'=>'Katalogfunktion derzeit nicht verfügbar.']);}
