# Phase 5 · Journal-Sichtprüfung vom 05.12.2026

Geprüfter Journal-Kandidat: `90ae0ad` auf Basis von `main@c6873c3`. Der [Inventarlauf](https://github.com/kemcap/creaid-media/actions/runs/47540962033) erfasste 62 Artikel und 20 Archive. Er fand keine fehlenden Medienpfade, leeren Titelbild-Alttexte oder Artikel unter dem technischen Mindestumfang. Der Workflow sichert diesen Umfang künftig für alle bereits veröffentlichten Artikel ab.

Im [Browserlauf](https://github.com/kemcap/creaid-media/actions/runs/47540961978) wurden 628 Ansichten gerendert. Die 27 Pixelvergleiche mit Referenzbildern wurden zusätzlich visuell gesichtet.

| Ansichten | Befund |
| --- | --- |
| 19 mobile Ansichten bei 390 px | Die Unterschiede liegen in Überschriftenumbrüchen und Einstiegen. Beim Relaunch-Leitfaden wechselt das letzte Titelwort in eine eigene Zeile. |
| 4 Tablet-Ansichten bei 768 px | Metazeilen und Einstiege unterscheiden sich. Beim Agenturvergleich bricht der Titel anders um. |
| 4 Desktop-Ansichten bei 1440 px | Bei Corporate Naming, Immobilienmaklern und Webdesign für Unternehmen unterscheiden sich Textzeilen. Bei „Webseite für Handwerker“ verschieben sich zusätzlich Titelbild und Artikelbeginn. Dieser Unterschied umfasst 9,7 % der Aufnahme. |

Alle 114 älteren Freigabeaufnahmen konnten über ihre ursprünglichen SHA-256-Prüfsummen aus den CI-Artefakten rekonstruiert werden. Der RGB-Vergleich ist in allen 114 Fällen ab Pixelzeile 105 deckungsgleich. Die Abweichungen liegen ausschließlich im bereits veröffentlichten gemeinsamen Kopfbereich mit Wortmarke und Rechner-Navigation. Der Artikel „Webseite für Handwerker“ hat im Vergleich zur Hauptbranch-Referenz zwei statt drei Einleitungszeilen bei 1440 px. Dadurch rücken Titelbild und Artikelbeginn nach oben. Der Relaunch-Leitfaden blieb bei 390 px ohne abgeschnittene Inhalte lesbar.

Die [Prüfsummenreferenz](visual-approved-baseline.json) enthält jetzt die 114 einzeln verglichenen Aufnahmen und die 27 gesichteten neuen Aufnahmen. Alle 141 Referenzen vergleichen den vollständigen sichtbaren Bereich. Die Herkunft der Aufnahmen bleibt als GitHub-Lauf und Artefakt dokumentiert.

Für 115 Bestandsdateien enthält die [Medienliste](bestandsmedien-nutzungsnachweise.json) einen offenen Einzelnachweis. Die Vorschau unter `vorschau.creaid-media.de` lieferte HTTP 403. Für die Endabnahme bleiben der bestätigende CI-Lauf, die offenen Mediennachweise und die öffentliche Vorschau erforderlich. PR #30 bleibt Entwurf.
