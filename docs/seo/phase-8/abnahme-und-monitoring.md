# SEO-Masterplan V1.0 · Umsetzung der Phasen 5–8

Stand 06.12.2026. Der Umsetzungsumfang folgt den im Projektverlauf abrufbaren Planpunkten, den Phasenakten und dem Relaunch-Bericht. Der vollständige Originaltext vom 27.11.2026 war über den verlinkten privaten Chat erst nach Anmeldung zugänglich.

| Phase | Prüfstand und offene Punkte |
| --- | --- |
| 1–4 · Relaunch, Technik, Keyword-Zuordnung und OnPage | Der zuletzt veröffentlichte Stand umfasst 122 kanonische Seiten und 118 Sitemap-URLs. [CI für den Hauptbranch](https://github.com/kemcap/creaid-media/actions/runs/47540636347) · [IONOS-Veröffentlichung](https://github.com/kemcap/creaid-media/actions/runs/47539843210) |
| 5 · Journal und Content | 62 Artikel und 20 Archive geprüft. Der Qualitätslauf zu PR #30 bestand mit 628 Ansichten und 141 bestätigten Bildreferenzen. Drei Beschreibungen und zwei Leistungslinks wurden abschließend korrigiert. Die Nutzungsrechte aller 115 Bestandsbilder wurden am 06.12.2026 durch den Inhaber bestätigt. Der interne Lizenzprüfpunkt ist abgeschlossen; separate Lizenzbelege wurden nicht unabhängig geprüft. [Journal-Prüfprotokoll](../phase-5/abnahme-2026-12-06.md) |
| 6 · Bild-SEO, UX und Conversion | 34 individuelle Vorschaubilder für Open Graph und X. Metadatenprüfung für alle 122 Seiten. Conversion-Erfassung und Formularverhalten sind mit simulierten Antworten geprüft. Ein tatsächlicher Eingang in GA4 und die HubSpot-Zustellung hängen vom jeweiligen Konto und der Serverkonfiguration ab. [Phase 6](../phase-6/bild-ux-conversion.md) |
| 7 · OffPage, GEO und AEO | Die Markenidentität ist im strukturierten Datenmodell verbunden. Die öffentliche Profilstichprobe und die projektbezogene Ubersuggest-Ausgangsmessung liegen vor. [Phase 7](../phase-7/offpage-geo-aeo.md) |
| 8 · Endabnahme und Automatisierung | Die bestehende Search-Console-Automation meldet jetzt die Gründe für die Prüfwarteschlange und weist fehlende Leistungsdaten in der Zusammenfassung aus. Der Browserlauf prüft neue Journal-Bildreferenzen sowohl im Pull Request als auch nach dem Merge gegen den jeweiligen unveränderlichen Ausgangscommit. |

## Nachweis aus Search Console

Der [Lauf nach dem IONOS-Upload](https://github.com/kemcap/creaid-media/actions/runs/47540600490) bestätigte die Sitemap-Einreichung und prüfte 118 URLs ohne Abruffehler. Google meldete 59 URLs als indexiert, 36 als gefunden und derzeit nicht indexiert, 17 als noch unbekannt und 6 als gecrawlt und derzeit nicht indexiert. Der Bericht hält die API-Ergebnisse zur bekannten Google-Version fest. Er dient zur Sichtung der Prüfwarteschlange und wird von den Live-Checks auf dem Webserver ergänzt.

Der Workflow prüft die Hauptdomain täglich. Nach bestätigter IONOS-Veröffentlichung reicht er die Sitemap ein und startet die Prüfung. Für den nächsten veröffentlichten Stand gehören die Live-Prüfung von Canonicals, Weiterleitungen, Sitemap und Linkgraph sowie die Kontrolle der Workflow-Ergebnisse zur Abnahme.

Die Zusammenführung und Veröffentlichung erfolgen auf Anweisung vom 06.12.2026 ohne separate manuelle Freigaberunde über den bestehenden Produktionsworkflow. Links zu den abschließenden GitHub-Läufen stehen im [Pull Request](https://github.com/kemcap/creaid-media/pull/51).
