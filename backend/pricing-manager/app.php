<?php http_response_code(404); exit; __halt_compiler(); ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>CreAid-Media · Pricing Manager</title><style>
:root{color-scheme:light;--bg:#f4f3f1;--panel:#fff;--ink:#1a1a1b;--muted:#6d6d73;--line:#e4e1df;--pink:#fa225b;--soft:#fff0f4;--green:#16774a;--nav:#1a1a1b}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.45 system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}body.dark{color-scheme:dark;--bg:#171718;--panel:#232325;--ink:#f4f4f5;--muted:#aaaab1;--line:#38383d;--soft:#42212e;--green:#8ad6aa}button,input,select,textarea{font:inherit;color:inherit}button{cursor:pointer}button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:2px solid var(--pink);outline-offset:2px}button:disabled{opacity:.45;cursor:not-allowed}button{background:var(--panel);border:1px solid var(--line);border-radius:7px;padding:9px 13px;font-weight:650}button.primary{background:var(--pink);color:white;border-color:var(--pink)}button.quiet{border:0;background:transparent;color:var(--muted)}.shell{display:grid;grid-template-columns:226px minmax(0,1fr);min-height:100vh}.side{background:var(--nav);color:white;padding:28px 18px;position:sticky;top:0;height:100vh;display:flex;flex-direction:column}.brand{font-size:23px;font-weight:850;letter-spacing:-1.3px}.dot{color:var(--pink)}.eyebrow{font-size:10px;font-weight:750;letter-spacing:1.55px;text-transform:uppercase;color:var(--muted)}.side .eyebrow{color:#99999f}.nav{margin-top:42px;display:grid;gap:6px}.nav button{text-align:left;color:#c5c5c9;border:0;background:transparent;padding:12px;border-radius:6px}.nav button.active{background:#ffffff14;color:#fff;border-left:3px solid var(--pink);padding-left:9px}.sidefoot{margin-top:auto;color:#aaa;font-size:12px}.main{min-width:0;padding:30px clamp(18px,3vw,48px) 55px}.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:28px}.top h1{font-size:clamp(28px,3vw,42px);letter-spacing:-1.9px;line-height:1.05;margin:6px 0}.top p{margin:0;color:var(--muted)}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.notice{border-left:3px solid var(--pink);padding:11px 15px;background:var(--panel);margin-bottom:20px;font-size:13px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:22px}.stat,.panel{background:var(--panel);border:1px solid var(--line);border-radius:9px}.stat{padding:16px}.stat strong{font-size:30px;letter-spacing:-1px;display:block}.stat small,.muted{color:var(--muted)}.workspace{display:grid;grid-template-columns:minmax(330px,1.15fr) minmax(340px,1fr);gap:16px;align-items:start}.panel{padding:20px;min-width:0}.panel h2{margin:0 0 15px;font-size:20px;letter-spacing:-.6px}.toolbar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.toolbar input{flex:1;min-width:130px}input:not([type=checkbox]),textarea,select{width:100%;border:1px solid var(--line);background:var(--bg);padding:9px 10px;border-radius:5px;min-width:0}textarea{resize:vertical;min-height:70px}label.field{display:grid;gap:5px;font-size:12px;font-weight:650;margin:0 0 12px}.fields{display:grid;grid-template-columns:1fr 1fr;gap:10px}.list{max-height:68vh;overflow:auto}.entry{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;width:100%;text-align:left;background:transparent;border:0;border-bottom:1px solid var(--line);border-radius:0;padding:12px 8px;font-weight:400}.entry.active{background:var(--soft);border-left:3px solid var(--pink)}.entry b{font-size:14px}.entry small{display:block;color:var(--muted);font-size:11px;margin-top:3px}.entry .price{text-align:right;font-size:13px;font-weight:650}.flag{color:var(--pink)}.section{margin-top:18px;border-top:1px solid var(--line);padding-top:16px}.section h3{margin:0 0 12px;font-size:14px}.pkg{padding:12px;background:var(--bg);border-radius:6px;margin-bottom:10px}.pkg input,.pkg textarea{background:var(--panel)}.check{display:flex;align-items:center;gap:8px;margin:9px 0}.check input{accent-color:var(--pink);width:16px;height:16px}.row{display:flex;align-items:center;justify-content:space-between;gap:10px}.row input{max-width:100px}.status{font-size:12px;color:var(--muted)}.status.ok{color:var(--green)}.status.bad{color:var(--pink)}.pill{font-size:11px;display:inline-block;padding:3px 7px;background:var(--bg);border-radius:4px;color:var(--muted)}.wide{max-width:900px}.history{display:grid;gap:8px}.history .row{padding:12px;border-bottom:1px solid var(--line)}.empty{color:var(--muted);padding:20px;text-align:center}.summary{display:grid;grid-template-columns:1fr 1fr;gap:12px}.warning{color:var(--pink);font-weight:650}.footnote{font-size:12px;color:var(--muted)}@media(max-width:1100px){.shell{grid-template-columns:185px minmax(0,1fr)}.workspace{grid-template-columns:1fr}.list{max-height:45vh}}@media(max-width:700px){.shell{display:block}.side{position:static;height:auto;padding:16px}.nav{margin:12px 0 0;display:flex;overflow:auto;gap:3px}.nav button{white-space:nowrap}.sidefoot{display:none}.main{padding:20px 12px}.top{align-items:flex-start;flex-direction:column}.stats{grid-template-columns:1fr 1fr}.panel{padding:14px}.fields{grid-template-columns:1fr}.summary{grid-template-columns:1fr}}

/* V2 — compact workspace, independent scrolling, accessible status */
body{font-size:13px;--warn:#946000;--warnbg:#fff5da;--okbg:#e9f6ef}body.dark{--warn:#ffd078;--warnbg:#46371d;--okbg:#193a2b}
.shell{grid-template-columns:202px minmax(0,1fr)}.side{padding:20px 14px}.brand{font-size:20px}.nav{margin-top:24px}.nav button{padding:10px 11px}.main{padding:16px 22px 10px}.top{margin-bottom:10px;gap:8px}.top h1{font-size:27px;letter-spacing:-.9px;margin:2px 0}.top p{font-size:12px}.notice{font-size:11px;padding:5px 9px;margin-bottom:8px}.actions{gap:6px}button{padding:7px 10px}.stats{gap:6px;margin-bottom:8px}.stat{padding:6px 10px;display:flex;align-items:center;gap:8px;min-width:0}.stat strong{font-size:20px;order:-1;letter-spacing:-.5px;line-height:1}.stat small{font-size:11px;line-height:1.15}.stat .stat-indicator{margin-left:auto;font-size:13px;font-weight:800;line-height:1}.stat.on{border-color:var(--green)}.stat.on .stat-indicator{color:var(--green)}.stat.pending{border-color:var(--warn)}.stat.pending .stat-indicator{color:var(--warn)}.stat.off .stat-indicator{color:var(--muted)}
.workspace{grid-template-columns:minmax(285px,.82fr) minmax(340px,1.18fr);gap:10px;align-items:stretch}.panel{padding:12px;border-radius:10px}.panel h2{font-size:17px;margin:0 0 7px}.workspace>.panel>.row:first-child h2{margin:0}.toolbar{display:grid;grid-template-columns:1fr 1fr;gap:5px;margin:9px 0 5px}.toolbar input{grid-column:1/-1}.entry{padding:8px 7px;gap:5px}.entry b{font-size:13px}.entry .price{font-size:12px}.entry small{font-size:10px;margin-top:2px}.list{max-height:none;scrollbar-width:thin}.section{padding-top:10px;margin-top:10px}.section h3{margin:0 0 8px;font-size:13px}.fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px 10px}label.field{gap:3px;margin:0 0 7px;font-size:11px}input:not([type=checkbox]),textarea,select{padding:7px 8px}textarea{min-height:53px}.check{margin:5px 0;font-size:12px}.check-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 10px}.pill{font-size:10px;max-width:100%;overflow-wrap:anywhere}.pkg{padding:0;background:var(--bg);border:1px solid var(--line);margin:0 0 6px;border-radius:7px;overflow:hidden}.pkg summary{cursor:pointer;display:flex;align-items:center;gap:7px;min-height:39px;padding:8px 10px;font-weight:650;list-style:none}.pkg summary::-webkit-details-marker{display:none}.pkg summary::before{content:'›';font-size:17px;color:var(--muted);transition:transform .15s}.pkg[open] summary::before{transform:rotate(90deg)}.pkg[open] summary{border-bottom:1px solid var(--line)}.pkg summary .pkg-price{margin-left:auto;white-space:nowrap;color:var(--muted);font-size:12px}.pkg-body{padding:10px}.pkg-body .row{justify-content:flex-end;margin-bottom:6px}.pkg-body [data-remove]{font-size:11px}.editor-head{position:sticky;top:0;background:var(--panel);z-index:2;padding:1px 0 8px;border-bottom:1px solid var(--line)}.editor-head h2{margin:2px 0 4px}.selection-status{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}.selection-status span{padding:3px 6px;border-radius:4px;font-size:10px;line-height:1.2;background:var(--bg);color:var(--muted)}.selection-status .yes{background:var(--okbg);color:var(--green)}.selection-status .pending{background:var(--warnbg);color:var(--warn)}.mobile-switch{display:none}.footnote#status{margin:5px 0 0;min-height:15px;font-size:11px}.pkg:not(details){padding:10px}
@media(min-width:1000px){body.catalog-mode{overflow:hidden}.catalog-mode .shell{height:100vh;height:100dvh;min-height:0}.catalog-mode .side{height:100%;min-height:0;overflow:auto}.catalog-mode .main{display:flex;flex-direction:column;min-height:0;overflow:hidden}.catalog-mode #content{flex:1;min-height:0;display:flex;flex-direction:column}.catalog-mode .workspace{flex:1;min-height:0}.catalog-mode .workspace>.panel:first-child{display:flex;flex-direction:column;min-height:0;overflow:hidden}.catalog-mode .list{flex:1;min-height:0;overflow:auto}.catalog-mode #editor{overflow:auto;min-height:0;scrollbar-width:thin}.catalog-mode .top,.catalog-mode .notice,.catalog-mode .stats,.catalog-mode #status{flex-shrink:0}}
@media(max-width:999px){.shell{grid-template-columns:165px minmax(0,1fr)}.workspace{grid-template-columns:1fr}.main{padding:12px}.mobile-switch{display:flex;gap:5px;margin-bottom:6px}.mobile-switch button{flex:1}.mobile-switch button.active{background:var(--soft);border-color:var(--pink)}.workspace[data-mobile="catalog"] #editor{display:none}.workspace[data-mobile="editor"]>.panel:first-child{display:none}.list{max-height:65vh;overflow:auto}.editor-head{position:static}}
@media(max-width:700px){.shell{display:block}.side{position:static;height:auto;padding:9px 12px}.brand{font-size:17px}.side .eyebrow{display:none}.nav{margin:6px 0 0;gap:2px;display:flex;overflow:auto}.nav button{padding:7px 9px;font-size:11px}.nav button.active{padding-left:6px}.main{padding:9px 10px}.top{flex-direction:row;align-items:center;flex-wrap:wrap;margin-bottom:6px}.top .eyebrow,.top p{display:none}.top h1{font-size:22px}.top .actions button{font-size:11px;padding:7px}.notice{font-size:10px}.stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:4px}.stat{padding:5px 7px}.stat strong{font-size:17px}.stat small{font-size:10px}.panel{padding:10px}.panel h2{font-size:16px}.fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:5px 7px}.check-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:4px}.check{font-size:11px;align-items:flex-start}.check input{flex:0 0 16px;margin:0}.pkg-body{padding:8px}.summary{grid-template-columns:1fr}input:not([type=checkbox]),textarea,select{font-size:16px;padding:6px}button{min-height:34px}.entry{min-height:42px}.mobile-switch button{min-height:40px}}
@media(max-width:350px){.check-grid{grid-template-columns:1fr}.stat small{font-size:9px}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important}}

