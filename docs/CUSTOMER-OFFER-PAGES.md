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

## Preis- und Angebotsdaten

Die Paketpreise werden bei jeder Angebotserstellung durch einen angemeldeten Administrator eingegeben und ausschließlich im geschützten Angebotsdatensatz gespeichert. Der öffentliche Quellcode enthält keine kundenspezifischen Namen oder Preiswerte.

- SEO & GEO: Stückpreis je Artikel für Kompakt, Plus und Premium.
- Social Media: monatlicher Paketpreis für Kompakt, Plus und Premium.
- Mengen-/Stückpreisvorteile werden beim Erstellen automatisch berechnet und direkt unter den jeweiligen Paketpreisen ausgewiesen.
- Plus wird als „Unsere Empfehlung“ hervorgehoben.
- Zusätzlicher Kombi-Rabatt: 5 % auf die ausgewählten Monatsleistungen, wenn beide Leistungsbereiche aktiviert sind.
- Eine optionale einmalige SEO-Einrichtungsgebühr wird separat ausgewiesen und nicht in den monatlichen Kombi-Rabatt einbezogen.
- Preise werden als Snapshot gespeichert; spätere Änderungen an anderen Angeboten verändern bereits erstellte Angebote nicht.

## Betrieb

Der Installer aktualisiert ausschließlich die zwei Angebots-Endpunkte, die Angebots-.htaccess und die private Verzeichnisregel. Bestehende Kundendatensätze werden nicht überschrieben. Vorhandene unbekannte Dateien oder unerwartete Zielinhalte führen zum Abbruch.

Die tägliche Bereinigung entfernt ausschließlich reguläre Dateien mit 64-stelligem Hashnamen und gültigem, abgelaufenem expiresAt. Fehlerhafte Datensätze bleiben unangetastet und werden gezählt, nicht ausgegeben.