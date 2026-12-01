# Startseite – Ansatz: Korrektur des Bildstapels (01.12.2026)

- Originale drei Karten und horizontale Fortschrittslinie aus bf73a1c wiederhergestellt (Kartenmarkup bis auf die ausschließlich im statischen Fallback sichtbaren Bilder identisch; originale CSS-Regeln nicht überschrieben).
- Bilder oberhalb der Linie rechts neben der Überschrift. Diagnose bleibt sichtbar, Konzept und Umsetzung fahren jeweils versetzt davor. Scrollfortschritt steuert Ein- und Ausfahrt direkt, einschließlich Rückwärtsbewegung. Keine Änderung an den drei freigegebenen WebP-Dateien.
- Mobil, geringe Höhe, deaktivierte Animation und ohne JS: normale Kartenfolge mit Bildern, kein abgeschnittener Inhalt.
- Separater Browsercheck mit 1440×900, 1024×768 und 390×844; prüft sichtbare frühere Ebenen, Z-Order, tatsächliche Überlappung, umgekehrte Reihenfolge, Original-Dreispaltigkeit, Bildabmessungen und Reduced Motion. Screenshots zur manuellen Prüfung. Bestehende QA-Gates unverändert.
- Freigabe: Erst nach tatsächlich erfolgreicher gezielter Prüfung und visueller Kontrolle zur Veröffentlichung bereit; ältere SEO-Scope-Abweichungen separat betrachten, nicht durch Lockerung beheben.
