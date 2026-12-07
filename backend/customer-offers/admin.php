<?php
declare(strict_types=1);

function customerOfferJson(mixed $value): string {
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
function customerOfferSend(int $status, array $data): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo customerOfferJson($data);
    exit;
}
function customerOfferEuro(int $cents): string {
    $digits = $cents % 100 === 0 ? 0 : 2;
    return number_format($cents / 100, $digits, ',', '.') . ' €';
}
function customerOfferDefaultPrices(): array {
    return [
        'seo'=>['Kompakt'=>15600,'Plus'=>28000,'Premium'=>36000],
        'social'=>['Kompakt'=>19900,'Plus'=>34900,'Premium'=>54900]
    ];
}
function customerOfferPercent(int $savingCents, int $baselineCents): int {
    return $baselineCents > 0 ? (int)round($savingCents * 100 / $baselineCents) : 0;
}
function customerOfferPackages(array $seoPrices, array $socialPrices): array {
    $seoCounts = ['Kompakt'=>4,'Plus'=>8,'Premium'=>12];
    $socialCounts = ['Kompakt'=>8,'Plus'=>16,'Premium'=>24];
    $seoFeatures = ['Themen- und Keyword-Recherche', 'Bildauswahl', 'SEO-/GEO-Aufbereitung', 'Veröffentlichung auf Ihrer Website'];
    $seo = [];
    foreach ($seoCounts as $name => $count) {
        $price = $seoPrices[$name];
        $baseline = (int)round($seoPrices['Kompakt'] * $count / $seoCounts['Kompakt']);
        $saving = max(0, $baseline - $price);
        $percent = customerOfferPercent($saving, $baseline);
        $averageEuroCents = (int)round($price / $count);
        $seo[$name] = [
            'priceCents'=>$price,
            'quantityLabel'=>$count . ' Blogartikel pro Monat',
            'unitLabel'=>'Ø ' . customerOfferEuro($averageEuroCents) . ' je Blogartikel',
            'badge'=>$percent > 0 ? $percent . ' % günstiger' : '',
            'savingText'=>$saving > 0 ? customerOfferEuro($saving) . ' Ersparnis pro Monat' : '',
            'recommended'=>$name === 'Plus',
            'features'=>$seoFeatures,
            'extras'=>[]
        ];
    }
    $social = [];
    foreach ($socialCounts as $name => $count) {
        $price = $socialPrices[$name];
        $baseline = (int)round($socialPrices['Kompakt'] * $count / $socialCounts['Kompakt']);
        $saving = max(0, $baseline - $price);
        $percent = customerOfferPercent($saving, $baseline);
        $averageEuroCents = (int)round($price / $count);
        $features = ['Instagram & Facebook', 'Redaktionsplanung', 'Grafiken und Texte'];
        if ($name !== 'Kompakt') $features[] = 'Reporting';
        $social[$name] = [
            'priceCents'=>$price,
            'quantityLabel'=>($count / 2) . ' Posts + ' . ($count / 2) . ' Stories pro Monat',
            'unitLabel'=>'Ø ' . customerOfferEuro($averageEuroCents) . ' je Post/Story',
            'badge'=>$percent > 0 ? $percent . ' % günstiger' : '',
            'savingText'=>$saving > 0 ? customerOfferEuro($saving) . ' Ersparnis pro Monat' : '',
            'recommended'=>$name === 'Plus',
            'features'=>$features,
            'extras'=>$name === 'Premium' ? ['2 Reels aus bereitgestelltem Material'] : []
        ];
    }
    return ['seo'=>$seo,'social'=>$social];
}
function customerOfferRead(string $file): ?array {
    if (!is_file($file) || is_link($file)) return null;
    $raw = file_get_contents($file);
    if (!is_string($raw) || strlen($raw) > 100000) return null;
    $value = json_decode($raw, true);
    return is_array($value) ? $value : null;
}
function customerOfferWrite(string $file, array $record): void {
    $dir = dirname($file);
    if (!is_dir($dir) || is_link($dir)) throw new RuntimeException('Protected offer directory unavailable.');
    $temp = $dir . '/.tmp-' . bin2hex(random_bytes(16));
    try {
        $raw = customerOfferJson($record);
        if (file_put_contents($temp, $raw, LOCK_EX) !== strlen($raw) || !chmod($temp, 0600) || !rename($temp, $file)) throw new RuntimeException('Could not write offer record.');
    } finally {
        if (is_file($temp)) @unlink($temp);
    }
}
function customerOfferPurgeExpired(string $directory): int {
    $removed = 0;
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    foreach (glob($directory . '/*.json') ?: [] as $file) {
        if (!preg_match('/\\A[a-f0-9]{64}\\.json\\z/', basename($file)) || is_link($file)) continue;
        $record = customerOfferRead($file);
        if (!$record || !is_string($record['expiresAt'] ?? null)) continue;
        try { $expiry = new DateTimeImmutable($record['expiresAt']); } catch (Throwable) { continue; }
        if ($expiry <= $now && @unlink($file)) $removed++;
    }
    return $removed;
}
function customerOfferSelfTest(): void {
    $defaults = customerOfferDefaultPrices();
    $p = customerOfferPackages($defaults['seo'], $defaults['social']);
    if ($p['seo']['Kompakt']['priceCents'] !== 15600 || $p['seo']['Plus']['priceCents'] !== 28000 || $p['seo']['Premium']['priceCents'] !== 36000) throw new RuntimeException('SEO price snapshot changed.');
    if ($p['social']['Kompakt']['priceCents'] !== 19900 || $p['social']['Plus']['priceCents'] !== 34900 || $p['social']['Premium']['priceCents'] !== 54900) throw new RuntimeException('Social price snapshot changed.');
    if ($p['seo']['Kompakt']['unitLabel'] !== 'Ø 39 € je Blogartikel' || $p['seo']['Plus']['unitLabel'] !== 'Ø 35 € je Blogartikel' || $p['seo']['Premium']['unitLabel'] !== 'Ø 30 € je Blogartikel') throw new RuntimeException('SEO average unit price failed.');
    if ($p['social']['Kompakt']['unitLabel'] !== 'Ø 24,88 € je Post/Story' || $p['social']['Plus']['unitLabel'] !== 'Ø 21,81 € je Post/Story' || $p['social']['Premium']['unitLabel'] !== 'Ø 22,88 € je Post/Story') throw new RuntimeException('Social average unit price failed.');
    if ($p['seo']['Plus']['savingText'] !== '32 € Ersparnis pro Monat' || $p['seo']['Premium']['savingText'] !== '108 € Ersparnis pro Monat') throw new RuntimeException('SEO savings calculation failed.');
    if ($p['social']['Plus']['savingText'] !== '49 € Ersparnis pro Monat' || $p['social']['Premium']['savingText'] !== '48 € Ersparnis pro Monat') throw new RuntimeException('Social savings calculation failed.');
    if (($p['social']['Premium']['extras'] ?? []) !== ['2 Reels aus bereitgestelltem Material']) throw new RuntimeException('Reels must remain a separate extra.');
    if ($p['seo']['Plus']['recommended'] !== true || $p['social']['Plus']['recommended'] !== true) throw new RuntimeException('Recommended package flags failed.');
    $subtotal = $p['seo']['Plus']['priceCents'] + $p['social']['Plus']['priceCents'];
    $combo = (int)round($subtotal * 5 / 100);
    if ($combo !== 3145 || $subtotal - $combo !== 59755) throw new RuntimeException('Combined discount calculation changed.');
    $custom = customerOfferPackages(['Kompakt'=>16100,'Plus'=>29300,'Premium'=>37700], ['Kompakt'=>24000,'Plus'=>48700,'Premium'=>72800]);
    if ($custom['seo']['Kompakt']['unitLabel'] !== 'Ø 40,25 € je Blogartikel' || $custom['seo']['Plus']['unitLabel'] !== 'Ø 36,63 € je Blogartikel' || $custom['seo']['Premium']['unitLabel'] !== 'Ø 31,42 € je Blogartikel') throw new RuntimeException('Custom SEO unit averages must be calculated separately to cents.');
    if ($custom['social']['Kompakt']['unitLabel'] !== 'Ø 30 € je Post/Story' || $custom['social']['Plus']['unitLabel'] !== 'Ø 30,44 € je Post/Story' || $custom['social']['Premium']['unitLabel'] !== 'Ø 30,33 € je Post/Story') throw new RuntimeException('Custom social unit averages must be calculated separately to cents.');
    echo "Customer offer admin self-test passed.\n";
}
if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--self-test') {
    customerOfferSelfTest();
    exit;
}

