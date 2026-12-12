# CreAid-Media Modular Architecture V3.0

[Pull Request #63](https://github.com/kemcap/creaid-media/pull/63) · Stand 12. Dezember 2026

## Produktiv auf IONOS

Seit 11. Dezember 2026, 23:20 Uhr türkischer Zeit, liefert [creaid-media.de](https://creaid-media.de/) die V3.0-Architektur. [Merge-Commit 92b18d3](https://github.com/kemcap/creaid-media/commit/92b18d3ce4b14ef033504fcc29daee863f68a601) und [erfolgreicher Produktionslauf](https://github.com/kemcap/creaid-media/actions/runs/48845119541/attempts/2).

- Die [IONOS-Vorschauabnahme](https://github.com/kemcap/creaid-media/actions/runs/48841368172) bestätigte 366 bytegleiche Seiten mit SSI sowie 366 bytegleiche Antworten nach dem atomaren Rückwechsel. Der direkte Zugriff auf SSI-Dateien blieb gesperrt.
- Der erste Produktionsversuch wurde nach rund 45 Minuten abgebrochen. Beim erfolgreichen Wiederholungslauf wurden die 799 bereits übertragenen SSI-Dateien wiederverwendet. Der zweite Lauf übertrug 183 verbleibende verwaltete Dateien mit 6.425.081 Byte. Von den 1.019 verwalteten Dateien waren zu Beginn des Wiederholungslaufs bereits 836 unverändert. Die Zeitangaben des zweiten Laufs gelten für den Wiederanlauf.
- Der [Produktionsnachweis vom 12. Dezember](https://github.com/kemcap/creaid-media/actions/runs/48853937376/attempts/2) bestätigte das aktive SSI-Routing und 432 geschützte Fragmentobjekte. Die unabhängige Live-Prüfung bestand für 366 kanonische Routen und 354 Sitemap-URLs. Sie deckte Canonical, Sprachverweise, Robots, JSON-LD und Überschriften ab. Die HTML-Antworten stimmten nach Anpassung der Referenz auf den tatsächlich veröffentlichten Logo-Fingerprint auf allen 366 Routen mit dem lokal geprüften Build überein. Das verkleinerte WebP-Logo wurde im GitHub-Build mit derselben Größe und leicht abweichenden Pixelwerten erzeugt.
- Der Preisrechner bestand die serverseitige Live-Kalkulation nach dem Wechsel bei 390 und 1440 px. Die Angebotsverwaltung verweigerte unauthentifizierte Zugriffe. Der vollständige angemeldete Angebotsprozess mit Freigabe, Veröffentlichung, Verlängerung und Widerruf wurde in der isolierten HTTP-Testumgebung mit synthetischen Datensätzen geprüft. Der Kontaktendpunkt wies eine unvollständige Anfrage erwartungsgemäß ab.

## Produktionsvorbereitung am 11. Dezember 2026

| Prüfung | Ergebnis |
| --- | --- |
| Live-Bestand | 366 HTTP-200-Seiten in DE, TR und EN. Sprache, Canonical, Meta Robots, hreflang und JSON-LD geprüft. 354 Sitemap-Einträge, zwölf geschützte URLs. Live-Sitemap bytegleich mit der im Repository. |
| Hosting | Der korrigierte [IONOS-Preflight](https://github.com/kemcap/creaid-media/actions/runs/48838706584) bestätigt SFTP, die Eigentumsmarker aller drei Ziele und die produktive Turnstile-Konfiguration. [Der anschließende Abgleich](https://github.com/kemcap/creaid-media/actions/runs/48840146512) bestätigt statisches Routing, 366 verwaltete Routen, Übereinstimmung der vorhandenen Rückfallregeln und die Herkunft des älteren Angebotsendpunkts. |
| Produktionstreue lokale Abnahme | Apache 2.4.71 über HTTPS mit Produktions-Host, 366 bytegleiche Antworten im SSI-Zustand und 366 nach Rückwechsel. Öffentliche Routen, Redirects, Header, Sitemap und vier Platzhalter für eigenständige Anwendungen geprüft. Alle SSI-Verzeichnisse sind vor, während und nach der Umschaltung gegen Direktzugriff geschützt. |
| Browser | 366 Routen bei jeweils 390 und 1440 px. 732 Vergleiche mit 1.464 Chromium-Aufnahmen der ersten Bildschirmansicht. Keine Pixel- oder Layoutabweichung und keine Browser- oder Assetfehler. Vergleich mit reduzierter Bewegung und gesperrten externen Requests. |
| Interne Systeme | Der Live-Preisrechner berechnet bei 390 und 1440 px mit dem veröffentlichten Katalog ein Ergebnis. Lokale PHP-Tests für Preisverwaltung, Angebotserstellung, Ablaufverwaltung und Kontakt bestanden. Der angemeldete Angebotsablauf wurde mit synthetischen Daten über HTTP samt Vorschau, Freigabe, Linkverlängerung und Widerruf geprüft. Die V16-Kalkulation stimmt in 256 Kombinationsfällen überein. [PR #66](https://github.com/kemcap/creaid-media/pull/66) korrigiert den Versionsabgleich. [Der geschützte IONOS-Deploy](https://github.com/kemcap/creaid-media/actions/runs/48840600429) verifizierte den Angebotsendpunkt und den Login-Schutz. |

Die Vorbereitung baut das SSI-Paket aus dem bereits geprüften Eleventy-Artefakt und referenziert dessen vorhandene Assets. Sie verwendet inhaltsadressierte Seitengerüste, Fragmentobjekte und Versionsmaps. Die drei Namensräume bringen einen eigenen Zugriffsschutz mit, damit auch statische Rückfallregeln bei einer Unterbrechung sicher bleiben. Die inkrementelle Übertragung prüft vorhandene SSI-Dateien und schreibt neue Objekte vor dem atomaren Routingwechsel. Eine unveränderte Wiederholung überträgt lokal null neue Dateien. Die öffentliche Verifikation deckt danach alle 366 Seiten ab. Der reguläre Uploader nutzt weiter den gemeinsamen Deployment-Lock und die bestehende Rückfalllogik. Die erste Aktivierung setzt den fingerprinted Build voraus und wird im geschützten Produktionslauf mit dem Merge-Marker `[ionos-ssi-release]` oder `CREAID_ENABLE_IONOS_SSI=1` gewählt. Ein bereits aktiver SSI-Stand wird anhand der Routingregeln erkannt.

Die Ergebnisse der anschließenden Produktivabnahme sind oben dokumentiert.

## Ziel

Eleventy und Nunjucks erzeugen weiterhin das vollständige HTML aller 366 Seiten in DE, TR und EN. Ein separater Paketierungsschritt kann daraus Seitengerüste und wiederverwendbare Apache-SSI-Fragmente ableiten. Das vollständig gerenderte HTML dient als Prüfgrundlage und als statisches Wiederherstellungsartefakt. PHP-Includes sind die Rückfalloption, falls das getrennte IONOS-Ziel SSI technisch nicht zuverlässig bereitstellen kann.

## Produktionsstand zu Beginn

- Basiskommit [5db374e](https://github.com/kemcap/creaid-media/commit/5db374ee5f29efaa3e674a3646a2a0b4ea0a841b) mit Minimal Globe Switcher und Browser-Sprachpräferenz. [Qualitätsprüfung und IONOS-Veröffentlichung](https://github.com/kemcap/creaid-media/actions/runs/47909910148) erfolgreich. Im Produktions-Deployment 8359513530 wurde der Erfolg um 23:39 Uhr türkischer Zeit erfasst.
- Der [Search-Console-Lauf 47913924284](https://github.com/kemcap/creaid-media/actions/runs/47913924284) lief bei der Bestandsprüfung parallel. Die API meldete zu diesem Zeitpunkt keinen weiteren laufenden oder wartenden Lauf. Die IONOS-Vorschau antwortete auf die Stichprobe mit HTTP 403.
- Die Produktionsprüfung bestätigte 366 kanonische Seiten und 354 Sitemap-Einträge, die reziproken Sprachverweise, die Robots-Vorgaben und die geprüften Sprachweiterleitungen. Die übrigen zwölf Seiten gehören weiterhin zum Seitenbestand.
- Die Angebots-PRs [#60](https://github.com/kemcap/creaid-media/pull/60) und [#54](https://github.com/kemcap/creaid-media/pull/54) laufen separat. Preisrechner, Angebotsgenerator und Kontakt-Backend sind vom Architekturauftrag ausgenommen.

## Phasen

| Phase | Ergebnis und Freigabepunkt |
| --- | --- |
| 1 · Bestandsanalyse und Architekturentscheidung | Abgeschlossen. Eleventy und Nunjucks bleiben die Quellen. IONOS-SSI ist die bevorzugte serverseitige Zusammensetzung. |
| 2 · Isolierter SSI-Prototyp | Eigenes Apache-DocumentRoot, in der lokalen Prüfung ausschließlich über Loopback erreichbar. SSI mit `IncludesNOEXEC`, direkter HTTP-Zugriff auf Fragmente gesperrt, Indexierungsschutz und Prüfungen für geänderte Fragmente. |
| 3 · Globale Komponenten und Deployment-Probe | Kontaktleiste, Header, Sprachumschalter, Footer, deren CTAs und gemeinsame Asset-Gruppen zentralisieren. Beide bestehenden Buildprofile wiederverwenden und je 366 HTTP-Antworten bytegenau mit dem vollständig gerenderten HTML vergleichen. Komponenten-Deltas, Wiederholung und Rollback proben. Umsetzung in einem gebündelten Branch-Stand. |
| 4 · IONOS-Abnahme und Gesamtprüfung | Nach Wechsel der Denkstufe auf Hoch. Separates IONOS-DocumentRoot und Zugang nachweisen, dort SSI, HTTP-Header, Cache, Weiterleitungen, atomare Umschaltung, Rollback, Browser-Verhalten und Performance prüfen. Die produktive Umstellung setzt eine erfolgreiche Gesamtprüfung und eine separate Freigabe voraus. |

## Komponenten und Ausgabe

- Header und Footer behalten ihre bisherigen zentralen Einstiegspunkte. Kontaktleiste, Globe Switcher, Header-CTA, Footer-CTA und gemeinsame Asset-Referenzen haben eigene Nunjucks-Quellen. Position, Inhalt und Reihenfolge sind gegenüber dem Basis-Build unverändert.
- Die Nunjucks-Quellen rendern globale CTAs zusammen mit Header und Footer. SSI bündelt sie in diesen Fragmenten und spart dafür zusätzliche Unterabfragen. Header-Fragmente teilen sich Seiten mit derselben Sprache und demselben aktiven Menüpunkt. Der Globe Switcher behält seine seitenspezifischen Ziele. Die Asset-Gruppen übernehmen die finalen Referenzen des gewählten Buildprofils. Die zwei reservierten Quick-Assets bleiben direkt im Basislayout verlinkt, wie es der Schnellpfad voraussetzt.
- SEO-Metadaten, Sprachalternativen, strukturierte Daten, Seiteninhalt und seitenabhängige Assets bleiben direkt im Seitengerüst. Abweichende oder fehlende Fragmentgrenzen brechen die Paketierung ab. Ein separates Ausgabeziel schützt den normalen Build. Der vorhandene IONOS-Uploader weist das SSI-Paket ausdrücklich ab.
- Die isolierte Apache-Konfiguration erzwingt `X-Robots-Tag: noindex` und `Cache-Control: no-store` für HTML. Validatoren für SSI-HTML sind deaktiviert, weil eine Fragmentänderung die gerenderte Antwort ändern kann, ohne das Seitengerüst zu verändern. Fingerprint-Assets behalten ihre bestehende hostabhängige Cache-Regel.

## Deployment und Rollback

- Der bestehende Qualitätslauf verwendet in der SSI-Prüfung dieselben vollständigen und bereits geprüften IONOS-Artefakte in den Profilen normal und cache. Ein weiterer Eleventy-Build für SSI entfällt. Die bestehende Digest-, Artefakt- und Cache-Übergabe für reguläre Deployments bleibt erhalten.
- Die isolierte Release-Probe vergleicht Dateien per SHA-256, bereitet bis zu vier Dateien parallel vor und verwendet vorhandene Inhalte aus dem lokalen Objektspeicher wieder. Eine Footer-Änderung ersetzt genau ein Fragment und kein Seitengerüst. Eine identische Wiederholung übernimmt null neue Dateien. Nach einem simulierten Abnahmefehler liefert Apache wieder exakt den vorherigen Stand.
- Der bestehende SFTP-Uploader bietet auf diesem Branch optional bis zu drei getrennte Kanäle für **neue** fingerprinted Assets. Der Schalter `CREAID_IONOS_PARALLEL_ASSETS=1` ist standardmäßig aus. Schlägt der Kanalaufbau fehl, greift der serielle Upload. Geänderte Seiten und Regeln behalten ihre Reihenfolge und die bestehenden Prüfungen. Der neue SFTP-Pfad ist per lokalem Test abgedeckt und muss vor dem Einsatz auf dem getrennten IONOS-Ziel geprüft werden.
- Phase 3 hat einen lokalen Symlink-Wechsel erprobt. Der Phase-4-Kandidat verwendet eine atomar ausgetauschte Apache-Regel und übernimmt die Fragmentversion zu Beginn der Seitenverarbeitung. SSI-Subrequests greifen auf die zugehörige unveränderliche Zuordnung zu. Offene Requests können den bisherigen Stand fertig rendern. Die Veröffentlichung auf IONOS setzt den Nachweis voraus, dass der betreffende Tarif alle benötigten Direktiven und eine atomare Ersetzung erlaubt.

## Reproduzierbare Prüfung

Aus einer frischen Arbeitskopie mit Node, Python, Pillow und Apache 2.4. Dieselben Prüfungen laufen im vorhandenen Qualitätsworkflow beim gebündelten PR.

```bash
npm ci
npm run verify
python scripts/optimize-preview-images.py
node .github/scripts/prepare-ionos.mjs
node .github/scripts/prepare-preview-cache.mjs
node .github/scripts/prepare-production-indexing.mjs
node scripts/build-multilingual-production.mjs

scratch="$(mktemp -d)"
chmod 755 "$scratch"
for mode in normal cached; do
  reference=dist
  if [ "$mode" = cached ]; then reference=preview-cache-package/site; fi
  node scripts/modular-v3/package.mjs "$reference" "$scratch/$mode/site" ionos-deploy-manifest.json
  python scripts/modular-v3/verify.py "$reference" "$scratch/$mode/site"
  python scripts/modular-v3/verify_pinned_release.py "$reference" "$scratch/$mode/site" "$scratch/pinned-$mode/site"
done
```

Die lokale Prüfung auf Apache 2.4.71 ergab insgesamt 732 bytegleiche HTTP-Seitenantworten. Sitemap, Robots-Regeln, Weiterleitungen, Zugriffsschutz der Fragmente und das Rollback wurden in beiden Profilen geprüft. Die Seiten- und Asset-Ausgabe vor der SSI-Paketierung war gegenüber dem Ausgangsstand bytegleich. Auf dem Produktionshost wurden ausschließlich Leseprüfungen ausgeführt.


## Phase 4 · Zwischenstand

- Der Apache-Test mit fester Fragmentversion pro Request hat in beiden Buildprofilen erneut je 366 HTTP-Seitenantworten bytegenau abgeglichen. Zusätzlich liefen je 960 Requests während 32 Umschaltungen auf der Startseite und auf einer intern umgeschriebenen Leistungsseite. Jede Antwort entsprach bytegenau einem vollständigen Stand.
- Eine alleinige Footer-Änderung erzeugt genau ein neues Fragmentobjekt und eine neue kleine Zuordnung. Die Seiten bleiben dabei unverändert. Die Wiederholung erzeugt kein weiteres Fragmentobjekt. Der Test prüft direkten Fragmentzugriff, HTML-Caching und Rückkehr zum alten Stand bei einem simulierten Abnahmefehler.
- Die IONOS-Dokumentation führt `mod_include` für Webhosting auf. Die Freigabe von `IncludesNOEXEC`, `SSIETag`, `SSILastModified`, den Rewrite-Regeln und der atomaren Ersetzung muss im konkreten Ziel geprüft werden. Der [letzte Produktions-Deploy](https://github.com/kemcap/creaid-media/actions/runs/47909910148) behandelte die Vorschau als separate, von ihm nicht verwaltete Installation. Die Vorschau lieferte am 8. Dezember HTTP 403. Für die Domain-Zuordnung und ein separat beschreibbares Testverzeichnis ist der IONOS-Konto-Zugang erforderlich.
- Abnahmefolge auf dem getrennten Ziel: kleines SSI-Testpaket mit Versionswechsel und Rückwechsel, danach die vollständigen 366 HTTP-Vergleiche, Cache- und Browserprüfung und ein Vergleich der Antwortzeiten mit dem statischen Build. Preisrechner, Angebotsgenerator sowie das Kontakt-Backend gehören weiterhin nicht zum Umfang des SSI-Deployments.


### IONOS-Abnahme: bestätigte Bestandsaufnahme am 8. Dezember 2026

- Der Betreiber hat die Domain-Zuordnung im IONOS-Control-Center bestätigt: `creaid-media.de` zeigt auf `/creaid-v11`, `vorschau.creaid-media.de` auf `/clickandbuilds`. Letzteres enthält weiterhin die alte Website. Beide vorhandenen Installationen bleiben unverändert.
- Der Betreiber hat den einfachen SSI-Datei-Include unter `/ssi-test/index.shtml` auf der Vorschau erfolgreich im Browser geprüft. Dies ist eine Betreiberbestätigung, keine unabhängige HTTP-Messung; sie belegt noch nicht die erweiterten SSI-Direktiven des Release-Kandidaten.
- Eine zusätzliche, pfadisolierte Probe `/ssi-v3-abnahme/` wurde lokal auf Apache 2.4.68 geprüft: zwei HTTP-Routen, drei Zustände A → B → A, korrekte Header/Footer-Kombinationen, no-store/noindex, keine ETag- oder Last-Modified-Validatoren und HTTP 403 für direkten Fragment- und Objektzugriff. Der Pfadtest auf IONOS steht noch aus. Die Probe verändert keine vorhandenen Dateien und wird nicht automatisch bereitgestellt.
- Für die vollständige Paketabnahme mit absoluten Pfaden ist weiterhin ein eigener, vom alten WordPress getrennter DocumentRoot erforderlich. Keine Umstellung der bestehenden Domain ohne Prüfung und Freigabe. Die produktive SSI-Umstellung bleibt gesperrt, bis die vollständigen HTTP-, Browser-, Performance- und Rollback-Prüfungen erfolgreich abgeschlossen sind.
- Backup-Zentralisierung als nachgelagerte technische Aufgabe: geschützte Ablage außerhalb der öffentlichen DocumentRoots, Deployment- und Rollback-Skripte gemeinsam anpassen; bestehende Sicherungen erst nach Inventur und Wiederherstellungsnachweis verschieben oder bereinigen.

### IONOS: erfolgreiche isolierte HTML-SSI-Abnahme (08.12.2026)

- SFTP-Lese- und Schreibzugriff auf `/clickandbuilds/ssi-v3-abnahme` über vorhandene GitHub-Secrets verifiziert. Keine Änderungen an den bestehenden Websites.
- [Diagnose #4](https://github.com/kemcap/creaid-media/actions/runs/48022401118): `.inc`-Fragmente lieferten HTTP 403, `.html`- und `.txt`-Einbindungen funktionierten. Eine explizite RewriteBase erlaubte die Aliasroute. Die Paketierung verwendet deshalb HTML-Fragmente; der Zugriffsschutz verbleibt in Apache-Regeln einschließlich der unveränderlichen Versionsmaps.
- [Abnahme #6](https://github.com/kemcap/creaid-media/actions/runs/48023236550): neun HTTP-200-Seitenantworten in A → B → A (direkte `.shtml`-/`.html`-Routen und Rewrite-Route); zwölf HTTP-403-Prüfungen einschließlich kodierter Dateiendung. Cache-Control no-store und X-Robots-Tag noindex bestätigt. Atomare SFTP-Ersetzung und Rückwechsel erfolgreich, temporäre Testdateien entfernt.
- Das Ergebnis gilt für den synthetischen Pfadtest, nicht als Freigabe der vollständigen Website. Vollständige Paketprüfung, getrenntes DocumentRoot, reale Seiten-/Browser-/Performance-Abnahme und produktive Freigabe bleiben erforderlich. Bestehende produktive Deployment-Sperre bleibt aktiv.


### Produktionskandidat und Status nach dem IONOS-Staging (08.12.2026, späterer Stand)

- Die Vorschau-Subdomain wurde anschließend auf /creaid-ssi-v3-staging umgestellt. Der vollständige SSI-Vorschau-Build ist dort verfügbar und wurde mit 366/366 bytegleichen HTML-Antworten, Zugriffsschutz, Browserprüfung (Desktop/Mobil) sowie Komponentenwechsel und Rollback abgenommen. Die frühere Zuordnung /clickandbuilds ist damit überholt; die alte Website dort wurde nicht gelöscht.
- Der Produktionskandidat wurde aus den aktuellen, auf IONOS vorhandenen Produktions-HTML-Dateien und der bestehenden Cache-/Robots-/SEO-Konfiguration abgeleitet. Ein vollständiger Neuaufbau und erneuter Upload der gesamten Website waren nicht nötig.
- Die lokale Apache-Cutover-Probe prüfte 366 Routen, direkte Zugriffssperren auf SSI-Shells/Fragmente/Objekte, unveränderte Robots-/Sitemap-Dateien, nicht verwaltete HTML-Dateien ohne SSI-Ausführung und 366 Rollback-Antworten. Ergebnis: bestanden.
- Die geschlossene Delta-Ablage /creaid-ssi-v3-production-candidate wurde mit 804 Dateien (803 Nutzdateien plus Eigentumsmarker/Statusdatei), darunter 8.936.897 Byte Nutzdaten, verifiziert übertragen. Ihre .htaccess verweigert jeden HTTP-Zugriff. Die Datei activate.htaccess ist nur ein geprüfter Kandidat; sie wurde nicht in /creaid-v11 aktiviert.
- Der bestehende Produktions-DocumentRoot /creaid-v11, dessen .htaccess, öffentliche Seiten, Preis-/Angebotsfunktionen, PHP-Endpunkte und private Kundendaten wurden bei diesem Staging nicht verändert. Die WordPress-Installation bleibt ebenfalls unberührt.
- Ein späterer separater Leseversuch zur Prüfung der privaten Kontaktkonfiguration scheiterte mit AuthenticationException. Daher ist der aktuelle Inhalt der privaten IONOS-Konfiguration nicht bestätigt. Der letzte erfolgreiche SFTP-Lauf hat den Kandidaten bereits übertragen; vor weiteren Remote-Schreib-/Leseaktionen müssen die GitHub-Actions-SFTP-Zugangsdaten geprüft werden. Keine Passwörter im Chat oder Repository ablegen.
- Die HubSpot-Anbindung ist im Quellcode als optionale serverseitige Kontaktintegration vorhanden. Sie benötigt eine private App mit minimalem Scope crm.objects.contacts.write, hubspot_enabled, einen privaten Token und ausdrücklich freigegebene Origins. Der Token gehört ausschließlich in die geschützte IONOS-Konfiguration. Ob dies auf IONOS bereits aktiviert ist, bleibt wegen der fehlgeschlagenen Leseprüfung offen.
- Die Performance-Engine-Regeln der bestehenden Produktion wurden im Kandidaten erhalten. Der IONOS-Vergleich des SSI-Vorschauprofils ergab Median 498 ms gegenüber 491 ms für identisches statisches HTML (+7 ms). Dies ist eine kleine Stichprobe, kein vollständiger Lighthouse- oder Felddatenvergleich.
- Der Search-Console-Snapshot vom 08.12.2026 und die Differenz zwischen 366 Build-Routen und 354 Sitemap-URLs sind in docs/seo/phase-8/abnahme-und-monitoring.md dokumentiert.
- **Freigabestatus:** Produktions-SSI nicht aktiviert. Vor der Umschaltung sind aktuelle SFTP-Zugangsdaten, private Kontakt-/HubSpot-Konfiguration, die Sitemap-Routendifferenz, produktionsspezifische Browser-/Lighthouse-Abnahme sowie ein verifizierter atomarer Rollback zu bestätigen. Keine ungeklärten Preis- oder Vertragsbedingungen werden geändert.


### Performance-Nacharbeit auf Basis des Live-Baselines (08.12.2026)

- Der Live-Lighthouse-Baseline-Lauf auf der Produktionsdomain ist in `docs/performance/live-baseline-2026-12-08.md` dokumentiert. Die Kontaktseite ist der auffälligste mobile Ausreißer (Performance 77–84, LCP 4,0–5,2 s; CLS 0, TBT 0). Die Hauptursache liegt in Render Delay des Hero-Texts und render-blocking CSS; die Serverantwort ist nicht der dominierende Faktor.
- Die acht globalen Stylesheets werden im Branch deterministisch zu `public/assets/global-styles.css` gebündelt. `prebuild` regeneriert die Datei; die Multilingual- und Shell-Prüfungen erlauben ausschließlich diese konkrete Link-Änderung, alle übrigen deutschen HTML-Inhalte bleiben bytegenau geschützt.
- Die Kontaktseite lädt damit voraussichtlich vier statt elf Stylesheet-Anfragen (Fonts, Global Bundle, Quick Tweaks, Agency Pages). Das ist ein noch nicht live deployter Performance-Kandidat; die lokale Lighthouse-Messung und die zweite Live-Messung mit explizitem deutschem Accept-Language laufen.
- Quality Gate und SEO Phase 5 sind auf dem aktuellen Branch grün. Der lokale Lighthouse-Lauf ist noch offen. Die Optimierung darf erst nach reproduzierbarer Messung und erneuter Vorschauprüfung in die Produktion übernommen werden.
