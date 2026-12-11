# CreAid-Media – Live Performance Baseline (08.12.2026)

Quelle: [read-only Lighthouse-Lauf auf der echten Produktionsdomain](https://github.com/kemcap/creaid-media/actions/runs/48149420984). Drei mobile Lab-Läufe je Route; ein Desktop-Smoke-Lauf je Route. Es wurden ausschließlich öffentliche GET-Aufrufe ausgeführt, kein Formular wurde abgesendet. Die privaten Lighthouse-JSON-Berichte liegen als zeitlich begrenztes Actions-Artefakt (7 Tage) vor.

## Ergebnisse

| Route | Gerät | Performance | Accessibility | Best Practices | SEO | LCP | CLS | TBT |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Startseite → /en/ | Mobile 1 | 91 | 96 | 100 | 100 | 2.961 ms | 0,00 | 0 ms |
| Startseite → /en/ | Mobile 2 | 91 | 96 | 100 | 100 | 2.958 ms | 0,00 | 0 ms |
| Startseite → /en/ | Mobile 3 | 91 | 96 | 100 | 100 | 2.986 ms | 0,00 | 0 ms |
| /webdesign | Mobile 1 | 97 | 100 | 100 | 100 | 2.017 ms | 0,00 | 0 ms |
| /webdesign | Mobile 2 | 97 | 100 | 100 | 100 | 2.046 ms | 0,00 | 15 ms |
| /webdesign | Mobile 3 | 97 | 100 | 100 | 100 | 2.019 ms | 0,00 | 0 ms |
| /kontakt | Mobile 1 | 77 | 100 | 100 | 100 | 5.224 ms | 0,00 | 0 ms |
| /kontakt | Mobile 2 | 77 | 100 | 100 | 100 | 5.213 ms | 0,00 | 0 ms |
| /kontakt | Mobile 3 | 84 | 100 | 100 | 100 | 4.009 ms | 0,00 | 0 ms |
| Startseite → /en/ | Desktop | 99 | 96 | 100 | 100 | 874 ms | 0,00 | 0 ms |
| /webdesign | Desktop | 99 | 100 | 100 | 100 | 522 ms | 0,00 | 0 ms |
| /kontakt | Desktop | 83 | 100 | 100 | 100 | 2.307 ms | 0,00 | 0 ms |

## Befund und Priorität

- Der größte mobile Ausreißer ist die Kontaktseite: LCP 4,0–5,2 s, obwohl CLS 0 und TBT praktisch 0 bleiben. Lighthouse identifiziert als LCP-Element den Hero-Text `section#contact-hero > div.a-shell > div.a-h1 > span.a-reveal` (Text „MIT DIALOG.“). In zwei Läufen entfallen 85–86 % der LCP-Zeit auf Render Delay. Das deutet auf kritische CSS-/Render-/Reveal-Kette hin, nicht auf lange JavaScript-Ausführung.
- Lighthouse schätzt bei render-blocking CSS rund 800 ms Einsparpotenzial. Die Seite lud vor der Optimierung elf Stylesheets: Fonts, acht globale CSS-Dateien, Quick Tweaks und Agency Pages.
- Der neue, deterministisch generierte Global-CSS-Bundle fasst die acht globalen Stylesheets in einer Datei zusammen. Für die Kontaktseite sinkt damit die Zahl der Stylesheet-Anfragen voraussichtlich von elf auf vier (Fonts, Global Bundle, Quick Tweaks, Agency Pages). Die Reihenfolge der Regeln bleibt erhalten; die ursprünglichen Quelldateien bleiben im Repository. CI prüft den Bundle-Inhalt gegen die Quellen.
- Der Bundle-Wechsel ist noch nicht produktiv veröffentlicht. Die PR-Qualitätsprüfungen und ein lokaler Lighthouse-Lauf auf dem gebauten Kandidaten laufen separat. Erst danach folgt ein erneuter Live-Vergleich auf der Vorschau.
- Die Startseitenmessung landete wegen der Browsersprachen-Aushandlung des Lighthouse-Runners auf `/en/`. Das ist kein Fehler, sondern dokumentiert die automatische Sprachauswahl. Ein separater DE-Lauf ist für die nächste Messrunde sinnvoll.
- Lab-Daten sind keine CrUX-Felddaten und keine Rankinggarantie. Die Desktopwerte sind je Route nur ein Smoke-Lauf; für mobile Werte liegen drei Wiederholungen vor.

## Nächste Schritte

1. Global-CSS-Bundle und zugehörige Tests grün bekommen.
2. Den lokalen Lighthouse-Vergleich für Startseite, Webdesign und Kontakt auswerten.
3. Den Kontakt-Hero gezielt auf Render Delay und CSS-Blockierung optimieren, ohne die Gestaltung oder Formularfunktion zu verändern.
4. Nach erneuter SFTP-Authentifizierung die Vorschau aktualisieren und dort denselben Live-Test wiederholen.
5. Erst nach bestandener Vorschau-Abnahme die Produktionsfreigabe separat erteilen.