header('Cache-Control: no-store, private, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
if (empty($_SERVER['HTTPS']) || strtolower((string)$_SERVER['HTTPS']) === 'off') {
    http_response_code(403);
    exit('HTTPS erforderlich.');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('creaid_pricing_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/intern/pricing/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
$authenticated = !empty($_SESSION['auth']) && time() - (int)($_SESSION['seen'] ?? 0) <= 3600;
if (!$authenticated) {
    session_write_close();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !isset($_GET['action'])) {
        header('Location: /intern/pricing/', true, 302);
        exit;
    }
    customerOfferSend(401, ['error'=>'Bitte zuerst im Pricing Manager anmelden.']);
}
$csrf = (string)($_SESSION['csrf'] ?? '');
$_SESSION['seen'] = time();
session_write_close();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';
if ($action !== '') {
    if ($csrf === '' || !hash_equals($csrf, (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) customerOfferSend(403, ['error'=>'Anfrage abgelehnt.']);
    $directory = __DIR__ . '/private/customer-offers';
    try {
        customerOfferPurgeExpired($directory);
        if ($action === 'list' && $method === 'GET') {
            $offers = [];
            foreach (glob($directory . '/*.json') ?: [] as $file) {
                if (!preg_match('/\A[a-f0-9]{64}\.json\z/', basename($file)) || is_link($file)) continue;
                $record = customerOfferRead($file);
                if (!$record) continue;
                $offers[] = [
                    'id'=>substr(basename($file),0,64),
                    'displayName'=>(string)($record['customer']['displayName'] ?? 'Kunde'),
                    'createdAt'=>(string)($record['createdAt'] ?? ''),
                    'expiresAt'=>(string)($record['expiresAt'] ?? ''),
                    'expired'=>isset($record['expiresAt']) && strtotime((string)$record['expiresAt']) <= time()
                ];
            }
            usort($offers, fn($a,$b)=>strcmp($b['createdAt'],$a['createdAt']));
            customerOfferSend(200, ['offers'=>$offers]);
        }
        if ($action === 'create' && $method === 'POST') {
            $raw = file_get_contents('php://input', false, null, 0, 10001);
            if (!is_string($raw) || strlen($raw) > 10000) customerOfferSend(413, ['error'=>'Anfrage zu groß.']);
            $input = json_decode($raw, true);
            if (!is_array($input)) customerOfferSend(422, ['error'=>'Ungültige Anfrage.']);
            $displayName = trim((string)($input['displayName'] ?? ''));
            $validDays = $input['validDays'] ?? 30;
            $seoPrices = $input['seoPrices'] ?? null;
            $socialPrices = $input['socialPrices'] ?? null;
            if ($displayName === '' || strlen($displayName) > 120) customerOfferSend(422, ['error'=>'Bitte einen gültigen Kundennamen eingeben.']);
            if (!is_int($validDays) || $validDays < 7 || $validDays > 60) customerOfferSend(422, ['error'=>'Die Gültigkeit muss zwischen 7 und 60 Tagen liegen.']);
            foreach (['Kompakt','Plus','Premium'] as $packageName) {
                if (!is_array($seoPrices) || !is_int($seoPrices[$packageName] ?? null) || $seoPrices[$packageName] < 100 || $seoPrices[$packageName] > 100000000) customerOfferSend(422, ['error'=>'Bitte alle drei SEO-Paketpreise korrekt eingeben.']);
                if (!is_array($socialPrices) || !is_int($socialPrices[$packageName] ?? null) || $socialPrices[$packageName] < 100 || $socialPrices[$packageName] > 100000000) customerOfferSend(422, ['error'=>'Bitte alle drei Social-Media-Paketpreise korrekt eingeben.']);
            }
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $expires = $now->modify('+' . $validDays . ' days');
            $record = [
                'schemaVersion'=>1,
                'customer'=>['displayName'=>$displayName],
                'createdAt'=>$now->format(DateTimeInterface::ATOM),
                'expiresAt'=>$expires->format(DateTimeInterface::ATOM),
                'comboDiscountPercent'=>5,
                'currency'=>'EUR',
                'net'=>true,
                'packages'=>customerOfferPackages($seoPrices, $socialPrices)
            ];
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $file = $directory . '/' . $hash . '.json';
            customerOfferWrite($file, $record);
            customerOfferSend(201, [
                'url'=>'https://creaid-media.de/angebote/?t=' . $token,
                'expiresAt'=>$expires->format(DateTimeInterface::ATOM),
                'displayName'=>$displayName
            ]);
        }
        if ($action === 'revoke' && $method === 'POST') {
            $raw = file_get_contents('php://input', false, null, 0, 10001);
            $input = is_string($raw) ? json_decode($raw, true) : null;
            $id = is_array($input) ? (string)($input['id'] ?? '') : '';
            if (!preg_match('/\A[a-f0-9]{64}\z/', $id)) customerOfferSend(422, ['error'=>'Ungültige Angebotskennung.']);
            $file = $directory . '/' . $id . '.json';
            if (is_file($file) && !is_link($file)) @unlink($file);
            customerOfferSend(200, ['success'=>true]);
        }
        customerOfferSend(405, ['error'=>'Methode nicht erlaubt.']);
    } catch (Throwable $e) {
        customerOfferSend(500, ['error'=>'Angebotslink konnte nicht verarbeitet werden.']);
    }
}

$priceDefaults = customerOfferDefaultPrices();
$csrfJson = customerOfferJson($csrf);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive"><title>CreAid-Media · Kundenangebotsseiten</title>
<link rel="stylesheet" href="/assets/fonts.css">
<style>
:root{--pink:#fa225b;--ink:#121315;--paper:#f4f2ee;--line:#ded9d5;--muted:#777078;--white:#fff}*{box-sizing:border-box}body{margin:0;background:var(--paper);color:#202023;font:14px/1.55 Ubuntu,Arial,sans-serif}.top{background:var(--ink);color:#fff;padding:19px max(20px,calc((100vw - 1200px)/2));display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}.brand{font-size:21px;font-weight:800;letter-spacing:-.06em}.brand span{color:var(--pink)}.top a{color:#fff;text-decoration:none;font-size:12px;border-bottom:1px solid #777;padding-bottom:4px}main{width:min(1120px,calc(100% - 36px));margin:42px auto 70px}.kicker{color:#9a1d43;font-size:10px;font-weight:800;letter-spacing:.17em;text-transform:uppercase}.intro{display:flex;justify-content:space-between;align-items:end;gap:24px;margin-bottom:26px}.intro h1{font-size:clamp(34px,5vw,58px);letter-spacing:-.075em;line-height:.98;margin:10px 0}.intro p{max-width:430px;color:#625b60;line-height:1.7;margin:0}.layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(280px,.7fr);gap:18px;align-items:start}.panel{background:#fff;border:1px solid var(--line);padding:24px;min-width:0}.panel h2{font-size:20px;letter-spacing:-.04em;margin:0 0 7px}.muted{color:var(--muted);font-size:12px;margin:0 0 18px}.field{display:grid;gap:6px;margin:14px 0;font-weight:700;font-size:12px}.field input,.field select{font:inherit;padding:12px;border:1px solid #d5ced0;background:#fff;border-radius:3px;min-width:0}.field input:focus,.field select:focus{outline:2px solid var(--pink);outline-offset:2px}.button{border:0;background:var(--pink);color:#fff;padding:14px 18px;font:700 12px Ubuntu,Arial,sans-serif;cursor:pointer;min-height:46px}.button:disabled{opacity:.5;cursor:wait}.result{display:none;margin-top:18px;padding:15px;background:#fff0f4;border-left:3px solid var(--pink);overflow-wrap:anywhere}.result.is-visible{display:block}.result a{color:#8e2040;word-break:break-all}.result button{margin-top:10px;border:1px solid #b3284f;background:transparent;color:#8e2040;padding:8px 12px;font-weight:700;cursor:pointer}.status{min-height:20px;margin-top:12px;color:#8e2040;font-size:12px}.list{display:grid;gap:10px}.entry{border:1px solid var(--line);padding:13px;display:grid;gap:6px}.entry strong{font-size:14px}.entry small{color:var(--muted);font-size:11px}.entry button{justify-self:start;background:transparent;border:1px solid #b3284f;color:#8e2040;padding:7px 10px;font-size:11px;font-weight:700;cursor:pointer}.pill{display:inline-flex;border-radius:100px;background:#fbe7ed;color:#9a1d43;padding:4px 9px;font-size:10px;font-weight:800;justify-self:start}.pill.expired{background:#eee;color:#666}.foot{margin-top:20px;color:#777078;font-size:11px;line-height:1.6}.price-group{margin-top:22px;padding-top:18px;border-top:1px solid var(--line)}.price-group h3{font-size:14px;margin:0 0 5px}.price-group>p{margin:0 0 12px}.price-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.price-grid .field{margin:0 0 10px}.price-grid small{font-size:10px;color:#8e2040;font-weight:600;min-height:15px}@media(max-width:760px){.intro{display:block}.intro p{margin-top:12px}.layout{grid-template-columns:1fr}main{margin-top:26px}.panel{padding:19px}}@media(max-width:520px){.price-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header class="top"><div class="brand">CreAid<span>.</span>Media / Kundenangebote</div><a href="/intern/pricing/quotes.php">Zur Angebotsverwaltung ↗</a></header>
<main>
<div class="intro"><div><div class="kicker">Geschützter Arbeitsbereich</div><h1>Persönliche Angebotslinks.</h1></div><p>Erstellen Sie eine individuell adressierte Angebotsseite mit interaktiver Paketauswahl. Der Link läuft automatisch ab; abgelaufene Angebotsdaten werden täglich bereinigt.</p></div>
<div class="layout">
<section class="panel"><h2>Neuen Kundenlink erstellen</h2><p class="muted">Kundenindividuelle Paketpreise werden als unveränderlicher Snapshot gespeichert. Durchschnittspreise je Blogartikel beziehungsweise Post/Story berechnet das System automatisch aus Paketpreis und Leistungsmenge.</p>
<label class="field">Kunde / Ansprechpartner<input id="displayName" maxlength="120" autocomplete="off" placeholder="Kundenname eingeben" required></label>
<div class="price-group"><h3>SEO & GEO – Blogartikel und KI-Sichtbarkeit</h3><p class="muted">Monatliche Paketpreise · netto. Der Durchschnittspreis je Blogartikel wird automatisch berechnet.</p><div class="price-grid">
<label class="field">Kompakt · 4 Artikel / Monat<input data-package-price type="number" id="seoKompakt" min="0.01" step="0.01" value="<?=number_format($priceDefaults['seo']['Kompakt'] / 100, 2, '.', '')?>" required><small id="seoKompaktAverage"></small></label>
<label class="field">Plus · 8 Artikel / Monat<input data-package-price type="number" id="seoPlus" min="0.01" step="0.01" value="<?=number_format($priceDefaults['seo']['Plus'] / 100, 2, '.', '')?>" required><small id="seoPlusAverage"></small></label>
<label class="field">Premium · 12 Artikel / Monat<input data-package-price type="number" id="seoPremium" min="0.01" step="0.01" value="<?=number_format($priceDefaults['seo']['Premium'] / 100, 2, '.', '')?>" required><small id="seoPremiumAverage"></small></label>
</div></div>
<div class="price-group"><h3>Social Media – Posts und Stories</h3><p class="muted">Monatliche Paketpreise · netto. Reels werden zusätzlich und separat ausgewiesen.</p><div class="price-grid">
<label class="field">Kompakt · 4 Posts + 4 Stories<input data-package-price type="number" id="socialKompakt" min="0.01" step="0.01" value="<?=number_format($priceDefaults['social']['Kompakt'] / 100, 2, '.', '')?>" required><small id="socialKompaktAverage"></small></label>
<label class="field">Plus · 8 Posts + 8 Stories<input data-package-price type="number" id="socialPlus" min="0.01" step="0.01" value="<?=number_format($priceDefaults['social']['Plus'] / 100, 2, '.', '')?>" required><small id="socialPlusAverage"></small></label>
<label class="field">Premium · 12 Posts + 12 Stories<input data-package-price type="number" id="socialPremium" min="0.01" step="0.01" value="<?=number_format($priceDefaults['social']['Premium'] / 100, 2, '.', '')?>" required><small id="socialPremiumAverage"></small></label>
</div></div>
<label class="field">Link gültig für<select id="validDays"><option value="30" selected>30 Tage (empfohlen)</option><option value="14">14 Tage</option><option value="45">45 Tage</option><option value="60">60 Tage</option></select></label>
<button class="button" id="create">Angebotslink erstellen ↗</button>
<div class="status" id="status" role="status" aria-live="polite"></div>
<div class="result" id="result"><strong>Ihr persönlicher Angebotslink</strong><p><a id="url" href="#" target="_blank" rel="noopener noreferrer"></a></p><small id="expiry"></small><br><button type="button" id="copy">Link kopieren</button></div>
<p class="foot">Der zufällige Zugriffstoken wird nur gehasht gespeichert. Die Angebotsdaten liegen außerhalb des öffentlich erreichbaren Bereichs. Der Link ist nicht indexierbar und kann jederzeit widerrufen werden. Die eingestellten Preiswerte ändern keine bereits erstellten Kundenangebote.</p>
</section>
<aside class="panel"><h2>Aktive Angebotslinks</h2><p class="muted">Nur interne Übersicht. Der Link selbst wird hier aus Sicherheitsgründen nicht erneut angezeigt.</p><div class="list" id="list"><p class="muted">Angebote werden geladen …</p></div></aside>
</div>
</main>
<script>
'use strict';
const CSRF=<?=$csrfJson?>;
const $=id=>document.getElementById(id);
async function request(action,body){
  const response=await fetch('customer-offers.php?action='+action,{method:body?'POST':'GET',credentials:'same-origin',cache:'no-store',headers:{'X-CSRF-Token':CSRF,...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});
  const data=await response.json();
  if(!response.ok)throw new Error(data.error||'Serverfehler');
  return data;
}
function date(value){return new Intl.DateTimeFormat('de-DE',{dateStyle:'medium',timeStyle:'short',timeZone:'Europe/Berlin'}).format(new Date(value))}
const euroUnit=new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR',minimumFractionDigits:0,maximumFractionDigits:2});
function updateAverages(){
  const rows=[['seo','Kompakt',4,'Blogartikel'],['seo','Plus',8,'Blogartikel'],['seo','Premium',12,'Blogartikel'],['social','Kompakt',8,'Post/Story'],['social','Plus',16,'Post/Story'],['social','Premium',24,'Post/Story']];
  for(const [service,level,count,unit] of rows){const id=service+level;const value=Number($(id).value);const averageCents=Math.round(value*100/count);$(id+'Average').textContent=Number.isFinite(value)&&value>0?'Ø '+euroUnit.format(averageCents/100)+' je '+unit:''}
}
function readPrices(service){const result={};for(const level of ['Kompakt','Plus','Premium']){const value=Number($(service+level).value);if(!Number.isFinite(value)||value<=0)throw new Error('Bitte alle sechs Paketpreise größer als 0 eingeben.');result[level]=Math.round(value*100)}return result}
async function load(){
  const target=$('list');target.replaceChildren();
  try{
    const data=await request('list');
    if(!data.offers.length){const p=document.createElement('p');p.className='muted';p.textContent='Noch keine Angebotslinks erstellt.';target.append(p);return}
    data.offers.forEach(item=>{
      const card=document.createElement('article');card.className='entry';
      const title=document.createElement('strong');title.textContent=item.displayName;
      const pill=document.createElement('span');pill.className='pill'+(item.expired?' expired':'');pill.textContent=item.expired?'Abgelaufen':'Link aktiv';
      const small=document.createElement('small');small.textContent='Erstellt: '+date(item.createdAt)+' · Ablauf: '+date(item.expiresAt);
      const revoke=document.createElement('button');revoke.type='button';revoke.textContent='Link widerrufen';revoke.disabled=item.expired;
      revoke.addEventListener('click',async()=>{if(!confirm('Diesen Kundenlink wirklich widerrufen?'))return;revoke.disabled=true;try{await request('revoke',{id:item.id});await load()}catch(e){revoke.disabled=false;alert(e.message)}});
      card.append(title,pill,small,revoke);target.append(card);
    });
  }catch(e){const p=document.createElement('p');p.className='muted';p.textContent=e.message;target.append(p)}
}
$('create').addEventListener('click',async()=>{
  const button=$('create');button.disabled=true;$('status').textContent='Angebotslink wird erstellt …';$('result').classList.remove('is-visible');
  try{
    const data=await request('create',{displayName:$('displayName').value.trim(),validDays:Number($('validDays').value),seoPrices:readPrices('seo'),socialPrices:readPrices('social')});
    $('url').href=data.url;$('url').textContent=data.url;$('expiry').textContent='Gültig bis: '+date(data.expiresAt);$('result').classList.add('is-visible');$('status').textContent='Angebotslink erfolgreich erstellt.';await load();
  }catch(e){$('status').textContent=e.message}
  finally{button.disabled=false}
});
$('copy').addEventListener('click',async()=>{
  try{await navigator.clipboard.writeText($('url').href);$('copy').textContent='Kopiert ✓'}
  catch{$('status').textContent='Bitte den Link manuell markieren und kopieren.'}
});
document.querySelectorAll('[data-package-price]').forEach(input=>input.addEventListener('input',updateAverages));
updateAverages();
load();
</script>
</body>
</html>
