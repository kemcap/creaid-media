# Phase 6 · Bild-SEO, UX und Conversion

34 Leistungs- und Übersichtsseiten verwenden ein eigenes 1200 × 630-PNG für Open Graph und X. Die Motive nutzen das bestehende Kreislogo und die Hausschrift Ubuntu. Die Bilder liegen unter `public/assets/social/`, ihre Zuordnung und Bildbeschreibungen in `src/_data/socialCards.json`. Alle 34 Bilder wurden visuell geprüft. Startseite, Kontakt, Rechtstexte und Beispielprojekt behalten das gemeinsame Markenmotiv. Die 62 individuellen Artikeltitelbilder und 20 thematisch zugeordneten Archivbilder bleiben erhalten. Bildbeschreibung und Abmessungen bereits geprüfter Titelmotive werden aus den vorhandenen Metadaten übernommen. Die geteilten URLs zeigen pro Seite auf dasselbe Bild. Bestehende, bereits verwendete Bild-URLs wurden wegen möglicher Such- und Fremdverlinkungen beibehalten.

| Prüfung | Ergebnis |
| --- | --- |
| Vorhandener Artikelbestand | 62 unterschiedliche Titelbildpfade im Journalindex. Im gerenderten Journalinventar keine leeren Alt-Texte bei Titel- und Inhaltsbildern. |
| Social Sharing | `node scripts/check-brand-share-assets.mjs` prüft Favicon, Open Graph und X für alle 122 Seiten und die tatsächlichen PNG-Abmessungen der neuen Dateien. |
| Contact und UX | Die bestehende Chromium-Prüfung für Erfolg, Fehler und Wiederholungen nutzt simulierte Antworten. Die Routen-, Struktur- und Qualitätsprüfungen sind erfolgreich. |
| HubSpot | Der PHP-Test bestätigt Feldzuordnung, Neuanlage, Duplikatbehandlung, deaktivierten Modus und API-Fehler mit lokalen Ersatzantworten. Der verknüpfte HubSpot-Zugang meldet ein ausstehendes Onboarding. Produktive Zustellung und Feldwerte im Portal benötigen einen freigegebenen End-to-End-Test. |
| Analytics | Der Tracking-Test bestätigt neun Consent-Szenarien einschließlich Sperre auf Vorschauhosts, Widerruf und Conversion-Freigabe. Für Tag Assistant und das tatsächlich empfangene GA4-Ereignis `generate_lead` steht die produktive Abnahme aus. |
| Bildindexierung | Die Bilddateien sind technisch erreichbar und die Produktions-robots.txt lässt Crawling zu. Der Status einzelner Bilder im Google-Index wurde nicht aus dem URL-Inspektionsbericht abgeleitet. Eine Live-Abnahme der Bildvorschauen folgt mit dem veröffentlichten Kandidaten. |

## Abgleich vom 05.12.2026

Der vorhandene Social-Card-Commit `5fd9707` wurde mit dem Journal-Stand und dem veröffentlichten Preistafel-Release zusammengeführt. Der Abgleich übernimmt die Beschreibungen für Open Graph und X sowie die freigegebene Liste für die Preisinitialisierung. Auf der SEO-Leistungsseite greifen dadurch dieselben Ladebedingungen für Preise wie im veröffentlichten Stand.

## Stand vom 06.12.2026

Der integrierte Stand enthält den vorbereiteten PHP-Adapter für die Hauptdomain aus PR #49. Die Einrichtung des verbundenen HubSpot-Portals ist ausstehend. Ein privater Schreibzugang und die Serverkonfiguration sind erforderlich, damit das Kontaktformular echte Datensätze anlegt. Die Website verwendet bis dahin ihre vorhandene Formularzustellung. Die Browserprüfung und die PHP-Prüfung nutzen simulierte Antworten.
