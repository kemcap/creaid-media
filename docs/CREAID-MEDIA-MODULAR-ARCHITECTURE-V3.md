# CreAid-Media Modular Architecture V3.0

Arbeitsbranch [architecture/modular-v3](https://github.com/kemcap/creaid-media/tree/architecture/modular-v3) · Stand 8. Dezember 2026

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
