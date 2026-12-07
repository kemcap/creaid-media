<?php
declare(strict_types=1);

function offerHeaders(): void {
    header('Cache-Control: no-store, private, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'unsafe-inline'; font-src 'self'; base-uri 'none'; form-action 'self' mailto:; frame-ancestors 'none'");
}
function offerEsc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function offerMoney(int $cents): string {
    return number_format($cents / 100, 2, ',', '.') . ' €';
}
function offerDate(string $value): string {
    $date = new DateTimeImmutable($value);
    return $date->setTimezone(new DateTimeZone('Europe/Berlin'))->format('d.m.Y');
}
function offerStatusPage(int $status, string $title, string $message): never {
    http_response_code($status);
    echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>' . offerEsc($title) . ' · CreAid-Media</title><link rel="stylesheet" href="/assets/fonts.css"><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#121315;color:#fdfcf9;font:16px/1.6 Ubuntu,Arial,sans-serif;padding:24px;box-sizing:border-box}.box{max-width:620px;border:1px solid #494147;padding:clamp(28px,6vw,58px);background:#1b1b1e}.micro{color:#fa225b;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase}h1{font-size:clamp(38px,7vw,68px);line-height:.98;letter-spacing:-.07em;margin:20px 0}p{color:#b3b1b0}.brand{font-weight:800;letter-spacing:-.05em;font-size:22px}.brand i{color:#fa225b;font-style:normal}</style></head><body><main class="box"><div class="brand">CreAid<i>.</i>Media</div><p class="micro">Persönliches Kundenangebot</p><h1>' . offerEsc($title) . '</h1><p>' . offerEsc($message) . '</p></main></body></html>';
    exit;
}
function offerCard(string $service, string $key, array $package): string {
    $name = offerEsc($key);
    $price = offerMoney((int)$package['priceCents']);
    $badge = trim((string)($package['badge'] ?? ''));
    $saving = trim((string)($package['savingText'] ?? ''));
    $unit = trim((string)($package['unitLabel'] ?? ''));
    $quantity = trim((string)($package['quantityLabel'] ?? ''));
    $quantityInline = preg_replace('/\\s+pro Monat$/u', '', $quantity);
    if (!is_string($quantityInline)) $quantityInline = $quantity;
    $features = '';
    foreach (($package['features'] ?? []) as $feature) {
        $features .= '<span class="cm-offer__feature">' . offerEsc((string)$feature) . '</span>';
    }
    $extras = '';
    foreach (($package['extras'] ?? []) as $extra) {
        $extras .= '<span class="cm-offer__extras">Zusätzlich: ' . offerEsc((string)$extra) . '</span>';
    }
    $recommended = ($package['recommended'] ?? false) === true;
    $classes = 'cm-offer__card' . ($recommended ? ' is-recommended' : '');
    $pressed = $key === 'Plus' ? 'true' : 'false';
    $recommendation = $recommended ? '<span class="cm-offer__pill cm-offer__pill--recommend">Unsere Empfehlung</span>' : '';
    $discountBadge = $badge !== '' ? '<span class="cm-offer__pill cm-offer__pill--saving">' . offerEsc($badge) . '</span>' : '';
    $unitHtml = $unit !== '' ? '<span class="cm-offer__unit">' . offerEsc($unit) . '</span>' : '';
    $meta = $discountBadge !== '' || $unitHtml !== '' ? '<span class="cm-offer__card-meta">' . $discountBadge . $unitHtml . '</span>' : '';
    $savingHtml = $saving !== '' ? '<span class="cm-offer__saving">' . offerEsc($saving) . '</span>' : '';
    return '<button type="button" class="' . $classes . '" data-service="' . offerEsc($service) . '" data-package="' . $name . '" aria-pressed="' . $pressed . '"><span class="cm-offer__card-heading"><span class="cm-offer__card-title"><span class="cm-offer__card-name">' . $name . '</span><span class="cm-offer__quantity-inline">' . offerEsc($quantityInline) . '</span></span>' . $recommendation . '</span><span class="cm-offer__price">' . $price . '<small>/ Monat</small></span>' . $meta . $savingHtml . $extras . '<span class="cm-offer__card-rule"></span><span class="cm-offer__feature-list">' . $features . '</span><span class="cm-offer__select-label">Paket auswählen <b>↗</b></span></button>';
}
function renderOffer(array $record): string {
    $customer = offerEsc((string)($record['customer']['displayName'] ?? ''));
    $expires = offerEsc(offerDate((string)$record['expiresAt']));
    $defaultSeoCents = (int)($record['packages']['seo']['Plus']['priceCents'] ?? 0);
    $defaultSocialCents = (int)($record['packages']['social']['Plus']['priceCents'] ?? 0);
    $defaultSubtotalCents = $defaultSeoCents + $defaultSocialCents;
    $defaultDiscountCents = $defaultSeoCents > 0 && $defaultSocialCents > 0 ? (int)round($defaultSubtotalCents * (int)$record['comboDiscountPercent'] / 100) : 0;
    $defaultAfterComboCents = $defaultSubtotalCents - $defaultDiscountCents;
    $defaultTermDiscountCents = (int)round($defaultAfterComboCents * 5 / 100);
    $defaultMonthlyTotalCents = $defaultAfterComboCents - $defaultTermDiscountCents;
    $defaultContractTotalCents = $defaultMonthlyTotalCents * 12;
    $defaultSavingsCents = max(0, ($defaultSubtotalCents - $defaultMonthlyTotalCents) * 12);
    $defaultSeoPrice = offerMoney($defaultSeoCents);
    $defaultSocialPrice = offerMoney($defaultSocialCents);
    $defaultSubtotal = offerMoney($defaultSubtotalCents);
    $defaultDiscount = '−' . offerMoney($defaultDiscountCents);
    $defaultTermDiscount = '−' . offerMoney($defaultTermDiscountCents);
    $defaultTotal = offerMoney($defaultMonthlyTotalCents);
    $defaultContractTotal = offerMoney($defaultContractTotalCents);
    $defaultSavings = offerMoney($defaultSavingsCents);
    $seoCards = '';
    foreach ($record['packages']['seo'] as $key => $package) $seoCards .= offerCard('seo', (string)$key, $package);
    $socialCards = '';
    foreach ($record['packages']['social'] as $key => $package) $socialCards .= offerCard('social', (string)$key, $package);
    $json = json_encode([
        'customer' => (string)($record['customer']['displayName'] ?? ''),
        'packages' => $record['packages'],
        'comboDiscountPercent' => (int)$record['comboDiscountPercent'],
        'contractRules' => ['term'=>['6'=>0,'12'=>5],'payment'=>['monthly'=>0,'once'=>5]]
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return <<<HTML
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive,nosnippet">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#121315">
<title>Persönliches Marketingangebot · CreAid-Media</title>
<link rel="stylesheet" href="/assets/fonts.css">
<style>
:root{--night:#121315;--night2:#1d1e21;--pink:#fa225b;--berry:#b3284f;--wine:#420915;--cream:#f4f2ee;--white:#fdfcf9;--muted:#b3b1b0;--ink:#202023;--line:rgba(255,255,255,.16);--ease:cubic-bezier(.19,1,.22,1)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--night);color:var(--white);font-family:Ubuntu,Arial,sans-serif;-webkit-font-smoothing:antialiased}button,a{font:inherit}a{color:inherit;text-decoration:none}.cm-offer__shell{width:min(1320px,calc(100% - 64px));margin-inline:auto}.cm-offer__topline{height:30px;background:#0c0c0e;border-bottom:1px solid #2a2a2d;color:#8c8d93}.cm-offer__topline .cm-offer__shell{height:100%;display:flex;align-items:center;justify-content:space-between;font-size:9px;letter-spacing:.14em;text-transform:uppercase}.cm-offer__dot{display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--pink);margin-right:9px}.cm-offer__header{height:82px;border-bottom:1px solid var(--line);display:flex;align-items:center}.cm-offer__header-inner{display:flex;align-items:center;justify-content:space-between;gap:24px}.cm-offer__logo{display:block;width:min(230px,48vw);line-height:0}.cm-offer__logo img{display:block;width:100%;height:auto}.cm-offer__header-label{font-size:10px;letter-spacing:.16em;text-transform:uppercase;color:#aaa6ab;text-align:right}.cm-offer__hero{position:relative;overflow:hidden;padding:clamp(70px,10vw,138px) 0 clamp(68px,8vw,104px);background:radial-gradient(ellipse at 82% 50%,rgba(83,22,45,.26),transparent 34%),var(--night)}.cm-offer__hero:before{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(to right,transparent 55%,rgba(255,255,255,.055) 55.05%,transparent 55.1%)}.cm-offer__hero-grid{position:relative;display:grid;grid-template-columns:1.35fr .65fr;gap:50px;align-items:end}.cm-offer__micro{font-size:10px;line-height:1.5;text-transform:uppercase;letter-spacing:.18em;font-weight:750;color:var(--pink)}.cm-offer__hero h1{font-size:clamp(54px,8vw,112px);line-height:.88;letter-spacing:-.082em;margin:27px 0 24px;font-weight:800}.cm-offer__hero h1 em{display:block;color:var(--pink);font-family:Georgia,serif;font-weight:400;letter-spacing:-.075em;margin-top:8px}.cm-offer__lead{max-width:560px;color:#b3b1b0;font-size:16px;line-height:1.7;margin:0}.cm-offer__hero-aside{border-left:1px solid rgba(255,255,255,.2);padding:10px 0 10px 26px;display:grid;gap:11px}.cm-offer__hero-aside small{font-size:9px;letter-spacing:.17em;color:#9c989e;text-transform:uppercase}.cm-offer__hero-aside strong{font-size:24px;letter-spacing:-.04em}.cm-offer__hero-aside span{font-size:12px;color:#b3b1b0}.cm-offer__hero-bottom{position:absolute;bottom:0;left:0;right:0;border-top:1px solid var(--line);padding:16px 0;color:#8f8e92;font-size:9px;letter-spacing:.14em;text-transform:uppercase}.cm-offer__hero-bottom .cm-offer__shell{display:flex;justify-content:space-between;gap:18px}
.cm-offer__section{background:var(--cream);color:var(--ink);padding:clamp(58px,8vw,104px) 0}.cm-offer__section--social{background:#eae7e2}.cm-offer__section-head{display:flex;justify-content:space-between;align-items:end;gap:35px;margin-bottom:35px}.cm-offer__section-head h2{font-size:clamp(43px,6vw,76px);line-height:.94;letter-spacing:-.075em;margin:12px 0 10px}.cm-offer__section-head p{max-width:390px;color:#666166;font-size:13px;line-height:1.7;margin:0}.cm-offer__section-index{font-size:10px;letter-spacing:.17em;text-transform:uppercase;color:var(--berry);font-weight:750}.cm-offer__service-toggle{display:inline-flex;align-items:center;gap:10px;color:#555056;font-size:12px;font-weight:700;margin:0 0 20px;cursor:pointer}.cm-offer__service-toggle input{accent-color:var(--pink);width:17px;height:17px}.cm-offer__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:stretch}.cm-offer__card{position:relative;display:flex;flex-direction:column;align-items:stretch;text-align:left;min-width:0;background:#fff;border:1px solid #d7d0ca;border-top:4px solid #202023;color:var(--ink);padding:clamp(20px,2.4vw,30px);cursor:pointer;transition:transform .25s var(--ease),border-color .2s,box-shadow .2s;overflow-wrap:anywhere}.cm-offer__card:hover{transform:translateY(-4px);border-color:#b3284f}.cm-offer__card[aria-pressed=true]{border-top-color:var(--pink);box-shadow:0 0 0 1px var(--berry),0 15px 40px rgba(32,20,25,.08)}.cm-offer__card.is-recommended{background:#fffdfd}.cm-offer__card.is-recommended:after{content:"";position:absolute;inset:0;pointer-events:none;border:1px solid rgba(250,34,91,.18)}.cm-offer__card:disabled{opacity:.42;cursor:not-allowed;transform:none}.cm-offer__card-top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;min-height:28px}.cm-offer__eyebrow{font-size:9px;letter-spacing:.14em;color:#777078;font-weight:750}.cm-offer__pill{display:inline-flex;align-items:center;justify-content:center;min-height:24px;padding:5px 10px;border-radius:100px;background:#fbe7ed;color:#9a1d43;font-size:9px;line-height:1.2;font-weight:800;white-space:nowrap}.cm-offer__pill--recommend{background:var(--pink);color:#fff}.cm-offer__pill--quiet{background:transparent}.cm-offer__card-name{display:block;font-size:clamp(27px,2.6vw,39px);font-weight:800;letter-spacing:-.06em;margin:25px 0 5px}.cm-offer__quantity{display:block;min-height:35px;color:#625b60;font-size:13px;line-height:1.5}.cm-offer__price{display:block;font-size:clamp(32px,3.3vw,46px);font-weight:800;letter-spacing:-.065em;line-height:1.1;color:#8e2040;margin-top:16px}.cm-offer__price small{font-size:12px;letter-spacing:0;font-weight:500;color:#716b70;margin-left:4px}.cm-offer__unit{display:block;color:#4d474b;font-size:12px;margin-top:6px}.cm-offer__saving{display:inline-flex;align-self:flex-start;align-items:center;min-height:28px;margin:14px 0 0;padding:6px 11px;border-radius:100px;background:#fbe7ed;color:#9a1d43;font-size:10px;line-height:1.35;font-weight:750;max-width:100%;white-space:normal}.cm-offer__saving--quiet{background:#f4f2ee;color:#777078;font-weight:500}.cm-offer__card-rule{display:block;height:1px;background:#e4dfdc;margin:22px 0 14px}.cm-offer__card ul{list-style:none;padding:0;margin:0 0 20px;display:grid;gap:9px;color:#514b50;font-size:12px;line-height:1.5}.cm-offer__card li{position:relative;padding-left:17px}.cm-offer__card li:before{content:"+";position:absolute;left:0;top:-1px;color:var(--pink);font-size:15px;font-weight:700}.cm-offer__select-label{display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:14px;border-top:1px solid #e4dfdc;color:#8e2040;font-size:11px;font-weight:750}.cm-offer__select-label b{font-size:18px;font-weight:400}.cm-offer__fineprint{color:#777078;font-size:11px;line-height:1.6;margin:18px 0 0}.cm-offer__disabled-note{display:none;color:#777078;font-size:12px;margin-top:12px}.cm-offer__section.is-disabled .cm-offer__disabled-note{display:block}.cm-offer__section.is-disabled .cm-offer__grid{opacity:.45;pointer-events:none}
.cm-offer__combo{padding:clamp(54px,7vw,88px) 0;background:var(--night2);color:var(--white);position:relative;overflow:hidden}.cm-offer__combo:before{content:"";position:absolute;right:-130px;top:-180px;width:470px;height:470px;border:1px solid rgba(250,34,91,.18);border-radius:50%;box-shadow:0 0 0 65px rgba(250,34,91,.025),0 0 0 130px rgba(250,34,91,.02)}.cm-offer__combo-grid{position:relative;display:grid;grid-template-columns:.8fr 1.2fr;gap:50px;align-items:center}.cm-offer__combo h2{font-size:clamp(38px,5vw,65px);letter-spacing:-.075em;line-height:.95;margin:18px 0}.cm-offer__combo h2 span{color:var(--pink)}.cm-offer__combo-copy{color:#b3b1b0;font-size:14px;line-height:1.7;max-width:430px}.cm-offer__combo-pill{display:inline-flex;align-items:center;border:1px solid rgba(250,34,91,.65);border-radius:100px;padding:9px 14px;color:#ff8aa8;font-size:11px;font-weight:800;letter-spacing:.04em}.cm-offer__summary{background:#121315;border:1px solid rgba(255,255,255,.16);padding:clamp(22px,3vw,34px)}.cm-offer__summary-kicker{font-size:9px;letter-spacing:.17em;text-transform:uppercase;color:#a8a3ab;font-weight:750}.cm-offer__summary-row{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:12px 0;border-bottom:1px solid rgba(255,255,255,.1);font-size:13px}.cm-offer__summary-row span:first-child{color:#b3b1b0}.cm-offer__summary-row strong{font-variant-numeric:tabular-nums}.cm-offer__summary-row--discount strong,.cm-offer__summary-row--discount span:first-child{color:#ff7094}.cm-offer__summary-total{padding-top:22px}.cm-offer__summary-total small{display:block;color:#aaa6ab;font-size:9px;letter-spacing:.15em;text-transform:uppercase}.cm-offer__summary-total strong{display:block;color:var(--pink);font-size:clamp(38px,5vw,55px);letter-spacing:-.06em;line-height:1.1;margin-top:8px}.cm-offer__summary-note{font-size:10px;color:#918c93;line-height:1.55;margin:12px 0 0}.cm-offer__combo-inactive{display:none;color:#ff8aa8;font-size:11px;margin-top:12px}.cm-offer__summary-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:20px}.cm-offer__cta{display:inline-flex;align-items:center;justify-content:space-between;gap:28px;background:var(--pink);color:#fff;padding:16px 20px;font-size:12px;font-weight:750;min-height:50px;transition:background .2s,transform .2s}.cm-offer__cta:hover{background:#d7194d;transform:translateY(-2px)}.cm-offer__footer{background:#0d0d0f;border-top:1px solid var(--line);padding:25px 0 32px;color:#8f8b91;font-size:10px;line-height:1.7}.cm-offer__footer-inner{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap}.cm-offer__footer strong{color:#fff}.cm-offer__footer a{color:#fff;text-decoration:underline;text-underline-offset:3px}
@media(max-width:850px){.cm-offer__shell{width:min(100% - 40px,680px)}.cm-offer__hero-grid{grid-template-columns:1fr;gap:32px}.cm-offer__hero-aside{border-left:0;border-top:1px solid var(--line);padding:18px 0 0}.cm-offer__section-head{display:block}.cm-offer__section-head p{margin-top:14px}.cm-offer__grid{grid-template-columns:1fr}.cm-offer__card{padding:24px}.cm-offer__card-name{margin-top:16px}.cm-offer__combo-grid{grid-template-columns:1fr;gap:28px}}
@media(max-width:520px){.cm-offer__shell{width:calc(100% - 34px)}.cm-offer__topline .cm-offer__shell{font-size:8px}.cm-offer__header{height:70px}.cm-offer__logo{width:185px}.cm-offer__header-label{font-size:8px}.cm-offer__hero{padding:67px 0 85px}.cm-offer__hero h1{font-size:clamp(51px,14vw,76px)}.cm-offer__lead{font-size:14px}.cm-offer__hero-bottom .cm-offer__shell{font-size:8px}.cm-offer__section{padding:58px 0}.cm-offer__section-head h2{font-size:48px}.cm-offer__card{padding:21px}.cm-offer__combo{padding:58px 0}.cm-offer__summary{padding:21px}.cm-offer__summary-row{font-size:12px}.cm-offer__summary-actions,.cm-offer__cta{width:100%}.cm-offer__footer-inner{display:grid;gap:7px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.cm-offer__card,.cm-offer__cta{transition:none}}

/* UX refresh: lighter package comparison, explicit extras and mobile summary */
.cm-offer__section{padding:clamp(44px,6vw,76px) 0}
.cm-offer__section-head{margin-bottom:22px}
.cm-offer__grid{gap:10px}
.cm-offer__card{border:0;border-top:2px solid #d7d0ca;padding:22px 20px;background:#fff;transition:border-color .2s,background .2s}
.cm-offer__card:hover{transform:none}
.cm-offer__card[aria-pressed=true]{border-top:4px solid var(--pink);box-shadow:inset 0 0 0 1px rgba(250,34,91,.12);padding-top:20px}
.cm-offer__card-name{margin:15px 0 4px}
.cm-offer__price{margin-top:10px;font-size:clamp(30px,3vw,40px)}
.cm-offer__saving{display:block;align-self:auto;margin:9px 0 0;padding:0;background:transparent;color:#9a1d43;font-size:11px}
.cm-offer__card-rule{margin:15px 0 10px}
.cm-offer__feature-list{display:grid;gap:6px;margin:0 0 14px;color:#514b50;font-size:12px;line-height:1.45}
.cm-offer__feature{position:relative;display:block;padding-left:16px}
.cm-offer__feature:before{content:"+";position:absolute;left:0;top:-1px;color:var(--pink);font-weight:800}
.cm-offer__extras{display:block;margin-top:8px;padding:7px 9px;background:#fbe7ed;color:#8e2040;font-size:11px;font-weight:750}
.cm-offer__summary{padding:clamp(22px,3vw,34px);scroll-margin-top:24px}
.cm-offer__cta[hidden],.cm-offer__mobile-summary[hidden]{display:none!important}
.cm-offer__mobile-summary{display:none}
@media(max-width:850px){
 .cm-offer__section{padding:42px 0}
 .cm-offer__grid{grid-template-columns:1fr;gap:8px}
 .cm-offer__card{padding:18px}
 .cm-offer__card[aria-pressed=true]{padding-top:16px}
 .cm-offer__card-name{font-size:29px}
 .cm-offer__mobile-summary{display:flex;position:fixed;left:10px;right:10px;bottom:10px;z-index:50;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;background:#121315;color:#fff;border:1px solid rgba(255,255,255,.18);box-shadow:0 8px 30px rgba(0,0,0,.28)}
 .cm-offer__mobile-summary div{display:grid;gap:2px;min-width:0}
 .cm-offer__mobile-summary small{font-size:9px;letter-spacing:.1em;text-transform:uppercase;color:#b3b1b0}
 .cm-offer__mobile-summary strong{font-size:17px;color:var(--pink);font-variant-numeric:tabular-nums}
 .cm-offer__mobile-summary a{flex:0 0 auto;padding:10px 12px;background:var(--pink);color:#fff;font-size:11px;font-weight:750}
 body{padding-bottom:82px}
}


/* Contract selection and restrained card emphasis */
.cm-offer__contract{background:var(--cream);color:var(--ink);padding:30px 0 8px}
.cm-offer__contract-panel{background:#fff;border:1px solid #ded9d5;padding:clamp(18px,2.2vw,26px);box-shadow:0 4px 14px rgba(18,19,21,.06)}
.cm-offer__contract-head{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:15px}
.cm-offer__contract-index{display:block;color:var(--berry);font-size:9px;font-weight:800;letter-spacing:.16em;text-transform:uppercase}
.cm-offer__contract-head h2{font-size:clamp(23px,3vw,31px);letter-spacing:-.055em;margin:7px 0 5px}
.cm-offer__contract-head p{margin:0;color:#6d666b;font-size:11px;line-height:1.55}
.cm-offer__contract-count{flex:0 0 auto;border:1px solid #e8b9c7;border-radius:100px;padding:6px 10px;color:var(--berry);font-size:9px;font-weight:800}
.cm-offer__contract-options{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}
.cm-offer__contract-option{position:relative;display:block;min-width:0;cursor:pointer}
.cm-offer__contract-option input{position:absolute;opacity:0;pointer-events:none}
.cm-offer__contract-option-body{display:flex;flex-direction:column;justify-content:center;min-height:82px;padding:10px 12px;border:1px solid #e2dcda;background:#fff;transition:border-color .16s,background .16s,box-shadow .16s}
.cm-offer__contract-option:hover .cm-offer__contract-option-body{border-color:#d58a9f;background:#fffafb}
.cm-offer__contract-option input:checked+.cm-offer__contract-option-body{border-color:var(--pink);background:#fff5f8;box-shadow:0 3px 10px rgba(250,34,91,.08)}
.cm-offer__contract-option input:focus-visible+.cm-offer__contract-option-body{outline:3px solid rgba(250,34,91,.2);outline-offset:2px}
.cm-offer__contract-option-top{display:flex;align-items:center;justify-content:space-between;gap:6px}
.cm-offer__contract-option-term{font-size:14px;font-weight:850;letter-spacing:-.03em}
.cm-offer__contract-option-tag{font-size:8px;font-weight:850;color:#8e2040;white-space:nowrap}
.cm-offer__contract-option-payment{font-size:11px;font-weight:750;margin-top:4px}
.cm-offer__contract-option-note{font-size:9px;color:#777078;margin-top:3px}
.cm-offer__contract-foot{margin-top:11px;color:#777078;font-size:9px;line-height:1.55}
.cm-offer__card{box-shadow:0 3px 12px rgba(18,19,21,.08);border:1px solid #d8d1cb;border-top:2px solid #c9c1ba}
.cm-offer__card.is-recommended{background:#fffafb;border-color:#ead3dc;box-shadow:0 3px 12px rgba(18,19,21,.08),inset 0 0 0 1px rgba(250,34,91,.06)}
.cm-offer__card.is-recommended:after{border:1px solid rgba(250,34,91,.12)}
.cm-offer__card[aria-pressed=true]{border-top:3px solid var(--pink);padding-top:19px;box-shadow:0 4px 14px rgba(18,19,21,.1),inset 0 0 0 1px rgba(250,34,91,.1)}
.cm-offer__card-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:27px}
.cm-offer__card-title{display:flex;align-items:baseline;gap:8px;min-width:0;flex-wrap:wrap}
.cm-offer__card-name{display:inline;font-size:clamp(24px,2.2vw,32px);line-height:1.1;margin:0}
.cm-offer__quantity-inline{font-size:10px;line-height:1.3;color:#6d666b;white-space:nowrap}
.cm-offer__pill--recommend{flex:0 0 auto;min-height:22px;padding:4px 8px;background:#fbe7ed;color:#9a1d43;border:1px solid rgba(179,40,79,.1);font-size:8px;letter-spacing:0}
.cm-offer__card-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:8px}
.cm-offer__pill--saving{min-height:21px;padding:4px 8px;background:#eaf6ef;color:#176b4b;font-size:8px}
.cm-offer__unit{display:inline;color:#4d474b;font-size:11px;margin:0;font-weight:750}
.cm-offer__price{margin-top:12px}
.cm-offer__saving{margin-top:7px}
.cm-offer__summary-row--discount strong,.cm-offer__summary-row--discount span:first-child{color:#ff7094}
.cm-offer__model-chip{display:inline-flex;align-items:center;border:1px solid rgba(250,34,91,.4);border-radius:100px;padding:6px 10px;margin:12px 0 7px;color:#ff9bb4;font-size:10px;font-weight:750}
.cm-offer__summary-subline{font-size:10px;color:#b3b1b0;line-height:1.55;margin:8px 0 0}
.cm-offer__summary-savings{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:12px;padding-top:10px;border-top:1px solid rgba(255,255,255,.1);font-size:11px}
.cm-offer__summary-savings span{color:#b3b1b0}
.cm-offer__summary-savings strong{color:#ff9bb4;font-variant-numeric:tabular-nums}
@media(max-width:850px){
 .cm-offer__contract{padding:20px 0 0}
 .cm-offer__contract-panel{padding:18px}
 .cm-offer__contract-options{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
 .cm-offer__contract-head{align-items:flex-start}
 .cm-offer__card-heading{gap:8px}
 .cm-offer__card-name{font-size:26px}
}
@media(max-width:520px){
 .cm-offer__contract-panel{padding:15px}
 .cm-offer__contract-head{display:block}
 .cm-offer__contract-count{display:inline-flex;margin-top:9px}
 .cm-offer__contract-option-body{min-height:78px;padding:9px}
 .cm-offer__contract-option-term{font-size:13px}
 .cm-offer__contract-option-payment{font-size:10px}
 .cm-offer__quantity-inline{font-size:9px}
 .cm-offer__pill--recommend{font-size:7px;padding:4px 7px}
}

</style>
</head>
<body>
<div class="cm-offer__topline"><div class="cm-offer__shell"><span><i class="cm-offer__dot"></i>Erste Hilfe für Ihre Marke</span><span>Persönliches Angebot · Vertraulicher Direktlink</span></div></div>
<header class="cm-offer__header"><div class="cm-offer__shell cm-offer__header-inner"><a class="cm-offer__logo" href="/" aria-label="CreAid-Media Startseite"><img src="/assets/signatur/logo-wordmark.png" alt="CreAid-Media"></a><div class="cm-offer__header-label">Individuelles Marketingangebot</div></div></header>
<main>
<section class="cm-offer__hero"><div class="cm-offer__shell cm-offer__hero-grid"><div><p class="cm-offer__micro">Ihre Marke / Ihr nächster Schritt</p><h1>Mehr Sichtbarkeit.<em>Mehr Wachstum.</em></h1><p class="cm-offer__lead">Ein persönlicher Vorschlag für Ihren digitalen Markenauftritt – mit professioneller Suchmaschinenoptimierung und kontinuierlicher Social-Media-Betreuung.</p></div><aside class="cm-offer__hero-aside"><small>Persönliches Angebot für</small><strong>{$customer}</strong><small>Dieses Angebot ist gültig bis</small><span>{$expires}</span></aside></div><div class="cm-offer__hero-bottom"><div class="cm-offer__shell"><span>CreAid-Media · Strategie & Umsetzung</span><span>SEO / GEO · Social Media</span></div></div></section>
<section class="cm-offer__contract" aria-labelledby="contract-title"><div class="cm-offer__shell"><div class="cm-offer__contract-panel"><div class="cm-offer__contract-head"><div><span class="cm-offer__contract-index">01 / Ihr Vertragsmodell</span><h2 id="contract-title">Laufzeit & Zahlweise</h2><p>Wählen Sie Ihre Vertragsdauer und entscheiden Sie, ob Sie monatlich oder einmalig für die gesamte Laufzeit zahlen möchten.</p></div><span class="cm-offer__contract-count">4 Möglichkeiten</span></div><div class="cm-offer__contract-options" role="radiogroup" aria-label="Vertragslaufzeit und Zahlweise auswählen">
<label class="cm-offer__contract-option"><input type="radio" name="contract" value="6-monthly"><span class="cm-offer__contract-option-body"><span class="cm-offer__contract-option-top"><b class="cm-offer__contract-option-term">6 Monate</b><b class="cm-offer__contract-option-tag">Flexibel</b></span><b class="cm-offer__contract-option-payment">Monatliche Zahlung</b><small class="cm-offer__contract-option-note">Regulärer Laufzeitpreis</small></span></label>
<label class="cm-offer__contract-option"><input type="radio" name="contract" value="6-once"><span class="cm-offer__contract-option-body"><span class="cm-offer__contract-option-top"><b class="cm-offer__contract-option-term">6 Monate</b><b class="cm-offer__contract-option-tag">−5 %</b></span><b class="cm-offer__contract-option-payment">Einmalzahlung</b><small class="cm-offer__contract-option-note">Vorauszahlungsrabatt</small></span></label>
<label class="cm-offer__contract-option"><input type="radio" name="contract" value="12-monthly" checked><span class="cm-offer__contract-option-body"><span class="cm-offer__contract-option-top"><b class="cm-offer__contract-option-term">12 Monate</b><b class="cm-offer__contract-option-tag">−5 %</b></span><b class="cm-offer__contract-option-payment">Monatliche Zahlung</b><small class="cm-offer__contract-option-note">Laufzeitvorteil inklusive</small></span></label>
<label class="cm-offer__contract-option"><input type="radio" name="contract" value="12-once"><span class="cm-offer__contract-option-body"><span class="cm-offer__contract-option-top"><b class="cm-offer__contract-option-term">12 Monate</b><b class="cm-offer__contract-option-tag">Bestpreis</b></span><b class="cm-offer__contract-option-payment">Einmalzahlung</b><small class="cm-offer__contract-option-note">Laufzeit + Vorauszahlung</small></span></label>
</div><p class="cm-offer__contract-foot">Der 5-%-Kombi-Rabatt bei gemeinsamer Buchung bleibt erhalten. Bei 12 Monaten kommen 5 % Laufzeitvorteil hinzu; bei Einmalzahlung weitere 5 % Vorauszahlungsrabatt. Alle Rabatte werden nacheinander berechnet.</p></div></div></section>
<section class="cm-offer__section" id="seo"><div class="cm-offer__shell"><div class="cm-offer__section-head"><div><span class="cm-offer__section-index">02 / Sichtbarkeit & Content</span><h2>SEO & GEO</h2></div><p>Professionelle Blogartikel verbessern Ihre Auffindbarkeit bei Suchmaschinen und in KI-gestützten Antworten – Monat für Monat.</p></div><label class="cm-offer__service-toggle"><input type="checkbox" data-service-toggle="seo" checked> SEO & GEO in die Auswahl aufnehmen</label><div class="cm-offer__grid">{$seoCards}</div><p class="cm-offer__fineprint">Der durchschnittliche Preis je Blogartikel wird automatisch aus dem gewählten Paketpreis und der enthaltenen Artikelmenge berechnet.</p><p class="cm-offer__disabled-note">SEO & GEO ist aktuell nicht in Ihrer Auswahl enthalten.</p></div></section>
<section class="cm-offer__section cm-offer__section--social" id="social"><div class="cm-offer__shell"><div class="cm-offer__section-head"><div><span class="cm-offer__section-index">03 / Markenauftritt & Kommunikation</span><h2>Social Media</h2></div><p>Ein konsistenter Auftritt auf Instagram und Facebook – mit durchdachter Redaktionsplanung, passenden Grafiken und professionellen Texten.</p></div><label class="cm-offer__service-toggle"><input type="checkbox" data-service-toggle="social" checked> Social Media in die Auswahl aufnehmen</label><div class="cm-offer__grid">{$socialCards}</div><p class="cm-offer__fineprint">Der durchschnittliche Preis je Post oder Story wird aus Paketpreis und Veröffentlichungsmenge berechnet. Zusätzliche Reels werden separat ausgewiesen.</p><p class="cm-offer__disabled-note">Social Media ist aktuell nicht in Ihrer Auswahl enthalten.</p></div></section>
<section class="cm-offer__combo"><div class="cm-offer__shell cm-offer__combo-grid"><div><span class="cm-offer__combo-pill">ZUSÄTZLICHER KOMBINATIONSVORTEIL</span><h2>Gemeinsam mehr erreichen.</h2><p class="cm-offer__combo-copy">Wenn Sie SEO & GEO und Social Media gemeinsam auswählen, wird der zusätzliche Kombinationsvorteil direkt in Ihrer persönlichen Kalkulation berücksichtigt. Alle Preisvorteile erscheinen transparent in der Übersicht.</p><p class="cm-offer__combo-inactive" id="combo-inactive">Der Kombi-Rabatt wird aktiviert, sobald beide Leistungsbereiche ausgewählt sind.</p></div><div class="cm-offer__summary" id="offer-summary"><span class="cm-offer__summary-kicker">Ihre persönliche Auswahl</span><div class="cm-offer__summary-row"><span id="seo-summary-label">SEO & GEO · Plus</span><strong id="seo-summary-price">{$defaultSeoPrice}</strong></div><div class="cm-offer__summary-row"><span id="social-summary-label">Social Media · Plus</span><strong id="social-summary-price">{$defaultSocialPrice}</strong></div><div class="cm-offer__model-chip" id="model-label">12 Monate · monatliche Zahlung</div><div class="cm-offer__summary-row"><span>Monatliche Paket-Zwischensumme</span><strong id="subtotal">{$defaultSubtotal}</strong></div><div class="cm-offer__summary-row cm-offer__summary-row--discount" id="combo-row"><span>5 % Kombi-Rabatt / Monat</span><strong id="combo-saving">{$defaultDiscount}</strong></div><div class="cm-offer__summary-row cm-offer__summary-row--discount" id="term-row"><span>5 % Laufzeitvorteil / Monat</span><strong id="term-saving">{$defaultTermDiscount}</strong></div><div class="cm-offer__summary-row cm-offer__summary-row--discount" id="payment-row" hidden><span>5 % Vorauszahlungsrabatt / Monat</span><strong id="payment-saving">–</strong></div><div class="cm-offer__summary-total"><small id="price-caption">Ihr monatlicher Zahlbetrag · netto</small><strong id="total">{$defaultTotal}</strong></div><p class="cm-offer__summary-subline" id="price-subline">Gesamtbetrag für 12 Monate: {$defaultContractTotal} netto.</p><div class="cm-offer__summary-savings"><span>Ihre Ersparnis über 12 Monate</span><strong id="total-savings">{$defaultSavings}</strong></div><p class="cm-offer__summary-note">Alle Preise verstehen sich netto, zuzüglich gesetzlich anfallender Umsatzsteuer. Bei 12 Monaten werden 5 % Laufzeitvorteil, bei Einmalzahlung weitere 5 % Vorauszahlungsrabatt berücksichtigt. Rabatte werden nacheinander berechnet.</p><div class="cm-offer__summary-actions"><a class="cm-offer__cta" id="contact-cta" href="mailto:info@creaid-media.de">Angebot besprechen <span>↗</span></a><span id="contact-disabled" class="cm-offer__summary-note" hidden>Bitte wählen Sie mindestens einen Leistungsbereich aus.</span></div></div></div></section>
</main>
<footer class="cm-offer__footer"><div class="cm-offer__shell cm-offer__footer-inner"><span><strong>CreAid-Media</strong> · Erste Hilfe für Ihre Marke</span><span>Dieses Angebot ist persönlich adressiert und nicht öffentlich indexiert.</span><span>Gültig bis {$expires}</span></div></footer><div class="cm-offer__mobile-summary" aria-live="polite"><div><small id="mobile-caption">Ihr monatlicher Zahlbetrag · netto</small><strong id="mobile-total">{$defaultTotal}</strong></div><a href="#offer-summary">Angebot ansehen</a></div>
<script type="application/json" id="offer-data">{$json}</script>
<script>
'use strict';const data=JSON.parse(document.getElementById('offer-data').textContent);
const selected={seo:'Plus',social:'Plus'};
const enabled={seo:true,social:true};
const current={term:12,payment:'monthly'};
const money=cents=>new Intl.NumberFormat('de-DE',{style:'currency',currency:'EUR'}).format(cents/100);
const packages=data.packages;
function calculateContractQuote(subtotalCents,hasBoth,months,payment,comboPercent,rules){
  const combo=hasBoth?Math.round(subtotalCents*comboPercent/100):0;
  const afterCombo=subtotalCents-combo;
  const termRate=Number(rules.term[String(months)]||0);
  const termDiscount=Math.round(afterCombo*termRate/100);
  const afterTerm=afterCombo-termDiscount;
  const paymentRate=Number(rules.payment[payment]||0);
  const paymentDiscount=Math.round(afterTerm*paymentRate/100);
  const monthly=afterTerm-paymentDiscount;
  const total=monthly*months;
  return {combo,termDiscount,paymentDiscount,monthly,total,savings:Math.max(0,subtotalCents*months-total)};
}
function updateContractOptions(){
  const value=current.term+'-'+current.payment;
  document.querySelectorAll('input[name="contract"]').forEach(input=>{input.checked=input.value===value;});
}
function updateOffer(){
  document.querySelectorAll('[data-service]').forEach(button=>{
    const service=button.dataset.service;
    const active=enabled[service]&&selected[service]===button.dataset.package;
    button.setAttribute('aria-pressed',active?'true':'false');
    button.disabled=!enabled[service];
  });
  document.querySelectorAll('[data-service-toggle]').forEach(input=>{
    const service=input.dataset.serviceToggle;
    input.checked=enabled[service];
    const section=input.closest('.cm-offer__section');
    section.classList.toggle('is-disabled',!enabled[service]);
  });
  updateContractOptions();
  const seo=enabled.seo?packages.seo[selected.seo]:null;
  const social=enabled.social?packages.social[selected.social]:null;
  const hasBoth=Boolean(seo&&social);
  const hasSelection=Boolean(seo||social);
  const subtotal=(seo?seo.priceCents:0)+(social?social.priceCents:0);
  const quote=calculateContractQuote(subtotal,hasBoth,current.term,current.payment,data.comboDiscountPercent,data.contractRules);
  const displayPrice=current.payment==='monthly'?quote.monthly:quote.total;
  const modelLabel=current.term+' Monate · '+(current.payment==='monthly'?'monatliche Zahlung':'Einmalzahlung für die gesamte Laufzeit');
  document.getElementById('seo-summary-label').textContent=seo?'SEO & GEO · '+selected.seo:'SEO & GEO · nicht ausgewählt';
  document.getElementById('seo-summary-price').textContent=seo?money(seo.priceCents):'—';
  document.getElementById('social-summary-label').textContent=social?'Social Media · '+selected.social:'Social Media · nicht ausgewählt';
  document.getElementById('social-summary-price').textContent=social?money(social.priceCents):'—';
  document.getElementById('model-label').textContent=modelLabel;
  document.getElementById('subtotal').textContent=money(subtotal);
  document.getElementById('combo-row').hidden=!hasBoth;
  document.getElementById('combo-saving').textContent='−'+money(quote.combo);
  document.getElementById('term-row').hidden=!hasSelection||!Number(data.contractRules.term[String(current.term)]||0);
  document.getElementById('term-saving').textContent='−'+money(quote.termDiscount);
  document.getElementById('payment-row').hidden=!hasSelection||!Number(data.contractRules.payment[current.payment]||0);
  document.getElementById('payment-saving').textContent='−'+money(quote.paymentDiscount);
  document.getElementById('combo-inactive').style.display=hasBoth?'none':'block';
  document.getElementById('price-caption').textContent=current.payment==='monthly'?'Ihr monatlicher Zahlbetrag · netto':'Einmaliger Gesamtbetrag · netto';
  document.getElementById('total').textContent=hasSelection?money(displayPrice):'Bitte Paket wählen';
  document.getElementById('price-subline').textContent=!hasSelection?'Wählen Sie mindestens ein Leistungspaket.':current.payment==='monthly'?'Gesamtbetrag für '+current.term+' Monate: '+money(quote.total)+' netto.':'Entspricht '+money(quote.monthly)+' pro Monat über '+current.term+' Monate.';
  document.getElementById('total-savings').textContent=hasSelection?money(quote.savings):'–';
  document.querySelector('.cm-offer__summary-savings span').textContent='Ihre Ersparnis über '+current.term+' Monate';
  document.getElementById('mobile-caption').textContent=current.payment==='monthly'?'Ihr monatlicher Zahlbetrag · netto':'Einmaliger Gesamtbetrag · netto';
  document.getElementById('mobile-total').textContent=hasSelection?money(displayPrice):'Paket wählen';
  document.getElementById('contact-cta').hidden=!hasSelection;
  document.getElementById('contact-disabled').hidden=hasSelection;
  const paymentLabel=current.payment==='monthly'?'monatlich':'einmalig für die gesamte Vertragslaufzeit';
  const priceLabel=current.payment==='monthly'?'Monatlicher Zahlbetrag':'Einmaliger Gesamtbetrag';
  const subject='Persönliches Marketingangebot für '+data.customer;
  const body='Guten Tag,\\n\\nich möchte mein persönliches Marketingangebot besprechen.\\n\\nAuswahl: '+(seo?'SEO & GEO '+selected.seo:'kein SEO-Paket')+' / '+(social?'Social Media '+selected.social:'kein Social-Media-Paket')+'\\nVertragslaufzeit: '+current.term+' Monate\\nZahlweise: '+paymentLabel+'\\n'+priceLabel+': '+money(displayPrice)+' netto\\nGesamtbetrag über die Laufzeit: '+money(quote.total)+' netto\\nErsparnis über die Laufzeit: '+money(quote.savings)+' netto\\n\\nViele Grüße';
  document.getElementById('contact-cta').href='mailto:info@creaid-media.de?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(body);
}
document.querySelectorAll('[data-service]').forEach(button=>button.addEventListener('click',()=>{
  selected[button.dataset.service]=button.dataset.package;
  updateOffer();
}));
document.querySelectorAll('[data-service-toggle]').forEach(input=>input.addEventListener('change',()=>{
  enabled[input.dataset.serviceToggle]=input.checked;
  updateOffer();
}));
document.querySelectorAll('input[name="contract"]').forEach(input=>input.addEventListener('change',()=>{
  const [term,payment]=input.value.split('-');
  current.term=Number(term);
  current.payment=payment;
  updateOffer();
}));
updateOffer();
</script>
</body>
</html>
HTML;
}

if (PHP_SAPI === 'cli' && ($argv[1] ?? '') === '--self-test') {
    $test = [
        'customer' => ['displayName' => 'Testkunde'],
        'expiresAt' => '2027-01-04T00:00:00+00:00',
        'comboDiscountPercent' => 5,
        'packages' => [
            'seo' => [
                'Kompakt' => ['priceCents'=>15600,'quantityLabel'=>'4 Blogartikel pro Monat','unitLabel'=>'Ø 39 € je Blogartikel','features'=>['4 Blogartikel pro Monat']],
                'Plus' => ['priceCents'=>28000,'quantityLabel'=>'8 Blogartikel pro Monat','unitLabel'=>'Ø 35 € je Blogartikel','features'=>['8 Blogartikel pro Monat'],'recommended'=>true],
                'Premium' => ['priceCents'=>36000,'quantityLabel'=>'12 Blogartikel pro Monat','unitLabel'=>'Ø 30 € je Blogartikel','features'=>['12 Blogartikel pro Monat']]
            ],
            'social' => [
                'Kompakt' => ['priceCents'=>19900,'quantityLabel'=>'4 Posts + 4 Stories','unitLabel'=>'Ø 25 € je Post/Story','features'=>['Instagram & Facebook']],
                'Plus' => ['priceCents'=>34900,'quantityLabel'=>'8 Posts + 8 Stories','unitLabel'=>'Ø 22 € je Post/Story','features'=>['Reporting'],'recommended'=>true],
                'Premium' => ['priceCents'=>54900,'quantityLabel'=>'12 Posts + 12 Stories + 2 Reels','unitLabel'=>'Ø 23 € je Post/Story','features'=>['Reporting'],'extras'=>['2 Reels aus bereitgestelltem Material']]
            ]
        ]
    ];
    $html = renderOffer($test);
    foreach (['Testkunde','Unsere Empfehlung','5 % Kombi-Rabatt / Monat','5 % Laufzeitvorteil / Monat','5 % Vorauszahlungsrabatt / Monat','6 Monate','12 Monate','Einmalzahlung für die gesamte Laufzeit','Kompakt','4 Blogartikel','8 Blogartikel','12 Blogartikel','Ø 35 € je Blogartikel','mobile-total','contractRules','noindex,nofollow'] as $needle) {
        if (!str_contains($html, $needle)) throw new RuntimeException('Public offer self-test failed: ' . $needle);
    }
    if (str_contains($html, '<ul>')) throw new RuntimeException('Offer selection button must not contain list markup.');
    if (substr_count($html, 'class="cm-offer__card-heading"') !== 6 || substr_count($html, 'class="cm-offer__quantity-inline"') !== 6) throw new RuntimeException('Package title, quantity and recommendation must share one heading row.');
    echo "Customer offer page self-test passed.\n";
    exit;
}

offerHeaders();
if (empty($_SERVER['HTTPS']) || strtolower((string)$_SERVER['HTTPS']) === 'off') offerStatusPage(403, 'Sicherer Zugriff erforderlich', 'Bitte öffnen Sie diesen Angebotslink über eine sichere HTTPS-Verbindung.');
$token = $_GET['t'] ?? '';
if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) offerStatusPage(404, 'Angebot nicht gefunden', 'Dieser persönliche Angebotslink ist ungültig oder nicht mehr verfügbar.');
$hash = hash('sha256', $token);
$directory = dirname(__DIR__) . '/intern/pricing/private/customer-offers';
$file = $directory . '/' . $hash . '.json';
if (!is_file($file) || is_link($file)) offerStatusPage(404, 'Angebot nicht gefunden', 'Dieser persönliche Angebotslink ist ungültig oder nicht mehr verfügbar.');
$raw = file_get_contents($file);
$record = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($record) || !in_array($record['schemaVersion'] ?? null, [1, 2], true) || !is_array($record['customer'] ?? null) || !is_array($record['packages'] ?? null) || !is_string($record['expiresAt'] ?? null)) offerStatusPage(404, 'Angebot nicht verfügbar', 'Das Angebot konnte nicht geladen werden. Bitte fordern Sie einen neuen Link an.');
try {
    $expiry = new DateTimeImmutable($record['expiresAt']);
} catch (Throwable) {
    offerStatusPage(404, 'Angebot nicht verfügbar', 'Das Angebot konnte nicht geladen werden. Bitte fordern Sie einen neuen Link an.');
}
if ($expiry <= new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
    @unlink($file);
    offerStatusPage(410, 'Dieses Angebot ist abgelaufen', 'Der persönliche Angebotslink ist nicht mehr gültig. Kontaktieren Sie uns gerne für ein aktualisiertes Angebot.');
}
if (($record['schemaVersion'] ?? null) === 2) {
    $html = $record['html'] ?? null;
    if (!is_string($html) || strlen($html) > 200000 || !hash_equals((string)($record['htmlSha256'] ?? ''), hash('sha256', $html)) || !str_starts_with($html, '<!DOCTYPE html>')) {
        offerStatusPage(404, 'Angebot nicht verfügbar', 'Das Angebot konnte nicht geladen werden.');
    }
    echo $html;
    exit;
}
echo renderOffer($record);
