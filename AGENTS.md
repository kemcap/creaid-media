# CreAid-Media – laufende Website-Entwicklung
Vor jeder Änderung an der eigenen CreAid-Media-Marke zuerst [Living Style Guide](docs/CreAid-Media-Style-Guide.html) lesen (HTML, eingebettetes JSON und Original-CSS). Der Guide ist die zentrale Designreferenz. Für Kundenprojekte gilt die jeweilige Kundenidentität; die CreAid-Markenmotive sind nicht automatisch zu übernehmen.

## Operative Workflows
- Website-Redesign-Masterworkflow V4.3: separate Projektquelle für neue Websites und grundlegende Kunden-Redesigns; für die laufende Pflege der eigenen Website nicht erforderlich. Keine erneute Moduswahl oder Hero-Konzeption bei kleinen Änderungen.
- Blog-Optimizer V2.2: separate Projektdatei für Redaktion, SEO/GEO und E01–E20. Die eigenständige Living-Dot-Illustrationssprache bleibt bis zur Freigabe ein eigener Arbeitsschritt.
- [Website-Finalization-Tracker](docs/WEBSITE-FINALIZATION-TRACKER.md): aktueller Bearbeitungsstand, Prüfungen und Freigaben. Der [interaktive Styleguide](https://vorschau.creaid-media.de/assets/demos/creaid-style-guide.html) lässt sich auf der Vorschauseite öffnen.
- Keine privaten Projektdateien ungefragt in diesem öffentlichen Repository veröffentlichen.
- Bei CreAid-Media-Aufträgen gelten die komponentenspezifischen Designparameter und Einsatzregeln des Guides. Bestehende operative Freigaben werden dadurch nicht aufgehoben.
- Bei nicht vorliegendem Workflow oder fehlender Referenz den konkreten Mangel dokumentieren, nicht raten.

## Individuelle Kundenangebote (verbindlich)
- Bei **jedem** neuen individuellen Angebot zuerst [CreAid-Media Angebotsvorlage V1.0](templates/angebote/README.md), [Master-HTML](templates/angebote/master-template.html) und [Konfigurationsschema](templates/angebote/config.example.json) lesen. Dem Auftraggeber vor der Umsetzung mitteilen, dass die zentrale Vorlage verwendet wird. Kein neues Layout ohne ausdrückliche Freigabe.
- Freigegebenes V16-Design, volle Leistungsbeschreibungen und Funktionen erhalten. Aktuelle Preise aus dem veröffentlichten Preiskatalog und Leistungen aus dem internen Leistungskatalog beziehen; niemals die kundenindividuellen Pflegedienst-MITTE-Preise oder Sonderrabatte kopieren.
- Kundendaten separat konfigurieren, persönliche Rabatte standardmäßig 0 %, Steuerbehandlung ausdrücklich prüfen, Gültigkeit standardmäßig 30 Tage. Preis- und Browserprüfung vor Versand. Generierte Angebote als unveränderliche Snapshots behandeln; nur mit Freigabe veröffentlichen, bestehende serverseitige Ablauf-/Löschfunktion verwenden. Keine privaten Kundenangebote ohne ausdrückliche Freigabe in diesem öffentlichen Repo speichern.
- Bei Arbeiten an der internen Angebotserstellung (Internal Systems) diese Vorlage als verbindliche Design- und Funktionsreferenz einbeziehen.

## Umsetzung
Aktuellen Branch, offene PRs, betroffene Quellen und Vorschau prüfen. Bestehendes freigegebenes Design und Funktionen erhalten; nur beauftragte Änderungen vornehmen. Bereits entschiedene Punkte direkt umsetzen, wesentliche offene Entscheidungen einzeln abstimmen. SEO-Metadaten, Canonicals, Weiterleitungen, Barrierefreiheit, Performance und Kontaktfunktionen schützen. Keine echten Testanfragen ohne Freigabe. Nach Deployment die tatsächliche Vorschau prüfen; Ergebnisse und offene Punkte dokumentieren.

Freigegebene CSS-Komponenten aus public/assets/brand-motion.css verwenden. Änderungen an der kanonischen CSS-Quelle im HTML-Guide vornehmen, Asset entsprechend synchronisieren und node scripts/check-brand-motion.mjs ausführen. Keine neuen Varianten ohne Freigabe. Bestehende Headline-Signatur bleibt eigenständig. Illustrationsstil ist noch nicht final; keine Serienumstellung von Bildern.

npm run verify; Browser-Matrix im PR ausführen und Änderungen auf Desktop/Mobil prüfen. Keine Produktionsveröffentlichung ohne separate Freigabe. main deployt automatisch zur Vorschau; Merge erst nach Abnahme.

## Deployment-Auswahl (verbindlich)
- Der Agent entscheidet selbst; der Nutzer muss Quick oder Full nicht vorgeben. Bestehende Produktionsfreigaben bleiben verbindlich.
- Quick: eigenständige, nicht vom Website-Build abhängige Medien wie bisher sowie ausschließlich die beiden ausdrücklich reservierten Design-Dateien `public/assets/quick-tweaks.css` und `public/assets/quick-tweaks.js`. Beide sind in `src/_includes/layouts/base.njk` direkt eingebunden und im Performance-Fingerprinting ausdrücklich ausgenommen; ihre stabilen URLs werden mit `no-cache` revalidiert. CSS wird mit tinycss2 geprüft und darf keine externen Imports/URLs oder unsicheren Legacy-Konstrukte enthalten. JS wird mit `node --check` geprüft; Netzwerk-, Storage-, dynamische-Code- und HTML-Injection-APIs sind gesperrt. Maximal 128 KB je Code-Datei und 400 geänderte Zeilen insgesamt, maximal 20 Dateien je Push. Der gesamte Push-Diff muss ausschließlich aus erlaubten Quick-Dateien bestehen. GitHub bleibt die Quelle; keine manuellen Server-Sonderstände.
- Full: alle anderen Änderungen, insbesondere Blogartikel, HTML, allgemeine CSS-/JS-Dateien, SEO, Routing, Build- und Workflow-Skripte, referenzierte Website-Assets, Löschungen, gemischte Änderungen und Zweifelsfälle. Ohne eindeutige Allowlist-Übereinstimmung läuft automatisch Full. Manueller Workflow-Start bleibt Full.
- Quick nutzt denselben geschützten IONOS-Zielordner, Host-Key-Pinning und atomaren Upload. Öffentliche HTTP-Antwort, MIME-Typ und Datei-Hash verifizieren. Keine Änderungen an Routing, Cache, SEO oder PHP. Bei Fehlschlag Ursache prüfen und ggf. Full nach Freigabe verwenden; nicht unbemerkt umschalten.
- Unveränderte GitHub-Pages-/Vorschau-Workflows bleiben separat. Eine Quick-Veröffentlichung auf IONOS ist erst nach erfolgreicher Live-Prüfung abgeschlossen.