/* V2.1 – high contrast and compact hierarchy */
body{--warn:#794600;--warnbg:#fff0cc;--okbg:#e7f5eb;--green:#14663c;--open-head:#fbe6ed;--open-ink:#77213d;--open-border:#d28ca1;--inactive-bg:#f0f0f1;--inactive-ink:#4b4b52}body.dark{--warn:#ffdc91;--warnbg:#493619;--green:#a4e7b9;--okbg:#1e402f;--open-head:#452633;--open-ink:#ffbfd2;--open-border:#92516b;--inactive-bg:#323237;--inactive-ink:#d1d1d6}
.stat small{color:var(--ink);font-weight:600}.stat strong{color:var(--ink)}.stat.on{background:var(--okbg);border-color:var(--green)}.stat.pending{background:var(--warnbg);border-color:var(--warn)}.stat.off{background:var(--inactive-bg);border-color:var(--line)}.stat .stat-indicator{font-size:14px;min-width:19px;height:19px;display:grid;place-items:center;border-radius:50%;border:1px solid currentColor}.stat.on .stat-indicator{color:var(--green)}.stat.pending .stat-indicator{color:var(--warn)}.stat.off .stat-indicator{color:var(--inactive-ink)}.selection-status span{font-size:11px;font-weight:650;padding:4px 7px;border:1px solid transparent;color:var(--inactive-ink);background:var(--inactive-bg)}.selection-status .yes{border-color:var(--green);color:var(--green)}.selection-status .pending{border-color:var(--warn);color:var(--warn)}.entry small.flag{color:var(--warn);font-weight:650}.pkg[open]{border-color:var(--open-border)}.pkg[open] summary{background:var(--open-head);color:var(--open-ink);border-bottom-color:var(--open-border)}.pkg[open] summary .pkg-price,.pkg[open] summary::before{color:var(--open-ink)}.pkg[open] .pkg-body{background:var(--panel)}.id-line{display:flex;align-items:center;justify-content:space-between;gap:6px;margin:-2px 0 9px;color:var(--muted);font-size:10px;overflow-wrap:anywhere}.id-line code,.pkg-meta code{font-size:10px}.favorite-toggle{font-size:11px;white-space:nowrap;min-height:28px;padding:4px 8px}.favorite-toggle.is-favorite,.favorite-star{color:var(--warn)}.pkg-body .pkg-meta{justify-content:space-between;align-items:center;gap:8px}.pkg-meta small{overflow-wrap:anywhere;min-width:0}.public-help{font-size:10px;margin:-3px 0 5px}.price-log{display:grid;gap:5px}.price-log-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 8px;border:1px solid var(--line);border-radius:5px;background:var(--bg);font-size:11px}.price-log-row small{display:block;color:var(--muted);font-size:10px}.price-log-values{text-align:right;white-space:nowrap}.price-log-values b{color:var(--ink)}@media(max-width:420px){.price-log-row{flex-wrap:wrap}.stat small{font-size:10px}.selection-status span{font-size:10px}}
.package-fields{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) minmax(0,1fr);gap:10px}.package-fields input,.package-fields label{min-width:0;width:100%}.pkg-body textarea[data-prop="features"]{min-height:145px;resize:vertical}.compact-number{max-width:180px}.offer-dates{max-width:460px}.undo-toast{position:fixed;bottom:20px;right:20px;z-index:1000;display:flex;align-items:center;gap:12px;padding:12px 16px;background:var(--panel);color:var(--ink);border:1px solid var(--line);border-radius:10px;box-shadow:0 6px 24px #0003;max-width:calc(100vw - 40px)}.undo-toast button{white-space:nowrap}.undo-toast[hidden]{display:none}@media(max-width:700px){.package-fields{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.package-fields .field:first-child{grid-column:1/-1}.undo-toast{bottom:12px;right:12px;max-width:calc(100vw - 24px)}}
.release-settings{margin-top:9px;border:1px solid var(--line);border-radius:7px;background:var(--panel)}.release-settings>summary,.rules>summary{padding:9px;cursor:pointer;font-weight:650;font-size:12px;display:flex;flex-wrap:wrap;gap:6px;align-items:center}.release-state{margin-left:auto;font-size:10px;font-weight:400;color:var(--muted)}.release-body{padding:9px;border-top:1px solid var(--line)}.release-body .check-grid{margin-bottom:8px}.release-quantity{display:grid;grid-template-columns:2fr 1fr 1fr;gap:7px}.release-quantity[hidden]{display:none}.rules{border-top:1px solid var(--line);margin-top:7px}.rules select{width:100%;min-height:84px;font-size:11px}.rules>summary{padding-left:0}.rules>summary::before,.release-settings>summary::before{content:'›';font-size:15px}.rules[open]>summary::before,.release-settings[open]>summary::before{transform:rotate(90deg)}@media(max-width:600px){.release-quantity{grid-template-columns:1fr 1fr}.release-quantity>label:first-child{grid-column:1/-1}}
.billing-config{margin:8px 0 10px;padding:10px;border:1px solid var(--line);border-radius:7px;background:var(--bg)}.billing-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.billing-summary{display:flex;flex-wrap:wrap;gap:7px 14px;padding:8px 10px;background:var(--panel);border:1px solid var(--line);border-radius:6px;font-size:11px}.billing-summary .billing-pending{color:var(--warn);font-weight:650}.billing-summary b{font-weight:750}@media(max-width:700px){.billing-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.billing-fields .field:first-child{grid-column:1/-1}.billing-summary{font-size:10px;gap:5px 10px}}.editor-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px}
.live-publish-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap;margin-left:auto}
.live-status{font-size:10px;line-height:1.3;color:var(--muted);text-align:right;max-width:190px}
.live-publish-actions button{white-space:nowrap}
.live-publish-actions #live-unpublish{font-size:11px;padding:7px 9px}
@media(max-width:700px){.editor-footer{align-items:center}.live-publish-actions{margin-left:auto;justify-content:flex-end}.live-status{max-width:130px}}
</style></head><body><div class="shell"><aside class="side"><div class="brand">CreAid-Media<span class="dot">.</span></div><div class="eyebrow">Internal systems / 01</div><nav class="nav" id="nav"></nav><div class="sidefoot">Pricing Manager V2.9<br>Interner Arbeitsbereich · Demo</div></aside><main class="main"><header class="top"><div><div class="eyebrow">Kaufmännische Verwaltung</div><h1 id="heading">Leistungskatalog<span class="dot">.</span></h1><p id="sub">Alle Preise und Leistungen an einem Ort.</p></div><div class="actions"><button id="theme">Hell / Dunkel</button><button id="save" class="primary">Entwurf speichern</button></div></header><div class="notice" id="notice">Lokale Vorschau · Speicherung nur in diesem Browser · Keine Live-Veröffentlichung.</div><div class="stats" id="stats"></div><div id="content"></div><p class="footnote" id="status" role="status" aria-live="polite"></p></main></div><input id="importFile" type="file" accept="application/json,.json" hidden><script id="seed" type="application/json">{
  "schemaVersion": 1,
  "services": [
    {
      "id": "web",
      "name": "Webdesign",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Kompakt",
          "price": 1490,
          "features": [
            "Homepage + 3 Unterseiten",
            "Logo, Unternehmensfarben, vorhandene Fotos",
            "1 Abstimmungsrunde",
            "2 Mailadressen",
            "SEO-Grundoptimierung",
            "Kontaktformular",
            "1 Jahr technische Wartung"
          ],
          "cost": null,
          "id": "web:package:0"
        },
        {
          "name": "Plus",
          "price": 2290,
          "features": [
            "Homepage + 6 Unterseiten",
            "Individuelles Layout",
            "Teamseite allgemein",
            "Karriereseite",
            "2 Abstimmungsrunden",
            "4 Mailadressen",
            "SEO inkl. Keywords und interner Verlinkung",
            "WhatsApp-Button",
            "Blog mit bis zu 5 Artikeln",
            "Kontaktformular",
            "1 Jahr technische Wartung"
          ],
          "cost": null,
          "id": "web:package:1"
        },
        {
          "name": "Premium",
          "price": 3490,
          "features": [
            "Homepage + 10 Unterseiten",
            "Hochwertiges Design",
            "Teamseite mit Einzelprofilen",
            "Karriereseite",
            "3 Abstimmungsrunden",
            "5 Mailadressen",
            "Technisches SEO, Keywords und Verlinkung",
            "WhatsApp-Button",
            "Blog mit bis zu 8 Artikeln",
            "Kontaktformular",
            "1 Jahr technische Wartung"
          ],
          "cost": null,
          "id": "web:package:2"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": true,
      "description": "Hostinggebühren fallen zusätzlich an.",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "Quelle: Angebotsmappe S. 7–8.",
      "favorite": true
    },
    {
      "id": "conversion",
      "name": "Conversion-Optimierung",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Kompakt",
          "price": 690,
          "features": [
            "Analyse 1 zentraler Seite",
            "CTA-Optimierung",
            "Kontaktbereich",
            "WhatsApp / Schnellkontakt",
            "Formular-Check",
            "Vertrauenselemente"
          ],
          "cost": null,
          "id": "conversion:package:0"
        },
        {
          "name": "Plus",
          "price": 1290,
          "features": [
            "Analyse 3 zentraler Seiten",
            "CTA-Optimierung",
            "Kontaktbereich",
            "WhatsApp / Schnellkontakt",
            "Formular-Check",
            "Vertrauenselemente",
            "Hero-Bereich",
            "Struktur zentraler Seiten",
            "Mobile Nutzerführung",
            "Angebotskommunikation"
          ],
          "cost": null,
          "id": "conversion:package:1"
        },
        {
          "name": "Premium",
          "price": 2190,
          "features": [
            "Analyse 4 zentraler Seiten",
            "CTA-Optimierung",
            "Kontaktbereich",
            "WhatsApp / Schnellkontakt",
            "Formular-Check",
            "Vertrauenselemente",
            "Hero-Bereich",
            "Struktur zentraler Seiten",
            "Mobile Nutzerführung",
            "Angebotskommunikation",
            "Strategische CTA-Platzierung",
            "Analyse Conversion-Strecken",
            "Optimierung Start-/Leistungs-/Kontaktseiten",
            "Strategisches Dossier",
            "Fokus Abschlusswahrscheinlichkeit"
          ],
          "cost": null,
          "id": "conversion:package:2"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": true,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": true
    },
    {
      "id": "ads-setup",
      "name": "Meta-/Google-Ads-Einrichtung",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Basis",
          "price": 890,
          "features": [
            "Eine Landingpage",
            "Klare Anfrageführung",
            "Basis-Keyword-Auswahl",
            "Kontaktformular",
            "Technische Vorbereitung Kampagnenstart",
            "Standard-Anzeigentexte"
          ],
          "cost": null,
          "id": "ads-setup:package:0"
        },
        {
          "name": "Aktiv",
          "price": 1390,
          "features": [
            "Eine Landingpage",
            "Klare Anfrageführung",
            "Basis-Keyword-Auswahl",
            "Kontaktformular",
            "Technische Vorbereitung Kampagnenstart",
            "Anfragen-Tracking",
            "Vertiefte Landingpage-Struktur",
            "Präzisere Keyword-Gruppierung",
            "Conversion-stärkere Seitenführung",
            "Zielgruppenfokussierte Anzeigentexte"
          ],
          "cost": null,
          "id": "ads-setup:package:1"
        },
        {
          "name": "Performance",
          "price": 1990,
          "features": [
            "Eine Landingpage",
            "Klare Anfrageführung",
            "Basis-Keyword-Auswahl",
            "Kontaktformular",
            "Technische Vorbereitung Kampagnenstart",
            "Anfragen-Tracking",
            "Vertiefte Landingpage-Struktur",
            "Präzisere Keyword-Gruppierung",
            "Conversion-stärkere Seitenführung",
            "Mehrere Leistungsansätze",
            "Erweiterte Keyword-Planung",
            "Suchintentionen",
            "Vorqualifizierung von Anfragen",
            "Performance-Ausrichtung",
            "Hochkonvertierende Texte und A/B-Testlayout"
          ],
          "cost": null,
          "id": "ads-setup:package:2"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": true,
      "description": "",
      "dependency": "Preis je Plattform noch zu bestätigen; beide Plattformen individuell prüfen.",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": true
    },
    {
      "id": "ads-care",
      "name": "Meta-/Google-Ads-Betreuung",
      "category": "Marketing",
      "cycle": "Monatlich",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Start",
          "price": 390,
          "features": [
            "Kampagnenüberwachung",
            "Budgetkontrolle",
            "Einfache Optimierungen",
            "Monatliche Optimierung und Bericht"
          ],
          "cost": null,
          "id": "ads-care:package:0"
        },
        {
          "name": "Wachstum",
          "price": 690,
          "features": [
            "Kampagnenüberwachung",
            "Budgetkontrolle",
            "Einfache Optimierungen",
            "Kontinuierliche A/B-Tests",
            "Anzeigentexte nachschärfen",
            "Keyword-Anpassungen",
            "Wöchentliche Optimierung und Bericht"
          ],
          "cost": null,
          "id": "ads-care:package:1"
        },
        {
          "name": "Premium",
          "price": 1090,
          "features": [
            "Kampagnenüberwachung",
            "Budgetkontrolle",
            "Einfache Optimierungen",
            "Kontinuierliche A/B-Tests",
            "Anzeigentexte nachschärfen",
            "Keyword-Anpassungen",
            "Wöchentliche Optimierung, Bericht, Strategie-Call",
            "Engere Optimierung",
            "Intensivere Weiterentwicklung"
          ],
          "cost": null,
          "id": "ads-care:package:2"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": true,
      "description": "",
      "dependency": "Externes Werbebudget separat. Bestehende Kampagne oder Einrichtung erforderlich.",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": false,
      "advance": true,
      "minimumMargin": null,
      "notes": "",
      "favorite": true
    },
    {
      "id": "seo",
      "name": "SEO & GEO",
      "category": "Marketing",
      "cycle": "Monatlich",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Kompakt",
          "price": 156,
          "features": [
            "4 Blogartikel pro Monat",
            "Recherche, Bilder, SEO/GEO, Veröffentlichung"
          ],
          "cost": null,
          "id": "seo:package:0"
        },
        {
          "name": "Plus",
          "price": 312,
          "features": [
            "8 Blogartikel pro Monat",
            "Recherche, Bilder, SEO/GEO, Veröffentlichung"
          ],
          "cost": null,
          "id": "seo:package:1"
        },
        {
          "name": "Premium",
          "price": 468,
          "features": [
            "12 Blogartikel pro Monat",
            "Recherche, Bilder, SEO/GEO, Veröffentlichung"
          ],
          "cost": null,
          "id": "seo:package:2"
        }
      ],
      "source": "Chat-Konzept; Website-Preise separat abgleichen",
      "status": "review",
      "main": true,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": true,
      "advance": true,
      "minimumMargin": null,
      "notes": "Entwurf: 4/8/12 Artikel. Nicht zur öffentlichen Freigabe bestätigt.",
      "favorite": true
    },
    {
      "id": "social",
      "name": "Social Media",
      "category": "Marketing",
      "cycle": "Monatlich",
      "type": "Paketpreis",
      "packages": [
        {
          "name": "Kompakt",
          "price": 199,
          "features": [
            "4 Posts und 4 Stories pro Monat",
            "Instagram & Facebook",
            "Redaktionsplanung, Grafiken, Texte"
          ],
          "cost": null,
          "id": "social:package:0"
        },
        {
          "name": "Plus",
          "price": 349,
          "features": [
            "8 Posts und 8 Stories pro Monat",
            "Instagram & Facebook",
            "Redaktionsplanung, Grafiken, Texte",
            "Reporting"
          ],
          "cost": null,
          "id": "social:package:1"
        },
        {
          "name": "Premium",
          "price": 549,
          "features": [
            "12 Posts und 12 Stories pro Monat",
            "Instagram & Facebook",
            "Redaktionsplanung, Grafiken, Texte",
            "Reporting",
            "2 Reels aus bereitgestelltem Material"
          ],
          "cost": null,
          "id": "social:package:2"
        }
      ],
      "source": "Chat-Konzept",
      "status": "review",
      "main": true,
      "description": "Anzeigenbudgets, Vor-Ort-Produktion und Community-Betreuung sind nicht enthalten.",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": true,
      "volume": true,
      "advance": true,
      "minimumMargin": null,
      "notes": "Entwurf – vor Freigabe prüfen.",
      "favorite": true
    },
    {
      "id": "whatsapp",
      "name": "WhatsApp-Button",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "WhatsApp-Button",
          "price": 79,
          "features": [],
          "cost": null,
          "id": "whatsapp:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "In Webdesign Plus/Premium und Conversion-Paketen enthalten.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "popup",
      "name": "Hinweis-Popup",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Hinweis-Popup",
          "price": 79,
          "features": [],
          "cost": null,
          "id": "popup:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "hours",
      "name": "Öffnungszeitenmodul",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Öffnungszeitenmodul",
          "price": 129,
          "features": [],
          "cost": null,
          "id": "hours:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "maps",
      "name": "Google Maps-Einbindung",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Google Maps-Einbindung",
          "price": 99,
          "features": [],
          "cost": null,
          "id": "maps:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "gbp",
      "name": "Google-Unternehmensprofil",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Google-Unternehmensprofil",
          "price": 149,
          "features": [],
          "cost": null,
          "id": "gbp:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "faq",
      "name": "FAQ-Bereich",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "FAQ-Bereich",
          "price": 99,
          "features": [],
          "cost": null,
          "id": "faq:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "team",
      "name": "Teamseite allgemein",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Teamseite allgemein",
          "price": 149,
          "features": [],
          "cost": null,
          "id": "team:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Nur Webdesign Kompakt laut Angebotsmappe.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "team-upgrade",
      "name": "Teamseite-Upgrade Einzelprofile",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Teamseite-Upgrade Einzelprofile",
          "price": 149,
          "features": [],
          "cost": null,
          "id": "team-upgrade:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Nur Webdesign Plus; bis zu 5 Einzelprofile.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "team-profile",
      "name": "Weiteres Mitarbeiterprofil",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Mengenpreis",
      "packages": [
        {
          "name": "Weiteres Mitarbeiterprofil",
          "price": 29,
          "features": [],
          "cost": null,
          "id": "team-profile:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Je weiteres Profil bei Teamseiten-Upgrade.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "blog-setup",
      "name": "Blogeinrichtung inkl. bis zu 3 Artikeln",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Blogeinrichtung inkl. bis zu 3 Artikeln",
          "price": 199,
          "features": [],
          "cost": null,
          "id": "blog-setup:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Bei Webdesign Plus/Premium ist Blogbereich bereits enthalten.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "blog-extra",
      "name": "Zusätzlicher Blogartikel",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Mengenpreis",
      "packages": [
        {
          "name": "Zusätzlicher Blogartikel",
          "price": 39,
          "features": [],
          "cost": null,
          "id": "blog-extra:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Für Plus/Premium zusätzlich zu enthaltenen Artikeln.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "languages",
      "name": "Mehrsprachigkeit",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Mehrsprachigkeit",
          "price": null,
          "features": [],
          "cost": null,
          "id": "languages:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "maintenance",
      "name": "Einmalige Wartung",
      "category": "Zusatzleistungen",
      "cycle": "Einmalig",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Einmalige Wartung",
          "price": 99,
          "features": [],
          "cost": null,
          "id": "maintenance:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "Nicht zusätzlich während enthaltener Wartung.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "maintenance-year",
      "name": "Jahreswartung",
      "category": "Zusatzleistungen",
      "cycle": "Jährlich",
      "type": "Festpreis",
      "packages": [
        {
          "name": "Jahreswartung",
          "price": 299,
          "features": [],
          "cost": null,
          "id": "maintenance-year:package:0"
        }
      ],
      "source": "Angebote-Gesamt.pdf",
      "status": "confirmed",
      "main": false,
      "description": "",
      "dependency": "4 Wartungen pro Jahr; Webdesign enthält erstes Jahr.",
      "website": true,
      "calculator": true,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-21",
      "name": "Corporate Design",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-21:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-22",
      "name": "Logoentwicklung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-22:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-23",
      "name": "Sloganentwicklung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-23:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-24",
      "name": "Namensfindung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-24:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-25",
      "name": "Grafikdesign",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-25:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-26",
      "name": "Illustrationen & Infografiken",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-26:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-27",
      "name": "Messestandgestaltung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-27:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-28",
      "name": "Kampagnenkonzeption",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-28:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-29",
      "name": "Visitenkarten",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-29:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-30",
      "name": "Briefpapier & Geschäftsausstattung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-30:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-31",
      "name": "Flyer & Folder",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-31:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-32",
      "name": "Plakate",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-32:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-33",
      "name": "Broschüren & Kataloge",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-33:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-34",
      "name": "Magazine & Editorial Design",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-34:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-35",
      "name": "Druckabwicklung",
      "category": "Design & Print",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-35:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-36",
      "name": "Unternehmensfotografie",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-36:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-37",
      "name": "Produktfotografie",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-37:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-38",
      "name": "Bildbearbeitung",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-38:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-39",
      "name": "Imagefilm",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-39:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-40",
      "name": "Produktfilm",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-40:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-41",
      "name": "360°-Rundgänge",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-41:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-42",
      "name": "Drohnenaufnahmen",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-42:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-43",
      "name": "Animation & Motion Design",
      "category": "Foto & Video",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-43:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-44",
      "name": "Onlineshop-Entwicklung",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-44:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-45",
      "name": "Marktplatz-Entwicklung",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-45:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-46",
      "name": "B2B-Portale",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-46:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-47",
      "name": "UI/UX-Entwicklung",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-47:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-48",
      "name": "Individuelle Webanwendungen",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-48:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-49",
      "name": "Add-on- & Theme-Entwicklung",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-49:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-50",
      "name": "CS-Cart-Konfiguration",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-50:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-51",
      "name": "CS-Cart-Lizenzen",
      "category": "Web & Entwicklung",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-51:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-52",
      "name": "KI-Workflows",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-52:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-53",
      "name": "CRM-Automatisierung",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-53:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-54",
      "name": "Systemintegration",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-54:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-55",
      "name": "Performance-Optimierung",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-55:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-56",
      "name": "Performance-Audit",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-56:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-57",
      "name": "Load Testing",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-57:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-58",
      "name": "Code-Überprüfung",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-58:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-59",
      "name": "Server-Wartung",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-59:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-60",
      "name": "Cloud-Hosting",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-60:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-61",
      "name": "Upgrades & Wartung",
      "category": "Technik & Automation",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-61:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-62",
      "name": "Technisches SEO",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-62:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-63",
      "name": "Local SEO",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-63:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-64",
      "name": "Tracking & Analyse",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-64:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-65",
      "name": "Community-Management",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-65:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    },
    {
      "id": "open-66",
      "name": "Newsletter-Management",
      "category": "Marketing",
      "cycle": "Einmalig",
      "type": "Auf Anfrage",
      "packages": [
        {
          "name": "Individuell",
          "price": null,
          "features": [],
          "cost": null,
          "id": "open-66:package:0"
        }
      ],
      "source": "Bisherige Leistungsliste / Website-Archiv; aktuelle Zuordnung prüfen",
      "status": "review",
      "main": false,
      "description": "",
      "dependency": "",
      "website": false,
      "calculator": false,
      "combo": false,
      "volume": false,
      "advance": false,
      "minimumMargin": null,
      "notes": "",
      "favorite": false
    }
  ],
  "discounts": {
    "combination": [
      0,
      4,
      5,
      6,
      7,
      8
    ],
    "seoSocial": 4,
    "volume": [
      0,
      2,
      4
    ],
    "halfYear": 10,
    "year": 20,
    "packageBookingApproved": true,
    "approved": false
  },
  "offers": [],
  "notes": "Preise netto, EUR. Paketbuchungsrabatt 0–8 % vorgesehen; weitere SEO-/Social-, Mengen- und Vorauszahlungsrabatte bleiben separat freigabepflichtig."
}</script><script>
'use strict';const $=s=>document.querySelector(s), seed=JSON.parse($('#seed').textContent), clone=o=>JSON.parse(JSON.stringify(o)), key='creaid-pricing-v1', fmt=n=>n===null||n===''||!Number.isFinite(Number(n))?'Offen':Number(n).toLocaleString('de-DE',{style:'currency',currency:'EUR'}), esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])), num=v=>v===''?null:Number(v), uid=()=>globalThis.crypto?.randomUUID?.()||'new-'+Date.now()+'-'+Math.random().toString(36).slice(2);const server=globalThis.CREAID_SERVER||null;let revision=server?.revision||0;let store=server?.state; if(!server){try{store=JSON.parse(localStorage.getItem(key))}catch{}}let data=store?.draft||clone(seed), history=store?.history||[], page='catalog', selected='web', query='', cat='Alle', filter='all', dirty=false;const displayModes={inherit:'Automatisch aus Paketpreis',from:'Ab-Preis',request:'Auf Anfrage'};
const roles={base:'Basispaket',addon:'Zusatzmodul'};
function initPackage(p,legacyServiceType=''){
if(!p.release||typeof p.release!=='object'||Array.isArray(p.release))p.release={};
const oldMode=Object.hasOwn({inherit:1,fixed:1,from:1,quantity:1,request:1},p.release.mode)?p.release.mode:'inherit';
if(!p.billing||typeof p.billing!=='object'||Array.isArray(p.billing)){
 const unitMode=legacyServiceType==='Mengenpreis'||oldMode==='quantity';
 const inferredUnit=typeof p.release.unit==='string'&&p.release.unit.trim()?p.release.unit.trim():(/artikel/i.test(p.name||'')?'Artikel':'');
 p.billing={mode:unitMode?'unit':'flat',unit:inferredUnit,quantity:null};
}
if(!['flat','unit'].includes(p.billing.mode))p.billing.mode=legacyServiceType==='Mengenpreis'||oldMode==='quantity'?'unit':'flat';
if(oldMode==='quantity'&&p.billing.mode==='flat')p.billing.mode='unit';
if(typeof p.billing.unit!=='string')p.billing.unit='';
if(!p.billing.unit.trim()&&typeof p.release.unit==='string'&&p.release.unit.trim())p.billing.unit=p.release.unit.trim();
if(!Object.hasOwn(p.billing,'quantity'))p.billing.quantity=null;
if(p.billing.quantity!==null&&(!Number.isInteger(p.billing.quantity)||p.billing.quantity<1||p.billing.quantity>100000))p.billing.quantity=null;
if(!Object.hasOwn(p.release,'min'))p.release.min=1;
if(!Object.hasOwn(p.release,'max'))p.release.max=null;
if(!Object.hasOwn(p.release,'customerQuantity'))p.release.customerQuantity=p.billing.mode==='unit'&&(oldMode==='quantity'||(oldMode==='inherit'&&legacyServiceType==='Mengenpreis'));
p.release.customerQuantity=p.billing.mode==='unit'&&p.release.customerQuantity===true;
if(oldMode==='from'||oldMode==='request')p.release.mode=oldMode;
else p.release.mode='inherit';
if(oldMode==='inherit'&&legacyServiceType==='Auf Anfrage')p.release.mode='request';
if(p.release.showPrice===false)p.release.mode='request';
for(const k of ['website','calculator','recommended'])p.release[k]=p.release[k]===true;
if(!Object.hasOwn({base:1,addon:1},p.release.role))p.release.role='base';
if(typeof p.release.description!=='string')p.release.description='';
for(const k of ['requires','requiresAny','includes','excludes'])p.release[k]=Array.isArray(p.release[k])?[...new Set(p.release[k].filter(x=>typeof x==='string'))]:[];
delete p.release.showPrice;
delete p.release.unit;
return p.release
}
function packageKey(s,p){return JSON.stringify([s.id,p.id])}
function packageRows(d){return d.services.flatMap(s=>s.packages.map(p=>{initPackage(p);return {s,p,key:packageKey(s,p)}}))}
function eligible(s,p,channel){return s.status==='confirmed'&&s[channel]===true&&p.release[channel]===true}
function releaseStatus(s,p){return [eligible(s,p,'website')?'Website':null,eligible(s,p,'calculator')?'Projektplaner':null].filter(Boolean).join(' + ')||'Nicht freigegeben'}
function refreshReleaseStatuses(s){$('#editor').querySelectorAll('details.pkg').forEach((el,i)=>{const state=el.querySelector('.release-state');if(state&&s.packages[i])state.textContent=releaseStatus(s,s.packages[i])})}
function releaseFields(s,p,i){
const r=initPackage(p),opts=packageRows(data).filter(x=>x.key!==packageKey(s,p));
const attr=k=>`data-release="${i}" data-rprop="${k}"`;
const flag=(k,label)=>`<label class="check"><input type="checkbox" ${attr(k)} ${r[k]?'checked':''}>${label}</label>`;
const choice=(k,label,options)=>`<label class="field">${label}<select ${attr(k)}>${Object.entries(options).map(([v,n])=>`<option value="${esc(v)}" ${r[k]===v?'selected':''}>${esc(n)}</option>`).join('')}</select></label>`;
const fieldR=(k,label,type='text')=>`<label class="field">${label}<input type="${type}" ${type==='number'?'min="1" step="1"':''} ${attr(k)} value="${esc(r[k])}"></label>`;
const rel=(k,label)=>`<label class="field">${label}<select multiple size="4" ${attr(k)}>${r[k].filter(v=>!opts.some(x=>x.key===v)).map(v=>`<option value="${esc(v)}" selected>Fehlende Referenz – bitte abwählen</option>`).join('')}${opts.map(x=>`<option value="${esc(x.key)}" ${r[k].includes(x.key)?'selected':''}>${esc(x.s.name+' · '+x.p.name)}</option>`).join('')}</select></label>`;
const unitMode=p.billing.mode==='unit',customerQuantity=unitMode&&r.customerQuantity===true;
return `<details class="release-settings"><summary>Freigabe für dieses Paket <span class="release-state">${releaseStatus(s,p)}</span></summary><div class="release-body"><p class="footnote">Diese Schalter gelten nur für dieses Paket. Es erscheint nur, wenn die Leistung oben für denselben Kanal freigegeben und bestätigt ist. Änderungen bleiben Entwurf bis zur späteren Veröffentlichung.</p><div class="check-grid">${flag('website','Dieses Paket auf Website-Preistafeln anzeigen')}${flag('calculator','Dieses Paket im Kunden-Projektplaner auswählbar machen')}${flag('recommended','Im Kunden-Projektplaner als empfohlen markieren')}<label class="check"><input type="checkbox" ${attr('customerQuantity')} ${customerQuantity?'checked':''} ${unitMode?'':'disabled'}>Kunde darf Menge selbst wählen</label></div><p class="footnote">„Als empfohlen markieren“ fügt nur das Badge „Empfohlen“ hinzu. Das Paket wird dadurch weder automatisch ausgewählt noch freigegeben.</p><div class="fields">${choice('mode','Preisangabe für Kunden',displayModes)}${choice('role','Paketrolle im Kunden-Projektplaner',roles)}</div><p class="footnote">Basispaket = eigenständig auswählbare Paketvariante; Zusatzmodul = ergänzende Option. Die Empfehlung ist davon unabhängig. Automatisch übernimmt den Pauschalpreis oder den Preis je Einheit aus der internen Paketkalkulation. „Ab-Preis“ und „Auf Anfrage“ ändern nur die Darstellung, nicht die Berechnungsgrundlage.</p><div class="release-quantity" ${customerQuantity?'':'hidden'}>${fieldR('min','Mindestmenge','number')}${fieldR('max','Höchstmenge (optional)','number')}</div><p class="footnote">Einheit und interne Vorgabemenge kommen immer aus der Paketkalkulation. Die Mengenfreigabe ist nur bei „Preis pro Einheit“ verfügbar.</p><label class="field">Kundenhinweis zum Paket (optional)<textarea ${attr('description')}>${esc(r.description)}</textarea></label><details class="rules"><summary>Kombinationsregeln</summary><p class="footnote">Mehrfachauswahl mit Strg/Cmd. Zusatzmodule benötigen eine explizite Basis. Basispakete derselben Leistung sind Alternativen, nicht addierbar. Enthaltene Module werden später nicht doppelt berechnet. Ausschlüsse gelten beidseitig.</p>${rel('requires','Setzt diese Pakete voraus (alle)')}${rel('requiresAny','Setzt mindestens eines dieser Pakete voraus (Alternative)')}${rel('includes','Enthält diese Pakete bereits')}${rel('excludes','Nicht kombinierbar mit')}</details></div></details>`
}
function packagePriceLabel(p){const b=p.billing||{mode:'flat',unit:'',quantity:null};if(b.mode!=='unit')return fmt(p.price);const unit=(b.unit||'').trim()||'Einheit';const q=b.quantity;if(Number.isInteger(q)&&q>0&&typeof p.price==='number')return fmt(p.price)+' / '+unit+' · '+fmt(p.price*q)+' gesamt';return fmt(p.price)+' / '+unit}
function billingSummary(p){const b=p.billing||{mode:'flat',unit:'',quantity:null},price=typeof p.price==='number'?p.price:null,cost=typeof p.cost==='number'?p.cost:null;if(b.mode!=='unit'){const profit=price!==null&&cost!==null?'<span>Deckungsbeitrag: <b>'+fmt(price-cost)+'</b></span>':'';return '<span>Pauschalpreis: <b>'+fmt(price)+'</b></span><span>Interne Kosten: <b>'+fmt(cost)+'</b></span>'+profit}const unit=esc((b.unit||'').trim()||'Einheit'),q=b.quantity,quantity=Number.isInteger(q)&&q>0?q:null;if(quantity===null)return '<span>Preis je '+unit+': <b>'+fmt(price)+'</b></span><span>Interne Kosten je '+unit+': <b>'+fmt(cost)+'</b></span><span class="billing-pending">Menge noch offen – Gesamtpreis wird nach Mengeneingabe berechnet.</span>';const total=price===null?null:price*quantity,totalCost=cost===null?null:cost*quantity,profit=total!==null&&totalCost!==null?total-totalCost:null;return '<span>'+quantity+' × '+fmt(price)+' / '+unit+' = <b>'+fmt(total)+'</b></span><span>Interne Kosten: <b>'+fmt(totalCost)+'</b></span>'+(profit!==null?'<span>Deckungsbeitrag: <b>'+fmt(profit)+'</b></span>':'')}
function billingFields(p,i){const b=p.billing,unit=b.mode==='unit',attr=k=>'data-billing="'+i+'" data-bprop="'+k+'"';return '<div class="billing-config"><div class="billing-fields"><label class="field">Abrechnungsmodell<select '+attr('mode')+'><option value="flat" '+(b.mode==='flat'?'selected':'')+'>Pauschalpreis</option><option value="unit" '+(b.mode==='unit'?'selected':'')+'>Preis pro Einheit</option></select></label><label class="field" '+(unit?'':'hidden')+'>Einheit (optional)<input type="text" placeholder="z. B. Artikel, Stück, Stunde, Tag" '+attr('unit')+' value="'+esc(b.unit)+'"></label><label class="field" '+(unit?'':'hidden')+'>Menge (optional)<input type="number" min="1" max="100000" step="1" placeholder="z. B. 8" '+attr('quantity')+' value="'+esc(b.quantity??'')+'"></label></div><div class="billing-summary" id="billing-summary-'+i+'">'+billingSummary(p)+'</div><p class="footnote">Preis und interne Kosten werden je Einheit kalkuliert. Die Einheit kann für den Kundenrechner übernommen werden; ob Kunden selbst eine Menge wählen dürfen, stellst du separat unter „Website & Angebotskonfigurator“ ein.</p></div>'}
function releaseErrors(d){
const rows=packageRows(d),by=new Map(rows.map(x=>[x.key,x])),errors=[];
const add=(x,msg)=>errors.push(x.s.name+' / '+x.p.name+': '+msg);
for(const x of rows){
 const {s,p,key}=x,r=p.release,active=eligible(s,p,'calculator'),web=eligible(s,p,'website');
 if(!active&&!web)continue;
 if(!['inherit','from','request'].includes(r.mode))add(x,'ungültige Kunden-Preisangabe');
 if(r.mode!=='request'&&(typeof p.price!=='number'||!Number.isFinite(p.price)||p.price<0))add(x,'öffentlicher Preis fehlt oder ist ungültig');
 if(r.customerQuantity&&p.billing.mode!=='unit')add(x,'Kundenauswahl der Menge benötigt „Preis pro Einheit“');
 if(r.customerQuantity&&(!Number.isInteger(r.min)||r.min<1||(r.max!==null&&(!Number.isInteger(r.max)||r.max<r.min))))add(x,'Mengenbereich ungültig');
 if(r.customerQuantity&&p.billing.quantity!==null&&(p.billing.quantity<r.min||(r.max!==null&&p.billing.quantity>r.max)))add(x,'interne Vorgabemenge liegt außerhalb des Kunden-Mengenbereichs');
 if(!active)continue;
 if(r.role==='addon'&&![...r.requires,...r.requiresAny].some(k=>by.get(k)?.p.release.role==='base'))add(x,'Zusatzmodul braucht mindestens ein vorausgesetztes Basispaket');
 for(const k of ['requires','requiresAny','includes','excludes'])for(const ref of r[k]){
  const target=by.get(ref);
  if(!target||ref===key)add(x,'ungültige Referenz in '+k);
  else if(!eligible(target.s,target.p,'calculator'))add(x,'referenziertes Paket nicht für Konfigurator freigegeben: '+target.p.name);
  if(k!=='excludes'&&(r.excludes.includes(ref)||target?.p.release.excludes.includes(key)))add(x,'widersprüchliche Kombinationsregel');
  if((k==='requires'||k==='requiresAny')&&r.includes.includes(ref))add(x,'Paket gleichzeitig vorausgesetzt und enthalten')
 }
 const mandatoryGroups=new Set();
 for(const ref of r.requires){const t=by.get(ref);if(t?.p.release.role==='base'){if(mandatoryGroups.has(t.s.id)||(r.role==='base'&&t.s.id===s.id))add(x,'mehrere alternative Basispakete gleichzeitig erforderlich');mandatoryGroups.add(t.s.id)}}
 const walk=(k,stack)=>{if(stack.has(k))return true;const node=by.get(k);if(!node)return false;const next=new Set(stack).add(k);return [...node.p.release.requires,...node.p.release.requiresAny,...node.p.release.includes].some(ref=>walk(ref,next))};
 if(walk(key,new Set()))add(x,'zyklische Abhängigkeit')
}
return [...new Set(errors)]
}
function migrate(d){
if(typeof d.discounts.packageBookingApproved!=='boolean')d.discounts.packageBookingApproved=true;
for(const svc of d.services){
 const legacyType=svc.type||'';
 if(typeof svc.favorite!=='boolean')svc.favorite=!!svc.main;
 const used=new Set();
 for(const [i,p] of svc.packages.entries()){
  if(!p.id||used.has(p.id))p.id=svc.id+':package:'+i;
  while(used.has(p.id))p.id=uid();
  used.add(p.id);
  initPackage(p,legacyType)
 }
 delete svc.type;
 if(svc.id==='web'&&svc.description==='Hostinggebühren zusätzlich; siehe Angebotsmappe S. 7–8.'){svc.description='Hostinggebühren fallen zusätzlich an.';svc.notes=[svc.notes,'Quelle: Angebotsmappe S. 7–8.'].filter(Boolean).join('\n')}
 if(svc.id==='seo'&&svc.description==='Entwurf: 4/8/12 Artikel. Nicht zur öffentlichen Freigabe bestätigt.'){svc.notes=[svc.notes,svc.description].filter(Boolean).join('\n');svc.description=''}
 if(svc.id==='social'&&svc.description==='Entwurf. Keine Anzeigenbudgets, Vor-Ort-Produktion oder Community-Betreuung.'){svc.notes=[svc.notes,'Entwurf – vor Freigabe prüfen.'].filter(Boolean).join('\n');svc.description='Anzeigenbudgets, Vor-Ort-Produktion und Community-Betreuung sind nicht enthalten.'}
}
return d
}
const preMigration=JSON.stringify({draft:data,history});migrate(data);history.forEach(h=>{if(h.data)migrate(h.data)});let savedData=clone(data);if(JSON.stringify({draft:data,history})!==preMigration)dirty=true;function priceChanges(before,after){let out=[];for(const svc of after.services){const prev=before.services.find(x=>x.id===svc.id);for(const p of svc.packages){const old=prev?.packages.find(x=>x.id===p.id);if(old&&old.price!==p.price)out.push({service:svc.name,serviceId:svc.id,package:p.name,packageId:p.id,from:old.price,to:p.price})}}return out}const navs=[['dashboard','Übersicht'],['catalog','Leistungskatalog'],['packages','Pakete & Module'],['discounts','Rabattmanagement'],['offers','Sonderangebote'],['release','Versionen & Backups'],['customerOffers','Kundenangebote'],['quotes','Angebotsverwaltung']];const categories=()=>[...new Set(data.services.map(s=>s.category))].sort();const current=()=>data.services.find(s=>s.id===selected)||data.services[0];function setStatus(s,bad=false){$('#status').textContent=s;$('#status').className='footnote status '+(bad?'bad':'ok')}function mark(){dirty=true;$('#save').textContent='Entwurf speichern •';stats()}function stats(){const active=(page==='catalog'||page==='packages')&&data.services.length?current():null;const rows=[['Leistungen',data.services.length,!!active,'Erfasst'],['Preis hinterlegt',data.services.filter(s=>s.packages.some(p=>p.price!==null)).length,active?.packages.some(p=>p.price!==null),'Preis'],['Prüfung offen',data.services.filter(s=>s.status!=='confirmed').length,active?.status!=='confirmed','Prüfung'],['Im Projektplaner',data.services.filter(s=>s.status==='confirmed'&&s.packages.some(p=>eligible(s,p,'calculator'))).length,active?.packages.some(p=>eligible(active,p,'calculator')),'Projektplaner']];$('#stats').innerHTML=rows.map(([a,b,on,t],i)=>`<div class="stat ${active?(i===2?(on?'pending':'on'):(on?'on':'off')):''}"><small>${a}</small><strong>${b}</strong>${active?`<span class="stat-indicator" title="Ausgewählte Leistung: ${t} ${i===2?(on?'offen':'bestätigt'):(on?'ja':'nein')}" aria-label="Ausgewählte Leistung: ${t} ${i===2?(on?'offen':'bestätigt'):(on?'ja':'nein')}">${i===2?(on?'!':'✓'):(on?'✓':'–')}</span>`:''}</div>`).join('');updateSelection()}
function updateSelection(){const node=$('#selected-status'),s=current();if(!node||!s)return;node.innerHTML=[[s.packages.some(p=>p.price!==null),'Preis hinterlegt','Preis offen'],[s.status==='confirmed','Bestätigt','Prüfung offen'],[s.packages.some(p=>eligible(s,p,'calculator')),'Im Projektplaner','Nicht im Projektplaner']].map(([ok,a,b],i)=>`<span class="${ok?'yes':i===1?'pending':''}">${ok?'✓':i===1?'!':'–'} ${ok?a:b}</span>`).join('');$('#editor').querySelectorAll('details.pkg').forEach((el,i)=>{const p=s.packages[i];if(p){el.querySelector('.pkg-name').textContent=p.name||'Unbenannt';el.querySelector('.pkg-price').textContent=packagePriceLabel(p);const summary=$('#billing-summary-'+i);if(summary)summary.innerHTML=billingSummary(p)}})}
let mobileView='catalog';const openPackages=new Map();function setMobileView(v){mobileView=v;const w=$('.workspace');if(!w)return;w.dataset.mobile=v;document.querySelectorAll('[data-mobile-tab]').forEach(b=>{b.classList.toggle('active',b.dataset.mobileTab===v);b.setAttribute('aria-pressed',String(b.dataset.mobileTab===v))})}
async function persist(){const button=$('#save');button.disabled=true;const before=migrate(clone(data)),changes=priceChanges(savedData,before);const nextHistory=changes.length?[{date:new Date().toISOString(),data:clone(before),changes,kind:"price"},...history]:history;const snapshot=JSON.stringify({draft:before,history:nextHistory});try{if(server){const response=await fetch('?action=save',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':server.csrf},body:JSON.stringify({revision,state:JSON.parse(snapshot)})});const result=await response.json();if(!response.ok)throw Error(result.error||'Serverfehler');revision=result.revision;}else localStorage.setItem(key,snapshot);history=nextHistory;savedData=before;dirty=JSON.stringify({draft:data,history})!==snapshot;button.textContent=dirty?'Entwurf speichern •':'Entwurf speichern';setStatus((server?'Entwurf auf dem Server gespeichert.':'Entwurf lokal gespeichert.')+(changes.length?' · '+changes.length+' Preisänderung(en) dokumentiert.':''));if($('#service-price-history'))$('#service-price-history').innerHTML=priceLog(current()?.id);if(page==='release')release();return true}catch(e){setStatus('Speichern fehlgeschlagen: '+e.message,true);return false}finally{button.disabled=false}}function download(name,obj){let a=document.createElement('a');a.href=URL.createObjectURL(new Blob([JSON.stringify(obj,null,2)],{type:'application/json'}));a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000)}function switchPage(p){if(p==='customerOffers'){if(!server){setStatus('Kundenangebotsseiten sind nur auf dem Server verfügbar.',true);return}if(!dirty||confirm('Ungespeicherte Katalogänderungen verwerfen?'))location.href='customer-offers.php';return}if(p==='quotes'){if(!server){setStatus('Angebotsverwaltung ist nur auf dem Server verfügbar.',true);return}if(!dirty||confirm('Ungespeicherte Katalogänderungen verwerfen?'))location.href='quotes.php';return}page=p;mobileView='catalog';render()}function nav(){ $('#nav').innerHTML=navs.map(([p,n])=>`<button data-nav="${p}" class="${page===p?'active':''}">${n}</button>`).join('');$('#nav').querySelectorAll('button').forEach(b=>b.onclick=()=>switchPage(b.dataset.nav))}function field(label,key,value,type='text'){return `<label class="field">${label}<input data-field="${key}" type="${type}" ${type==='number'?'min="0" step="0.01"':''} value="${esc(value)}"></label>`}function selectField(label,key,value,opts){return `<label class="field">${label}<select data-field="${key}">${opts.map(o=>`<option ${o===value?'selected':''}>${esc(o)}</option>`).join('')}</select></label>`}function check(label,key,value){return `<label class="check"><input type="checkbox" data-field="${key}" ${value?'checked':''}>${label}</label>`}function textField(label,key,value){return `<label class="field">${label}<textarea data-field="${key}">${esc(value)}</textarea></label>`}function render(){document.body.classList.toggle('catalog-mode',page==='catalog'||page==='packages');nav();stats();$('#heading').innerHTML=esc(navs.find(x=>x[0]===page)[1])+'<span class="dot">.</span>';$('#sub').textContent=({dashboard:'Ihr kaufmännischer Überblick.',catalog:'Leistungen suchen, bearbeiten und ergänzen.',packages:'Paketumfang und Zusatzmodule verwalten.',discounts:'Preisvorteile zentral einstellen.',offers:'Zeitlich begrenzte Aktionen vorbereiten.',release:'Backups verwalten, Versionen wiederherstellen sowie Daten importieren und exportieren.'})[page];if(page==='catalog'||page==='packages')catalog();else if(page==='discounts')discounts();else if(page==='release')release();else if(page==='offers')offers();else dashboard()}
function dashboard(){$('#content').innerHTML=`<div class="summary"><section class="panel"><h2>Offene Entscheidungen</h2><p>SEO- und Social-Media-Preise bestätigen; bestehende Website-Preise abgleichen.</p><p>Rabattstaffel und Mindestmargen prüfen. Ads-Plattformumfang verbindlich definieren.</p><button class="primary" id="openReview">Offene Leistungen anzeigen</button></section><section class="panel"><h2>Zentrale Datenquelle</h2><p>Interner Katalog → geprüfte öffentliche JSON-Datei → Website und Angebotsrechner.</p><p class="muted">Entwürfe, Kosten, Mindestmargen und Notizen werden nicht im öffentlichen Export ausgegeben.</p><button id="openRelease">Zur Freigabe</button></section></div>`;$('#openReview').onclick=()=>{filter='review';switchPage('catalog')};$('#openRelease').onclick=()=>switchPage('release')}
function catalog(){$('#content').innerHTML=`<div class="mobile-switch" aria-label="Arbeitsbereich"><button data-mobile-tab="catalog">Katalog</button><button data-mobile-tab="editor">Bearbeiten</button></div><div class="workspace"><section class="panel"><div class="row"><h2>${page==='packages'?'Pakete & Module':'Leistungskatalog'}</h2><button id="new" class="primary">+ Neu</button></div><div class="toolbar"><input id="search" placeholder="Leistung suchen …" value="${esc(query)}"><select id="category"><option>Alle</option>${categories().map(c=>`<option ${cat===c?'selected':''}>${esc(c)}</option>`).join('')}</select><select id="filter"><option value="all">Alle Status</option><option value="favorites" ${filter==='favorites'?'selected':''}>★ Favoriten</option><option value="review" ${filter==='review'?'selected':''}>Prüfung offen</option><option value="confirmed" ${filter==='confirmed'?'selected':''}>Bestätigt</option></select></div><div class="list" id="list"></div></section><section class="panel" id="editor"></section></div>`;document.querySelectorAll('[data-mobile-tab]').forEach(b=>b.onclick=()=>setMobileView(b.dataset.mobileTab));setMobileView(mobileView);$('#search').oninput=e=>{query=e.target.value;list()};$('#category').onchange=e=>{cat=e.target.value;list()};$('#filter').onchange=e=>{filter=e.target.value;list()};$('#new').onclick=()=>{let s={id:uid(),name:'Neue Leistung',category:cat==='Alle'?'Marketing':cat,cycle:'Einmalig',packages:[{name:'Individuell',price:null,features:[],cost:null,release:{mode:'request'}}],source:'Manueller Eintrag',status:'review',main:false,description:'',dependency:'',website:false,calculator:false,combo:false,volume:false,advance:false,minimumMargin:null,notes:''};migrate({services:[s]});data.services.push(s);selected=s.id;cat='Alle';query='';filter='all';mobileView='editor';mark();catalog()};list();editor();stats()}
function list(){const oldScroll=$('#list').scrollTop;let rows=data.services.filter(s=>(cat==='Alle'||s.category===cat)&&(filter==='all'||(filter==='favorites'?s.favorite:s.status===filter))&&(s.name+' '+s.id).toLowerCase().includes(query.toLowerCase())&&(page!=='packages'||s.category==='Zusatzleistungen'||s.packages.length>1));rows.sort((a,b)=>Number(!!b.favorite)-Number(!!a.favorite));$('#list').innerHTML=rows.length?rows.map(s=>{let ps=s.packages.map(p=>p.price).filter(p=>p!==null),unitLabels=[...new Set(s.packages.filter(p=>p.billing?.mode==='unit').map(p=>(p.billing.unit||'').trim()||'Einheit'))],unitSuffix=s.packages.length&&s.packages.every(p=>p.billing?.mode==='unit')&&unitLabels.length===1?' / '+unitLabels[0]:'';return `<button class="entry ${selected===s.id?'active':''}" data-id="${esc(s.id)}"><div><b>${s.favorite?'<span class="favorite-star" aria-label="Favorit">★ </span>':''}${esc(s.name)}</b><small>${esc(s.category)} · ${esc(s.cycle)}</small></div><div class="price">${ps.length?fmt(Math.min(...ps))+unitSuffix+(ps.length>1?' – '+fmt(Math.max(...ps))+unitSuffix:''):'Auf Anfrage'}<small class="${s.status==='review'?'flag':''}">${s.status==='review'?'Prüfung offen':'Bestätigt'}</small></div></button>`}).join(''):'<div class="empty">Keine passenden Leistungen.</div>';$('#list').scrollTop=oldScroll;$('#list').querySelectorAll('button').forEach(b=>b.onclick=()=>{selected=b.dataset.id;const scroll=$('#list').scrollTop;list();$('#list').scrollTop=scroll;editor();$('#editor').scrollTop=0;stats();setMobileView('editor')})}
const undoEntries=new Set();function clearUndo(){for(const e of undoEntries){clearTimeout(e.timer);e.toast.remove()}undoEntries.clear()}
function removeWithUndo(array,index,label,refresh){const item=array[index];if(!item||!confirm('„'+label+'“ wirklich entfernen?'))return;array.splice(index,1);refresh(false);const toast=document.createElement('div');toast.className='undo-toast';toast.setAttribute('role','status');const message=document.createElement('span');message.textContent=label+' entfernt.';const button=document.createElement('button');button.textContent='Rückgängig';toast.append(message,button);document.body.append(toast);const entry={toast,timer:null};undoEntries.add(entry);function close(){clearTimeout(entry.timer);undoEntries.delete(entry);toast.remove();[...undoEntries].forEach((e,i)=>e.toast.style.bottom=(20+i*65)+'px')}entry.timer=setTimeout(close,10000);button.onclick=()=>{if(!array.includes(item)){array.splice(Math.min(index,array.length),0,item);refresh(true)}close()};[...undoEntries].forEach((e,i)=>e.toast.style.bottom=(20+i*65)+'px')}
function editor(){let s=current();if(s)s.packages.forEach(p=>initPackage(p));if(!s){$('#editor').textContent='Keine Leistung vorhanden.';return}$('#editor').innerHTML=`<div class="editor-head"><div class="eyebrow">Leistung bearbeiten</div><h2>${esc(s.name)}</h2><span class="pill" title="Interne Quelle">${esc(s.source)}</span><div class="selection-status" id="selected-status"></div></div><div class="section">${field('Leistungsname','name',s.name)}<div class="id-line"><span>Feste Leistungs-ID: <code>${esc(s.id)}</code></span><button type="button" id="favorite" class="favorite-toggle ${s.favorite?'is-favorite':''}" aria-pressed="${!!s.favorite}">${s.favorite?'★ Favorit':'☆ Favorit'}</button></div><div class="fields">${field('Kategorie','category',s.category)}${selectField('Abrechnung','cycle',s.cycle,['Einmalig','Monatlich','Jährlich'])}${selectField('Preisstatus','status',s.status,['review','confirmed'])}</div>${textField('Zusätzliche Leistungshinweise (optional)','description',s.description)}<p class="footnote public-help">Nur bei Bedarf ausfüllen, z. B. Zusatzkosten oder Ausschlüsse. Wird nach Freigabe öffentlich exportiert; vertrauliche Hinweise gehören in die internen Notizen.</p></div><div class="section"><h3>Freigabe der gesamten Leistung & Rabattregeln</h3><p class="footnote">Die ersten beiden Schalter gelten für die gesamte Leistung. Ein einzelnes Paket wird erst sichtbar, wenn es zusätzlich unten in seiner eigenen Paketfreigabe aktiviert und die Leistung bestätigt ist.</p><div class="check-grid">${check('Diese Leistung für Website-Preistafeln freigeben','website',s.website)}${check('Diese Leistung im Kunden-Projektplaner freigeben','calculator',s.calculator)}${check('Als Hauptleistung für Paketbuchungen berücksichtigen','main',s.main)}${check('Kombinationsrabatt zulassen','combo',s.combo)}${check('Mengenrabatt zulassen','volume',s.volume)}${check('Vorauszahlungsrabatt zulassen','advance',s.advance)}</div>${textField('Interne Abhängigkeitshinweise (Freitext)','dependency',s.dependency)}<p class="footnote">Verbindliche Kombinationsregeln werden je Paket gepflegt.</p></div><div class="section"><div class="row"><h3>Pakete / Preise netto</h3><button id="addPkg">+ Paket</button></div>${s.packages.map((p,i)=>`<details class="pkg" data-package="${i}" ${openPackages.has(s.id)?(openPackages.get(s.id).has(i)?'open':''):''}><summary><span class="pkg-name">${esc(p.name)}</span><span class="pkg-price">${fmt(p.price)}</span></summary><div class="pkg-body"><div class="row pkg-meta"><small class="muted">Paket-ID: <code>${esc(p.id)}</code></small><button data-remove="${i}" ${s.packages.length===1?'disabled':''}>Entfernen</button></div><div class="package-fields"><label class="field">Paketname<input data-pkg="${i}" data-prop="name" value="${esc(p.name)}"></label><label class="field">${p.billing.mode==='unit'?'Preis je Einheit (€ netto)':'Pauschalpreis (€ netto)'}<input data-pkg="${i}" data-prop="price" type="number" min="0" step="0.01" value="${esc(p.price)}"></label><label class="field">${p.billing.mode==='unit'?'Interne Kosten je Einheit (€ netto)':'Interne Kosten (€ netto)'}<input data-pkg="${i}" data-prop="cost" type="number" min="0" step="0.01" value="${esc(p.cost)}"></label></div>${billingFields(p,i)}<label class="field">Leistungsumfang (eine Leistung pro Zeile)<textarea data-pkg="${i}" data-prop="features">${esc(p.features.join('\n'))}</textarea></label>${releaseFields(s,p,i)}</div></details>`).join('')}</div><div class="section"><h3>Preishistorie</h3><div id="service-price-history">${priceLog(s.id)}</div></div><div class="section"><h3>Nur intern</h3><div class="compact-number">${field('Mindestmarge (%)','minimumMargin',s.minimumMargin,'number')}</div>${textField('Interne Notizen','notes',s.notes)}<div class="editor-footer"><button id="delete">Leistung entfernen</button>${page==='catalog'&&server?'<div class="live-publish-actions"><span id="live-status" class="live-status" title="Status der gesamten öffentlichen Preisversion">Live-Status wird geladen …</span><button type="button" class="primary" id="live-publish">Freigaben live veröffentlichen</button><button type="button" id="live-unpublish" hidden>Deaktivieren</button></div>':''}</div></div>`;updateSelection();$('#favorite').onclick=()=>{s.favorite=!s.favorite;mark();list();const b=$('#favorite');b.textContent=s.favorite?'★ Favorit':'☆ Favorit';b.classList.toggle('is-favorite',s.favorite);b.setAttribute('aria-pressed',String(s.favorite))};$('#editor').querySelectorAll('details.pkg').forEach(el=>el.addEventListener('toggle',()=>{if(!el.isConnected)return;openPackages.set(s.id,new Set([...$('#editor').querySelectorAll('details.pkg[open]')].map(x=>Number(x.dataset.package))))}));$('#editor').querySelectorAll('[data-field]').forEach(el=>{el.oninput=()=>{let k=el.dataset.field;s[k]=el.type==='checkbox'?el.checked:el.type==='number'?num(el.value):el.value;if(k==='cycle'&&s.cycle!=='Monatlich')s.advance=false;if(k==='name')$('#editor .editor-head h2').textContent=s.name;if(k==='website'||k==='calculator'||k==='status')refreshReleaseStatuses(s);mark();list()};el.onchange=()=>{if(['cycle','type','status'].includes(el.dataset.field))editor()}});$('#editor').querySelectorAll('[data-pkg]').forEach(el=>el.oninput=()=>{let i=Number(el.dataset.pkg),p=s.packages[i],k=el.dataset.prop;p[k]=k==='features'?el.value.split('\n'):k==='price'||k==='cost'?num(el.value):el.value;mark();list();const summary=$('#billing-summary-'+i);if(summary)summary.innerHTML=billingSummary(p);updateSelection()});$('#editor').querySelectorAll('[data-billing]').forEach(el=>{const update=()=>{const i=Number(el.dataset.billing),p=s.packages[i],k=el.dataset.bprop;p.billing[k]=k==='quantity'?num(el.value):el.value;mark();if(k==='mode'){const y=$('#editor').scrollTop;openPackages.set(s.id,new Set([...$('#editor').querySelectorAll('details.pkg[open]')].map(x=>Number(x.dataset.package))));editor();$('#editor').scrollTop=y}else{const summary=$('#billing-summary-'+i);if(summary)summary.innerHTML=billingSummary(p);updateSelection();list()}};if(el.tagName==='SELECT')el.onchange=update;else el.oninput=update});$('#editor').querySelectorAll('[data-release]').forEach(el=>{const update=()=>{const p=s.packages[Number(el.dataset.release)],r=p.release,k=el.dataset.rprop;r[k]=el.multiple?[...el.selectedOptions].map(o=>o.value):el.type==='checkbox'?el.checked:el.type==='number'?num(el.value):el.value;const box=el.closest('.release-settings');box.querySelector('.release-state').textContent=releaseStatus(s,p);if(k==='customerQuantity')box.querySelector('.release-quantity').hidden=!(p.billing.mode==='unit'&&r.customerQuantity===true);mark()};if(el.tagName==='SELECT'||el.type==='checkbox')el.onchange=update;else el.oninput=update});$('#addPkg').onclick=()=>{const p={id:uid(),name:'Neues Paket',price:null,features:[],cost:null};initPackage(p);s.packages.push(p);openPackages.set(s.id,new Set([s.packages.length-1]));mark();editor()};$('#editor').querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>{const i=Number(b.dataset.remove);if(s.packages.length<=1)return;removeWithUndo(s.packages,i,s.packages[i].name,()=>{openPackages.delete(s.id);mark();if(page==='catalog'||page==='packages'){editor();list()}})});$('#delete').onclick=()=>{removeWithUndo(data.services,data.services.indexOf(s),s.name,restored=>{if(restored)selected=s.id;else if(selected===s.id)selected=data.services[0]?.id;mark();if(page==='catalog'||page==='packages')catalog()})};initLivePublication()}
function initLivePublication(){
if(!server||page!=='catalog')return;
const status=$('#live-status'),publish=$('#live-publish'),unpublish=$('#live-unpublish');
if(!status||!publish||!unpublish)return;
const api=async(action,body)=>{
 const res=await fetch('catalog.php?action='+action,{method:body?'POST':'GET',credentials:'same-origin',headers:{'X-CSRF-Token':server.csrf,...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});
 const result=await res.json();if(!res.ok)throw Error(result.error||'Serverfehler');return result
};
const show=result=>{
 status.textContent=result.active?'Live: '+result.packageCount+' Paket(e) · Version '+result.version+(result.revision!==revision?' · neuerer Entwurf vorhanden':''):'Noch nicht veröffentlicht.';
 publish.disabled=!!validate(data).length;
 unpublish.hidden=!result.active;unpublish.disabled=!result.active;
};
publish.disabled=true;unpublish.hidden=true;unpublish.disabled=true;
api('status').then(show).catch(e=>{status.textContent='Status nicht abrufbar: '+e.message;publish.disabled=true});
const run=async(action)=>{
 if(dirty){setStatus('Bitte zuerst den Entwurf speichern und anschließend veröffentlichen.',true);return}
 if(action==='publish'&&validate(data).length){setStatus('Bitte zunächst die Datenvalidierung korrigieren.',true);return}
 if(!confirm(action==='publish'?'Die gespeicherten Freigaben jetzt öffentlich verfügbar machen?':'Öffentlichen Katalog deaktivieren?'))return;
 publish.disabled=true;unpublish.disabled=true;
 try{const result=await api(action,{revision});show(result);setStatus(action==='publish'?'Katalog veröffentlicht.':'Veröffentlichung deaktiviert.')}
 catch(e){setStatus(e.message,true);api('status').then(show).catch(()=>{})}
};
publish.onclick=()=>run('publish');unpublish.onclick=()=>run('unpublish');
}
function discounts(){let d=data.discounts;$('#content').innerHTML=`<div class="summary"><section class="panel"><h2>Kombinationsrabatte</h2>${d.combination.map((v,i)=>`<label class="row">${i+1} Hauptleistung(en)<span><input data-arr="combination" data-i="${i}" type="number" min="0" max="8" step="0.1" value="${esc(v)}"> %</span></label>`).join('')}<div class="section"><h3>Paketbuchungsrabatt</h3>${check('Paketbuchungsrabatt freigeben','packageBookingApproved',d.packageBookingApproved)}<p class="footnote">Die Staffel gilt nur für ausgewählte Hauptleistungen, bei denen „Kombinationsrabatt zulassen“ aktiviert ist. Zusatzmodule bleiben ausgenommen.</p></div><div class="section"><h3>SEO + Social Media</h3>${field('Zusätzlicher Rabatt auf beide Leistungen (%)','seoSocial',d.seoSocial,'number')}</div><div class="section"><h3>Mengenbonus je Content-Leistung</h3>${d.volume.map((v,i)=>`<label class="row">${(i+1)*4} Artikel / Posts<span><input data-arr="volume" data-i="${i}" type="number" min="0" max="100" step="0.1" value="${esc(v)}"> %</span></label>`).join('')}</div></section><section class="panel"><h2>Vorauszahlung</h2>${field('6 Monate (%)','halfYear',d.halfYear,'number')}${field('12 Monate (%)','year',d.year,'number')}<div class="section"><div class="eyebrow">Maximaler Gesamtrabatt bei vollständiger Freigabe</div><h2 id="maxDiscount"></h2><p class="muted">Die Gesamtzahl berücksichtigt auch weitere Rabattregeln, die derzeit noch nicht freigegeben sind. Zusatzmodule und externes Werbebudget bleiben unberührt.</p><p class="footnote">SEO-/Social-Bonus, Mengenbonus und Vorauszahlungsrabatt sind hier als Entwurf hinterlegt, aber noch nicht mit dem öffentlichen Rechner verbunden. Sie bleiben deshalb bis zu einer separaten Umsetzung und Freigabe deaktiviert.</p></div></section></div>`;function max(){let x=100*(1-(1-(Math.max(...d.combination)+d.seoSocial+Math.max(...d.volume))/100)*(1-d.year/100));$('#maxDiscount').textContent=Number.isFinite(x)?x.toLocaleString('de-DE',{maximumFractionDigits:2})+' %':'Ungültig'}$('#content').querySelectorAll('[data-arr],[data-field]').forEach(el=>el.oninput=()=>{if(el.dataset.arr)d[el.dataset.arr][Number(el.dataset.i)]=num(el.value);else d[el.dataset.field]=el.type==='checkbox'?el.checked:num(el.value);mark();max()});max()}
function offers(){$('#content').innerHTML=`<section class="panel wide"><div class="row"><h2>Aktionsentwürfe</h2><button class="primary" id="newOffer">+ Aktion</button></div><p class="muted">Interne Planung: Aktionen gelten nicht automatisch im öffentlichen Rechner. Beispiel: Januar-Aktion, 01.–31.01., 10 % auf Webdesign Kompakt, nicht mit anderen Rabatten kombinierbar. Preisnachlass bei Angebotserstellung manuell prüfen und anwenden. Keine öffentlichen Gutscheincodes.</p>${data.offers.map((o,i)=>`<div class="pkg"><label class="field">Name<input data-offer="${i}" data-prop="name" value="${esc(o.name)}"></label><div class="fields offer-dates"><label class="field">Beginn<input type="date" data-offer="${i}" data-prop="from" value="${esc(o.from)}"></label><label class="field">Ende<input type="date" data-offer="${i}" data-prop="to" value="${esc(o.to)}"></label></div><label class="field">Konditionen / interne Notiz<textarea data-offer="${i}" data-prop="note">${esc(o.note)}</textarea></label><button data-del-offer="${i}">Entfernen</button></div>`).join('')||'<p class="empty">Keine Aktionen angelegt.</p>'}</section>`;$('#newOffer').onclick=()=>{data.offers.push({name:'Neue Aktion',from:'',to:'',note:''});mark();offers()};$('#content').querySelectorAll('[data-offer]').forEach(el=>el.oninput=()=>{data.offers[Number(el.dataset.offer)][el.dataset.prop]=el.value;mark()});$('#content').querySelectorAll('[data-del-offer]').forEach(b=>b.onclick=()=>{const i=Number(b.dataset.delOffer);removeWithUndo(data.offers,i,data.offers[i].name,()=>{mark();if(page==='offers')offers()})})}
function validate(d){let errs=[],ids=new Set();const validPrice=v=>typeof v==='number'&&Number.isFinite(v)&&v>=0;for(let s of d.services){if(!s.id||ids.has(s.id))errs.push('Doppelte oder fehlende Leistungs-ID');ids.add(s.id);if(!s.name.trim()||!s.category.trim())errs.push('Name oder Kategorie fehlt');if(!s.packages.length)errs.push(s.name+': kein Paket');let pids=new Set();for(let p of s.packages){if(!p.id||pids.has(p.id))errs.push(s.name+': doppelte oder fehlende Paket-ID');pids.add(p.id);if(!p.name.trim())errs.push(s.name+': Paketname fehlt');if(p.price!==null&&!validPrice(p.price))errs.push(s.name+': ungültiger Preis');if(p.cost!==null&&!validPrice(p.cost))errs.push(s.name+': ungültige Kosten');if(!p.billing||!['flat','unit'].includes(p.billing.mode))errs.push(s.name+': ungültiges Abrechnungsmodell');if(p.billing&&((typeof p.billing.unit!=='string')||p.billing.unit.length>120||(p.billing.quantity!==null&&(!Number.isInteger(p.billing.quantity)||p.billing.quantity<1||p.billing.quantity>100000))))errs.push(s.name+': Einheit oder Menge ungültig');}if(s.minimumMargin!==null&&(!validPrice(s.minimumMargin)||s.minimumMargin>100))errs.push(s.name+': ungültige Mindestmarge');if(s.advance&&s.cycle!=='Monatlich')errs.push(s.name+': Vorauszahlung nur bei monatlichen Leistungen');}let r=d.discounts;if(typeof r.packageBookingApproved!=='boolean')errs.push('Paketbuchungsfreigabe fehlt.');if(r.packageBookingApproved&&Math.max(...r.combination)>8)errs.push('Paketbuchungsrabatt darf höchstens 8 % betragen.');let arr=[...r.combination,...r.volume,r.seoSocial,r.halfYear,r.year];if(arr.some(v=>!validPrice(v)||v>100))errs.push('Rabatte müssen zwischen 0 und 100 % liegen.');if(r.combination.length!==6||r.volume.length!==3||r.combination[0]!==0||r.combination.some((v,i)=>i>0&&v<r.combination[i-1])||r.volume.some((v,i)=>i>0&&v<r.volume[i-1])||r.halfYear>r.year||Math.max(...r.combination)+r.seoSocial+Math.max(...r.volume)>=100)errs.push('Rabattstaffel ist widersprüchlich.');return [...new Set([...errs,...releaseErrors(d)])]}
function publicData(d){
return {schemaVersion:3,version:new Date().toISOString(),currency:'EUR',net:true,
 services:d.services.filter(s=>s.packages.some(p=>eligible(s,p,'website')||eligible(s,p,'calculator'))).map(s=>({
  id:s.id,name:s.name,category:s.category,cycle:s.cycle,description:s.description,
  packages:s.packages.filter(p=>eligible(s,p,'website')||eligible(s,p,'calculator')).map(p=>{
   const r=p.release,b=p.billing,calculator=eligible(s,p,'calculator');
   const priceMode=r.mode==='request'||r.showPrice===false?'request':r.mode==='from'?'from':b.mode==='unit'?'quantity':'fixed';
   const customerQuantity=b.mode==='unit'&&r.customerQuantity===true;
   return {id:p.id,name:p.name,price:priceMode==='request'?null:p.price,priceMode,billingMode:b.mode,showPrice:priceMode!=='request'&&p.price!==null,features:p.features,description:r.description,website:eligible(s,p,'website'),calculator,role:calculator?r.role:null,selectionGroup:calculator&&r.role==='base'?s.id:null,recommended:r.recommended,quantity:b.mode==='unit'?{unit:b.unit||'',min:customerQuantity?r.min:1,max:customerQuantity?r.max:null,defaultQuantity:b.quantity||1,customerSelectable:customerQuantity}:null,...(calculator?{requires:r.requires.map(x=>JSON.parse(x)),requiresAny:r.requiresAny.map(x=>JSON.parse(x)),includes:r.includes.map(x=>JSON.parse(x)),excludes:r.excludes.map(x=>JSON.parse(x))}:{})}
  }),website:s.packages.some(p=>eligible(s,p,'website')),calculator:s.packages.some(p=>eligible(s,p,'calculator')),main:s.main,combo:!!d.discounts.packageBookingApproved&&s.combo,volume:!!d.discounts.approved&&s.volume,advance:!!d.discounts.approved&&s.advance
 })),discounts:{
  packageBooking:d.discounts.packageBookingApproved?{combination:d.discounts.combination}:null,
  additional:d.discounts.approved?{seoSocial:d.discounts.seoSocial,volume:d.discounts.volume,halfYear:d.discounts.halfYear,year:d.discounts.year}:null
 }}
}
function priceLog(id){const rows=history.flatMap(h=>(h.changes||[]).filter(x=>!id||x.serviceId===id).map(x=>({...x,date:h.date})));return rows.length?`<div class="price-log">${rows.map(x=>`<div class="price-log-row"><span><b>${esc(x.service)} · ${esc(x.package)}</b><small>${esc(new Date(x.date).toLocaleString('de-DE'))}</small></span><span class="price-log-values">${esc(fmt(x.from))} → <b>${esc(fmt(x.to))}</b></span></div>`).join('')}</div>`:'<p class="muted footnote">Noch keine gespeicherten Preisänderungen. Die Historie beginnt mit dieser Version.</p>'}function release(){let errs=validate(data),rows=packageRows(data),websiteCount=rows.filter(x=>eligible(x.s,x.p,'website')).length,calcCount=rows.filter(x=>eligible(x.s,x.p,'calculator')).length,open=data.services.filter(s=>s.status!=='confirmed').length;$('#content').innerHTML=`<div class="summary"><section class="panel"><h2>Export & Sicherung</h2><p>${data.services.length} Leistungen · ${open} nicht bestätigte Leistungen werden im öffentlichen Export ausgelassen.</p><p><b>${websiteCount}</b> Website-Pakete · <b>${calcCount}</b> Projektplaner-Pakete</p><p class="footnote">Neue Paketfreigaben sind aus Sicherheitsgründen standardmäßig ausgeschaltet. Ein leerer Export bedeutet, dass noch keine Pakete freigegeben sind. Bestehende Leistungsfreigaben und Preise bleiben unverändert.</p><p class="muted">Paketbuchungsrabatt: ${data.discounts.packageBookingApproved?'freigegeben (bis 8 %)':'nicht freigegeben'}. Weitere Rabattregeln: ${data.discounts.approved?'freigegeben':'nicht freigegeben'}.</p>${errs.length?'<p class="warning">Validierung fehlgeschlagen:</p>'+errs.map(e=>`<div>${esc(e)}</div>`).join(''):'<p class="status ok">Formale Datenvalidierung bestanden.</p>'}<div class="section actions"><button class="primary" id="pub" ${errs.length?'disabled':''}>Öffentliche pricing.json exportieren</button><button id="private">Internes Backup exportieren</button><button id="import">Backup importieren</button></div><p class="footnote">Die Live-Veröffentlichung erfolgt direkt unten im Leistungskatalog. Hier verwaltest du Exporte, Backups und Versionen.</p></section><section class="panel"><h2>${server?'Gesicherte Versionen':'Lokale Versionen'}</h2><button id="snapshot">Version sichern</button><div class="section"><h3>Automatische Preishistorie</h3>${priceLog()}</div><div class="history">${history.map((h,i)=>`<div class="row"><span>${esc(new Date(h.date).toLocaleString('de-DE'))}<br><small class="muted">${h.data.services.length} Leistungen${h.kind==='price'?' · Preisänderung':''}</small></span><button data-restore="${i}">Wiederherstellen</button></div>`).join('')||'<p class="empty">Noch keine Version gesichert.</p>'}</div></section></div>`;$('#pub').onclick=()=>{if(!validate(data).length){download('pricing.json',publicData(data));setStatus('Öffentliche Preisdaten exportiert (nicht veröffentlicht).')}};$('#private').onclick=()=>download('pricing-intern-backup.json',{draft:data,history});$('#import').onclick=()=>$('#importFile').click();$('#snapshot').onclick=async()=>{history.unshift({date:new Date().toISOString(),data:clone(data)});mark();await persist();release()};$('#content').querySelectorAll('[data-restore]').forEach(b=>b.onclick=()=>{if(confirm('Diese Version als neuen Entwurf übernehmen?')){clearUndo();data=migrate(clone(history[Number(b.dataset.restore)].data));mark();release()}})}
function structural(d){return d&&d.schemaVersion===1&&Array.isArray(d.services)&&d.services.every(s=>s&&typeof s.id==='string'&&typeof s.name==='string'&&typeof s.category==='string'&&typeof s.source==='string'&&Array.isArray(s.packages)&&s.packages.every(p=>p&&typeof p.name==='string'&&Array.isArray(p.features)))&&d.discounts&&Array.isArray(d.discounts.combination)&&Array.isArray(d.discounts.volume)&&Array.isArray(d.offers)}$('#importFile').onchange=async e=>{try{let raw=JSON.parse(await e.target.files[0].text()),d=raw.draft||raw;if(!structural(d))throw Error('Unbekanntes Katalogformat');if(confirm('Import als neuen Entwurf übernehmen?')){history.unshift({date:new Date().toISOString(),data:clone(data)});clearUndo();data=migrate(clone(d));if(Array.isArray(raw.history)){const seen=new Set(history.map(h=>JSON.stringify([h.date,h.data])));for(const h of raw.history){if(h?.data&&structural(h.data)&&!seen.has(JSON.stringify([h.date,h.data]))){history.push({...h,data:migrate(clone(h.data))});seen.add(JSON.stringify([h.date,h.data]))}}history.sort((a,b)=>String(b.date).localeCompare(String(a.date)))}selected=data.services[0]?.id;mark();render();setStatus('Import übernommen. Bitte speichern.')}}catch(err){setStatus('Import fehlgeschlagen: '+err.message,true)}finally{e.target.value=''}};$('#save').onclick=persist;$('#theme').onclick=()=>{document.body.classList.toggle('dark');try{localStorage.setItem(key+'-theme',document.body.classList.contains('dark')?'dark':'light')}catch{}};try{document.body.classList.toggle('dark',localStorage.getItem(key+'-theme')==='dark')}catch{};if(server){$('#notice').textContent='Geschützter Arbeitsbereich · Entwurf und Live-Freigabe getrennt.';$('.sidefoot').innerHTML='Pricing Manager V2.9<br>Interner Arbeitsbereich';}window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});render();if(dirty){$('#save').textContent='Entwurf speichern •';setStatus('Katalogstruktur vereinheitlicht. Bitte einmal speichern.',false)}
</script></body></html>
