# CreAid-Media · Multilingual Masterplan V1.1 (DE/TR/EN)

Stand 06.12.2026. Ergänzt [V1.0](MASTERPLAN-V1.0.md); der Ausgangscommit und sämtliche Schutzregeln bleiben verbindlich.

| Phase | Umfang |
|---|---|
| 1 | Bestandsaufnahme: 122 deutsche Routen, davon 40 Seiten, 62 Artikel, 20 Archive. |
| 2 | DE/TR-Infrastruktur, abgenommen mit Commit 253b669624af75beae5e10b8c0f45f3a8f4d97fc. |
| 2.1 | Englisch als dritte Sprache in derselben Architektur; /en/ und /en/web-design/ als isolierte technische Piloten. |
| 3 | Vollständige professionelle Übersetzung aller 122 Routen je Sprache: 122 TR und 122 EN. Alle Inhalte, Metadaten, Datenmodelle, Navigation, Portfolio, Journal, Formulare, Consent, JavaScript-Texte, Preisrechner und PDF-Ausgabe. |
| 4 | Eigenständige TR- und EN-Keyword-Strategien, hreflang de/tr/en, Canonicals, Sitemap, strukturierte Daten und interne Links. |
| 5 | Desktop/Mobile, Browser, funktionale und visuelle Endabnahme aller drei Sprachen. |
| 6 | Veröffentlichung erst nach erfolgreicher Gesamtprüfung; Search Console und Monitoring für die gewählten Origins. |

## Zwischenphase 2.1
- 122 Seitenschlüssel erhalten je ein zusätzliches EN-Feld. Zwei EN-Pilotseiten, englisches Header-/Footer-Wörterbuch und Sprachwechsel auf tatsächlich vorhandene Gegenstücke; keine fiktiven Seiten.
- Englisch verwendet zunächst internationales Englisch mit britischer Schreibweise (en_GB für OG, HTML lang=en); Zielregion und endgültige SEO-Strategie in Phase 4 prüfen.
- Türkische und englische Domainziele getrennt konfigurierbar; im lokalen Build /tr/ und /en/. Keine Domain gekauft oder festgelegt.
- Opt-in: CREAID_MULTILINGUAL_PREVIEW=1 npm run build → dist-multilingual-preview. Alter CREAID_TR_PREVIEW-Schalter bleibt als Alias erhalten. Standardbuild dist enthält keine Sprachentwürfe, kein Sprachwechsel; Release-Review und Sprachvorschau unvereinbar.
- Unveränderter DE-HTML-Vergleich; Vorschau erlaubt ausschließlich zusätzliche Sprachwechsel-Links. Vier fremdsprachige Piloten mit noindex, Canonical, Sprachmetadaten und Gegenlinks prüfen.
- Übersetzungen in Phase 3 in sinnvollen Paketen bündeln; schnelle lokale/isolierte Inhalts-, Routing- und Strukturchecks zwischen Paketen, vollständige vorhandene Qualitätsgates bei gemeinsamen Templates, Funktion/Design und Phasenabschluss. Die bestehenden verpflichtenden GitHub-Gates werden hier nicht abgeschwächt. Ein gezieltes Workflow-Routing für reine Übersetzungsänderungen ist noch zu implementieren und zu testen.

## Abnahmekriterien Phase 3
- 244 zusätzliche vollständige Routen (40 Seiten, 62 Artikel, 20 Archive pro Sprache), keine Platzhalter, keine unmarkierten DE-Fallbacks.
- Funktionsumfang und bestehendes Design entsprechen dem Original; keine eigenen Preise, Währungsumrechnungen, Steuerregeln oder unbestätigten Rechtsbehauptungen. Rechtliche und kommerzielle Zielmarktentscheidungen gesondert dokumentieren.
- Kein Merge und kein IONOS-Deployment bis Phase 6; private Kundenangebote und interne Tools bleiben geschützt.
