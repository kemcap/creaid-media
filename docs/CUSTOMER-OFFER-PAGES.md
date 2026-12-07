# Persönliche Kundenangebotsseiten

## Zweck

CreAid-Media kann über den geschützten Pricing Manager persönliche, interaktive Angebotsseiten mit eigenem Zugriffstoken erzeugen. Die öffentliche Angebotsseite ist eine generische PHP-Vorlage; Kundendaten und Preis-Snapshots werden getrennt davon im geschützten IONOS-Verzeichnis gespeichert.

## Routen

- Kundenansicht: /angebote/?t=<64-stelliger-zufälliger-token>
- Interne Verwaltung: /intern/pricing/customer-offers.php
- Die Verwaltung verwendet dieselbe authentifizierte Session wie der Pricing Manager.
- Ein Link kann jederzeit intern widerrufen werden.

## Datenschutz und Ablauf

- Tokens werden mit 256 Bit Zufall erzeugt. Gespeichert wird nur der SHA-256-Hash des Tokens.
- Angebotsdatensätze liegen unter /intern/pricing/private/customer-offers/; das Verzeichnis ist zusätzlich per .htaccess gesperrt.
- Die Kundenansicht setzt noindex, noarchive, no-store, no-referrer und X-Frame-Options: DENY.
- Standardgültigkeit: 30 Tage; die Verwaltung erlaubt 7 bis 60 Tage.
- Abgelaufene Links werden beim Aufruf sofort ungültig und der Datensatz wird bei diesem Aufruf gelöscht.
- Ein täglicher GitHub-Actions-Lauf entfernt zusätzlich alle abgelaufenen Datensätze, auch wenn sie nicht erneut aufgerufen werden.
- Ein Administrator kann Links vor Ablauf widerrufen.

## Aktueller Angebotsstand

Die Vorlage speichert Preis-Snapshots beim Erstellen des Links. Änderungen an späteren Vorlagenpreisen ändern bereits erstellte Angebote nicht.

- SEO & GEO: Kompakt 156 €, Plus 280 €, Premium 360 € pro Monat.
- Social Media: Kompakt 199 €, Plus 349 €, Premium 549 € pro Monat.
- SEO-Stückpreise: 39 €, 35 €, 30 €.
- SEO-Vorteile: Plus 32 € / Monat; Premium 108 € / Monat gegenüber 39 € pro Artikel.
- Social-Vorteile: Plus 49 € / Monat; Premium 48 € Preisvorteil plus zwei Reels aus bereitgestelltem Material.
- Zusätzlicher Kombi-Rabatt: 5 % auf die ausgewählten Monatsleistungen, wenn beide Leistungsbereiche aktiviert sind.
- Plus wird in beiden Leistungsbereichen als Unsere Empfehlung hervorgehoben.
- Preise sind netto. Die einmalige SEO-Einrichtung ist in diesem Angebotsstand nicht enthalten.

## Betrieb

Der Installer aktualisiert ausschließlich die zwei Angebots-Endpunkte, die Angebots-.htaccess und die private Verzeichnisregel. Bestehende Kundendatensätze werden nicht überschrieben. Vorhandene unbekannte Dateien oder unerwartete Zielinhalte führen zum Abbruch.

Die tägliche Bereinigung entfernt ausschließlich reguläre Dateien mit 64-stelligem Hashnamen und gültigem, abgelaufenem expiresAt. Fehlerhafte Datensätze bleiben unangetastet und werden gezählt, nicht ausgegeben.
## Integrierte Angebotsverwaltung

Neue modulare Kundenlinks werden aus einer freigegebenen Version in **Angebotsverwaltung** erzeugt und als Schema-2-HTML ausgeliefert. Das bestehende Angebotssystem verwaltet den abgeleiteten Kundensnapshot. Das interne Angebot bleibt in `offers-v1.php` der führende Datensatz. Die Installationsprüfung liefert die Mastervorlage und das PHP-Modul geschützt aus.

Die Integration nutzt das bestehende Datenformat mit optionalen neuen Feldern. Frühere Datensätze bleiben lesbar. Vor einer Freischaltung sind eine verfügbare Sicherung und Rücksicherung der Angebotsdaten, Testfälle mit realistischen Projekt- und Jahrespositionen sowie die Prüfung des geplanten Bereinigungslaufs im Zielhosting erforderlich. Die Abschaltung eines aktiven Kundensnapshots entfernt dessen Zugriff, während die interne Version erhalten bleibt.
