# CreAid-Media · Multilingual Masterplan V1.0 (DE/TR)

Stand: 06.12.2026 · Phase 1: Bestandsaufnahme und Absicherung

## Unveränderlicher Ausgangspunkt
- main: `a52fccdb9c741e4e664c31f6bd37d82636b652ba`; Branch: `feature/multilingual-de-tr-20261206`.
- [Maschinenlesbares Inventar](phase-1-baseline.json): 122 Routen (40 Seiten, 62 Artikel, 20 Archive) mit originalen deutschen URLs und Blob-SHAs relevanter Quelldateien. 118 URLs in der dokumentierten Produktions-Sitemap, vier bestehende noindex-Ausnahmen. Die Quelldaten pages.json sind vollständig noindex; die Produktionsaufbereitung setzt die eigentliche Indexierungsrichtlinie.
- Separater offener PR #54 betrifft Kundenangebote; nicht übernehmen, zurücksetzen oder verändern. Vor späterem Merge aktuellen main erneut abgleichen.
- [SEO-Produktionslauf](https://github.com/kemcap/creaid-media/actions/runs/47639240357) und [vorhandene visuelle Prüfgrundlage](https://github.com/kemcap/creaid-media/actions/runs/47635965143): 628 Ansichten, 141 bestätigte Referenzen laut Phase-5-Protokoll. Diese sind historische Prüfnachweise, keine neu ausgeführten Screenshots des Ausgangscommits.

## Architektur und Schutzregeln
- Eleventy 3.1.8, Nunjucks, GSAP, Ubuntu latin/latin-ext, bestehende CSS-/JS-Assets und PHP-Backends gemeinsam nutzen.
- Deutsch verbleibt auf seinen exakten URLs; Türkisch ausschließlich unter /tr/. Stabile Seitenschlüssel als Sprachpaarung; keine automatische Sprachumleitung und keine unübersetzten öffentlichen Platzhalter.
- Phase 2: Sprache als expliziten Template-Kontext, gemeinsame Layouts beibehalten, separate türkische Daten; base.njk (lang, locale, Metadaten), header/footer, hardcodierte Links, pages/site/routes/aliases, journal/pillars/serviceDepth/portfolio, canonicalPageLinks, heading transforms, Apache-Routing und IONOS-Build prüfen. Deutscher Sprachumschalter ist einzige beabsichtigte sichtbare Änderung. Türkische Slugs erst nach eindeutiger Zuordnung festlegen.
- Phase 3: sämtliche 122 Seitenrouten übersetzen, einschließlich Journalarchiven; Sprache auch in Formularzuständen, ARIA, Consent, Such-/Filterfunktionen, Bildern mit eingebettetem Text, Kalkulator und PDF berücksichtigen. Eigene PHP-Angebotsseite /angebot/ und Kontaktbackend gesondert prüfen. Private Kundenangebote und interne Tools nicht in die öffentliche Sitemap aufnehmen. Preise, Währungen, Steuern, Unternehmensdaten und Rechtstexte nicht eigenmächtig ändern; ungeklärte Geschäfts-/Rechtsfragen dokumentieren.
- Phase 4: türkische Keyword-Zuordnung, Canonicals, wechselseitiges hreflang de/tr nur bei tatsächlich verfügbaren indexierbaren Gegenstücken, Sitemaps, OG/Schema und interne Links. Deutsche SEO-Richtlinien, alte Weiterleitungen, noindex und URL-Parameter schützen.
- Phase 5: unveränderten DE-Baseline-Build gegen aktuellen Kandidaten mit identischen Browsern/Viewports vergleichen; ausschließlich Sprachumschalter als eng begrenzte erwartete Differenz akzeptieren. Neue TR-Ansichten auf Überläufe, Schriftzeichen, Animation, Navigation, Formulare, PDF, SEO und Performance prüfen. Bestehende Tests erweitern (nicht abschwächen): check-routes, check-production-seo, check-quality, check-browser, check-contact-browser, check-pricing, check-brand-motion, check-keyword-strategy; produktionsspezifische Routing- und Buildtests prüfen. Keine echten Formularsendungen ohne kontrollierten Test.
- Phase 6: erst nach grüner Gesamtprüfung veröffentlichen, IONOS-Live-Routen beider Sprachen, Redirects, Canonicals und Sitemap verifizieren; Search Console und Monitoring ergänzen. Google-Indexierung nicht mit Sitemap-Einreichung gleichsetzen.

## Abnahme Phase 1
- Repository-Struktur, Datenquellen, gemeinsames Layout, Routing, Build/QA und relevante Backend-Einstiegspunkte gelesen; Inventar und Ausgangscommit gesichert.
- Keine produktiven Dateien oder Workflows geändert. Keine TR-Seiten angelegt.
- Noch offen: neue vollständige lokale Builds/Screenshot-Aufnahmen vom exakten Ausgangscommit und aktuelle Live-Stichprobe. Vor Designänderungen bzw. spätestens im Phase-5-Regressionsgate nachholen. Connector-Zugriff allein führt keine Browser-/Buildtests aus.
