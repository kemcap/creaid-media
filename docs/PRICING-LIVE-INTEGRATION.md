# Pricing Manager – Live-Preistafeln

## Datenfluss

Die öffentlichen Preistafeln behalten ihre redaktionellen Inhalte und statischen Fallback-Werte aus `src/_data/pricing.json`. Die festen Zuordnungen liegen separat in `src/_data/pricingBindings.json`. Das Skript `src/assets/pricing-live.js` liest nach dem Laden die veröffentlichte öffentliche Schnittstelle `/intern/pricing/catalog.php`.

Die Synchronisierung ist bewusst auf die öffentliche Freigabe begrenzt:

- Es werden ausschließlich Pakete mit `website: true` verwendet.
- Ein Paket ohne aktive Veröffentlichung oder ohne Website-Freigabe wird in der zugeordneten Preistafel ausgeblendet.
- Die interne Abrechnung wird ausschließlich je Paket über `billing.mode` (`flat` oder `unit`) festgelegt. Sie steuert auch die Mengenberechnung.
- `priceMode` beschreibt nur die öffentliche Darstellung: `fixed`, `from`, `request` oder `quantity`. `from` und `request` überschreiben nicht die interne Abrechnungsgrundlage.
- Bei `billing.mode: unit` enthält `quantity` die Einheit, Vorgabemenge sowie `customerSelectable` und den optionalen Kunden-Mengenbereich.
- Bei `request` oder fehlendem Preis erscheint „Auf Anfrage“; bei `from` erscheint ein „ab“-Preis.
- Der Endpunkt wird ohne Browser-Cache abgefragt. Wenn er nicht erreichbar ist oder keine aktive Veröffentlichung vorliegt, bleiben die redaktionellen Fallback-Werte sichtbar.
- Es werden keine internen Kosten, Margen, Entwürfe oder Notizen aus dem Manager geladen.

## Zuordnungen

| Öffentliche Gruppe | Manager-Leistung |
| --- | --- |
| Allgemeine Webdesign-Pakete | `web` |
| Conversion-Pakete | `conversion` |
| Ads-Einrichtung | `ads-setup` |
| Monatliche Ads-Betreuung | `ads-care` |
| Wartung | `maintenance` und `maintenance-year` |
| Zusatzmodule | `whatsapp`, `popup`, `hours`, `maps`, `gbp`, `faq`, `team`, `team-upgrade`, `blog-setup`, `blog-extra`, `languages` |

Die Zuordnung erfolgt über feste Service- und Paket-IDs, nicht über sichtbare Namen.

## Bewusst noch nicht synchronisierte Gruppen

- **SEO-Blogpakete:** Die Website zeigt Starter/Wachstum/Dominanz. Der Manager-Datensatz „SEO & GEO“ verwendet derzeit andere Paketnamen und ist als Prüfung offen markiert. Keine automatische Preiszuordnung, bis Leistungsumfang und Freigabe abgeglichen sind.
- **Arztpraxen und Immobilienmakler:** Die branchenspezifischen Pakete haben eigene Leistungsbeschreibungen und bleiben unabhängig von den allgemeinen Webdesign-Paketen.

## Veröffentlichung

Änderungen im Pricing Manager werden erst nach Speichern und ausdrücklicher Live-Veröffentlichung sichtbar. Der Website-Abgleich erfolgt anschließend clientseitig; ein erneuter Eleventy-Build ist für reine Preisänderungen nicht erforderlich. Änderungen an dieser Integration werden separat geprüft und erst nach Freigabe in `main` übernommen.
