# CreAid-Media Angebotsvorlage V1.0

**Verbindliche Mastervorlage für interaktive individuelle Kundenangebote.** Designreferenz ist die freigegebene V16 (07.12.2026). Bestehendes Kundenangebot bleibt ein unveränderlicher Snapshot. Kein Kunde und kein Sonderpreis wird aus diesem Snapshot in neue Angebote kopiert.

## Verwendung
1. Vor Beginn diese Datei, `master-template.html` und `config.example.json` lesen. Dem Auftraggeber mitteilen: „Ich verwende die zentrale CreAid-Media-Angebotsvorlage V1.0.“
2. Aktuell **veröffentlichten** Preiskatalog (Pricing Manager, nicht bloß ggf. veraltete GitHub-Fallbackpreise in `src/_data/pricing.json`) und internen Leistungskatalog prüfen. Quelle/Stand in `priceSource` dokumentieren. Bei Abweichungen nichts raten. Pakete, Mengen, Preise in Cent, Leistungsbeschreibungen und Rabatte explizit konfigurieren. Kundendatei außerhalb des öffentlichen Repositorys speichern.
3. `config.example.json` kopieren und ausfüllen. `approved` erst auf true setzen, wenn Inhalte, Preise, Steuerregel und Rabatte bestätigt sind. Die 5/5/5-Rabattregeln sind konfigurierbare V16-Startwerte, keine neue allgemeine Preisfreigabe. Standard: persönlicher Rabatt 0 %, Reverse Charge aus, 30 Tage Gültigkeit. Reverse Charge nur bei bestätigter Anwendbarkeit, „netto = brutto“ ausschließlich bezogen auf Zahlung an CreAid-Media.
4. `python3 templates/angebote/render.py --self-test` und `python3 templates/angebote/render.py /privat/kunde.json /privat/angebot.html` ausführen. Die generierte HTML-Datei ist ein selbständiger Snapshot. JavaScript-Syntax, alle 64 Auswahl-/Laufzeit-/Zahlungszustände, mobile/desktop Darstellung, Tastatur, Rabatte, Mengen und Anfrage-Dialog prüfen. Kein Versand ohne Freigabe.
5. Bei Veröffentlichung das bestehende befristete Kundenangebotssystem unter `backend/customer-offers/` benutzen. Schema 2 unterstützt HTML-Snapshots, serverseitige Ablaufprüfung und tägliche Löschung; die geschützte Standard-Adminoberfläche erzeugt bislang Schema 1, ein generischer Upload für Schema 2 ist noch nicht integriert. Ablauf ab tatsächlicher Freischaltung serverseitig speichern; Noindex/No-store, Zugriff und Ablaufdatum live verifizieren. Keine privaten Angebote in öffentliche Git-Historie schreiben. Keine automatische Veröffentlichung durch render.py.

## Design- und Funktionsregeln
- V16-Layout mit bündigen Desktop-Spalten, unabhängigen Scrollflächen, mobilem natürlichem Scrollen, Original-Logo, Corporate Magenta, Punktanimation und synchroner Reflexion beibehalten.
- Alle abgestimmten Leistungsbeschreibungen vollständig je Karte erhalten; reine UI/UX-Korrekturen ändern keine Inhalte.
- Paketpreise und Einzelpreise aus den konfigurierten Daten ableiten, Mengenrabatt gegen Kompakt-Einzelpreis. Reels bei Social Media nicht als reguläre Posts/Stories im Mengennenner zählen. Rabattfolge: Kombi → Laufzeit → Zahlung → persönlicher Rabatt; pro Stufe in Cent runden. Keine doppelte Rabattierung.
- Rabattdetails standardmäßig offen; Steuerdetails eingeklappt. CTA sendet keine Anfrage automatisch.
- V1.0 unterstützt SEO/GEO und Social Media (je drei Pakete, beide Kategorien optional), 6/12 Monate und monatlich/einmalig. Für andere Leistungen die Datenstruktur und Texte gezielt erweitern, das Design nicht neu erfinden. Nicht benötigte Gruppen ausblenden; abweichende Leistungen und Paketstruktur ausdrücklich prüfen.
- Änderungen an Mastervorlage, Datenmodell und Preislogik in CHANGELOG dokumentieren. Bereits veröffentlichte Snapshots bleiben unverändert.

## Wiederfinden
Diese Datei ist über die Root-AGENTS.md verbindlich registriert. GitHub benachrichtigt keine beliebigen neuen ChatGPT-Chats automatisch. In neuen Chats das Projekt „Werbeagentur“ verwenden oder ausdrücklich diese Repository-URL angeben.

## Modulare Angebote in der Angebotsverwaltung

Im Pricing Manager unter **Angebotsverwaltung** ein Angebot erstellen und Positionen aus dem Katalog hinzufügen. Positionen mit demselben Namen im Feld **Paketgruppe** werden als Alternativen angezeigt. Bei leerer Gruppe ist die Position enthalten. Projektbezogene Positionen unterstützen eine eigene Fälligkeit oder einen Meilenstein. Im Entwurf lassen sich Zahlungsrhythmus, Laufzeit, Zahlungsbedingungen, Positionsrabatte und Angebotsrabatt einstellen.

Der geschützte PHP-Endpunkt rendert Schema 2 aus derselben Master-HTML. V16-Kundenvorschau prüfen, den Entwurf intern freigeben und anschließend den Kundenlink ausdrücklich veröffentlichen. Der Link wird einmal zur Übernahme ausgegeben. Preis- oder Inhaltsänderungen erfordern einen neuen Entwurf. Eine Linkverlängerung ändert die Konditionen des Angebots nicht und ist auf dessen Gültigkeitsdatum begrenzt. Freigegebene HTML-Snapshots werden in der vorhandenen privaten Linkablage verwaltet. Der Python-Renderer unterstützt weiterhin den bisherigen Schema-1-Dateiablauf.
