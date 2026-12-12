# CreAid-Media: Deployment Performance Roadmap V3.1–V4

Stand: 12.12.2026. Entwurf für PR #68. Produktionsfreigabe erst nach isolierter Messung und Prüfung.

## 1. Ziel und Messbasis

Zeit zwischen beauftragter Git-Änderung und erster verifizierter Live-Antwort minimieren; gesamte Workflow-Dauer und Dauer bis zur fertigen Rückfallsicherung separat ausweisen. Nicht die Zahl der Tests optimieren, sondern die Zahl unnötiger Netzwerkoperationen, Builds und redundanter Arbeit. GitHub bleibt verbindliche Versionsquelle, IONOS bleibt zunächst Produktionshost, Eleventy und bestehende SEO-/Backend-Schnittstellen bleiben erhalten.

PR #67: regulärer SSI-Footer-Lauf mit 244 TR/EN-Seiten: 1483,51 s Uploader, 1690 s Workflow, 297,32 s Planung, rund 751 s SSI-Staging, rund 360 s statischer Schreibpfad, 74,76 s Verifikation. Eleventy meldete 0,82 s DE und 2,14 s mehrsprachig. Historische statische Uploader: 694,05 / 786,80 s, anderer Änderungsumfang; keine identische A/B-Messung. Erste isolierte Gegenprobe scheiterte an einer lokal schreibgeschützten Datei vor SFTP; korrigierter Lauf 48970019503. Keine geschätzte Zeit als Messwert ausgeben.

## 2. V3.1 – implementierte Erweiterung des vorhandenen Fast Deploy

- Der Asset-Schnellpfad bleibt unverändert: genehmigte unabhängige Medien und Quick-Tweaks.
- Neue SSI-Komponentenkandidaten: ausschließlich kleine Änderungen bestehender Header-, Footer-, Kontaktleisten-, CTA- und Sprachpicker-Templates. Maximal vier Dateien und 80 geänderte Zeilen; Löschung, Umbenennung, neue Datei oder gemischter Change ausgeschlossen.
- Die statische QA-Klassifikation bleibt zunächst B für globale Komponenten. Sie kann weiterhin Browser-, Struktur- und Sprachprüfungen verlangen. Die Pipeline baut das geprüfte Artefakt einmal und prüft dessen Digest. Schnellpfad ist keine freie Umgehung der QA.
- Der Remote-Plan qualifiziert nur, wenn SSI bereits aktiv ist und sich die gesamte Routing-Konfiguration bis auf den Versionszeiger nicht ändert; ausschließlich vorhandene, genehmigte HTML-Seiten und Routing-Datei dürfen betroffen sein. Unbekannte oder komplexere Änderungen bleiben im Standardpfad.
- Invariante: jedes unveränderliche SSI-Objekt wird initial vollständig byteverifiziert. Der geschützte vorhandene Deployment-State enthält zusätzlich SSI-Dateifingerprints (Pfad, Größe, mtime, SHA-256). Bei qualifizierten Komponentenupdates können passende bereits verifizierte Dateien ohne erneutes Lesen des Inhalts übernommen werden. Schutzregeln, neue Dateien und Metadatenabweichungen werden weiterhin vollständig geprüft. Standardläufe lesen SSI-Inhalte weiterhin vollständig. Der State ist kein kryptografischer Nachweis gegen einen Angreifer mit SFTP-Schreibrechten; Live-Byteparität und regelmäßiger Vollabgleich bleiben erforderlich.
- Mehrfach abgefragte Locale-Verzeichnislisten werden innerhalb eines Laufes wiederverwendet. Keine Verzeichnisprüfung entfällt.
- Bestehende statische Fallback-HTMLs werden auf bis zu drei separaten SFTP-Kanälen mit Rollback-Backup und atomarem Ersetzen geschrieben. Alle Worker müssen beendet sein, bevor Aktivierung oder Fehlerbehandlung erfolgt. Routing-Zeiger bleibt letzter Publikationsschritt. Kanalaufbaufehler vor Schreibvorgängen führen auf den bestehenden seriellen Pfad.
- Erfasst werden Fast-/Standardroute, SSI-Staging-Dauer, Anzahl geprüfter/recycelter/neuer Objekte, parallele Fallback-Schreibdauer, Dateien/Bytes und Gesamtlaufzeit. Bestehende 366-seitige HTTP-Parität, Cache-/Kontakt-/Zugriffs-/SEO-Prüfungen und Rollback bleiben erhalten.
- Die erste Veröffentlichung baut das SSI-Inventar auf und kann noch Minuten dauern. Ein kalter Test darf nicht als warmer Test ausgegeben werden. Ohne vertrauenswürdigen State keine Abkürzung.
- PR #68 hat keinen Produktionsmerge. Vor Freigabe: vollständige CI, isolierter Warm-/Kaltlauf, Fehlereinspritzung beim Schreiben und bei der HTTP-Verifikation, Bestätigung dass Hauptdomain, private Endpunkte, Angebotsgenerator, Pricing, SEO und Rollback unverändert bleiben.

## 3. V3.2 – echte komponentenbasierte Sofortveröffentlichung (Entwurf)

Die verbleibende technische Einschränkung: auch bei einer reinen Footer-Änderung schreibt V3.1 weiterhin 244 Rückfallseiten. 7,8 MB plus Hunderte SFTP-Roundtrips. Ziel ist ein vollständiger atomarer Versionswechsel bei minimalen Nutzdaten und ein konsistenter Rückfallstand ohne synchrone Vervielfachung.

A. Bevorzugte nächste Architektur: versionierte, unveränderliche statische Rollback-Snapshots und aktive SSI-Releases. Für jedes Release dokumentieren wir Commit, Build-Digest, SSI-Map, Shell-Inventar, statischen Snapshot und vorherigen funktionsfähigen Release. Neue Fragmente vorab stage'n, sicher aktivieren, ausgewählte repräsentative Live-Checks, bei Fehler Zeiger zurück. Statische Wiederherstellung aus der letzten nachgewiesenen konsistenten Version muss immer möglich sein. Eine neue Version darf nicht als vollständig rollbackfähig markiert werden, solange ein notwendiger Snapshot fehlt; expliziter Zustand pending/active/verified/reconciled. Alte Snapshots werden nicht während des Deploys gelöscht. Wenn statisches Fallback zunächst die vorherige Version ist, muss der Rollback bewusst die gesamte vorige Version bedienen (nicht neue SSI mit alten Fallbacks mischen). Keine stille Verzögerung des aktuellen Sicherheitsstandes.

B. Inhaltsadressierte einzelne Page-Shells: heutige Shell-Version bindet die gesamte 366er-Inventarliste an einen Pfad. Eine einzige Seitenänderung kann dadurch einen neuen gesamten Shell-Namespace erzeugen. Künftige Route-Map verweist auf einzelne unveränderliche Shell-Hashes; unveränderte Seiten bleiben an ihrem Objekt. URL-, Header-, Redirect-, SSI-Schutz- und Apache-Subrequest-Regeln müssen identisch bleiben. Das beschleunigt einzelne Texte, Artikel, Metadaten und kleinere Layoutupdates. Separater Architekturprototyp und Migrations-/Rückrolltest nötig.

C. Serverseitiges Batch-Deployment: falls IONOS einen zulässigen SSH-/CLI-Weg bereitstellt, ein signiertes kleines Release-Archiv übertragen und serverseitig hashen, entpacken, prüfen, atomar umschalten. Wenn kein CLI möglich ist: eng begrenzter PHP-Deployment-Endpunkt als separate optionale Lösung. Kein allgemeiner Dateimanager, keine Shell-Ausführung, keine Zugriffsmöglichkeit auf Pricing/API/Offers/Secrets. Authentifizierung mit kurzlebigen Signaturen, Replay-Schutz, Pfad-Allowlist, Signaturprüfung, maximale Paketgröße, atomare Dateioperationen, Audit, Sperre, Rollback; nur getrenntes Servicekonto und nach unabhängiger Sicherheitsprüfung. Keine Annahme, dass Shared Hosting diese Fähigkeiten bereits unterstützt. Reicht reines SFTP, bevorzugen wir das risikoärmere Modell.

## 4. V3.3 – schnellere Prüfung statt weniger Sicherheit

Kleinste literale Textänderungen an bestehenden Seiten: strukturelle/SEO-Diff-Prüfung, Links nur bei geänderten Links, repräsentativer HTTP-Test; bei globalen Komponenten DOM-Struktur/Sprachen, betroffene Darstellungszustände, Stichproben auf Mobil/Desktop. Code, JS-Interaktion, Navigation/Routing, Datenmodell, Preise, Formular, Backend, Abhängigkeiten und Security: Standard oder Full, keine Ausnahmen. Vollständige nachgelagerte QA regelmäßig zusätzlich, niemals Ersatz für obligatorische Security- oder fachliche Checks vor Veröffentlichung. Bei Regression automatische Sperre bzw. klar definierter Rollback. Kein stilles Publizieren, wenn Branch, Build oder aktiver Remote-Release auseinanderlaufen.

Eine exakt geprüfte PR-Artefakt-Version kann nach Merge wiederverwendet werden, wenn Tree-Hash, Build-Inputs, Toolchain, Konfiguration und Provenienz identisch sind; andernfalls Neubuild. Keine Übernahme unvertrauenswürdiger PR-Artefakte in privilegierte Jobs. Keine ungeprüften Secrets in PR-Workflows. Runner-Queue und Tool-Setup separat messen.

## 5. Weitere Alternativen

| Ansatz | Potenzial | Risiko / Entscheidung |
|---|---|---|
| Bestehendes SSI + optimiertes SFTP | Schnell umsetzbar, kompatibel | V3.1 zuerst abnehmen; Netzwerkroundtrips bleiben |
| Atomare fragmentbasierte Releases + einzelne Shell-Objekte | Höchster Nutzen ohne Technologie-/Hostwechsel | V3.2 bevorzugen, isoliert prototypisieren |
| SSH/CLI oder Batch-Paket | Wenige Netzwerkroundtrips, serverseitige Verifikation | IONOS-Tarif/Fähigkeiten und sichere Sperre vorher prüfen |
| Privater Direct-Deploy-MCP | WordPress-ähnlicher Arbeitsfluss, niedriger Bedienaufwand | MCP nur als Auslöser für denselben validierten Release-Service; keine direkten willkürlichen Produktionsdateiänderungen |
| Headless CMS / strukturierte Inhalte | Schnelle Redaktion, bessere Übersetzungsverwaltung | Option für Journal/Content; zusätzlicher Dienst und Cache-/Build-Strategie; kein Zwang zu WordPress |
| Statisches Edge-Hosting mit atomaren Releases | Schnelle globale Publikation, CDN, Vorschau | Separates Hosting, Kosten, Kontakt-/Pricing-/Offer-Backend, DNS/SEO/Datenschutz und Migrationsrisiko prüfen |
| PHP/Twig oder dynamisches Rendering | Änderungen an einzelnen Templates direkt nutzbar | Laufzeitabhängigkeit, Cache und neue Sicherheits-/Wartungslast; kein Komplettumbau nur wegen des Deployments |

## 6. Abnahmematrix und Ziele (keine gemessenen Werte)

Mindestens drei Wiederholungen je Variante, gleicher Commit-Diff, Cache-Profil, Runner-Region und vergleichbarem Ausgangsstand. Kalt und warm getrennt; Median und Spannweite. Änderungen: unsichtbarer Footer-Kommentar TR/EN, echte kleine sichtbare Footer-Textänderung, Header-Linkänderung, eine Textseite, einzelnes Bild, neue Journal-Seite, Routingänderung, Backendänderung. Negative Tests: Mischänderung, geänderte Shell, fehlender State, manipulierte Metadaten, Kanalfehler, Schreibfehler, HTTP-Mismatch, stale main, ungültige Zugangsdaten. A/B vor/nach auf isoliertem Ziel mit gleichem Schutz; Baseline-Run nicht verändern. Keine Produktionsdaten kopieren außer freigegebenen öffentlichen Artefakten.

Erfassen: Queue, Build, QA, Verpackung, SFTP-Planung, Objekt-Inventar und Bytes gelesen, Staging, Fallback-Backups, Nutzdaten geschrieben, Zeigerwechsel, erste erfolgreiche Live-Antwort, alle Live-Checks, Rollback und Gesamtzeit. Separat messen, wann eine Änderung sichtbar und wann das Release vollständig abgeschlossen ist.

Ziele: V3.1 messbar schneller als PR #67 bei unveränderten Sicherheitsgarantien; keine garantierte Sekundenangabe. V3.2 möglichst 10–60 s ab vorbereitetem Artefakt für echte kleine Fragmentänderungen, GitHub-Queue/Build separat. Standardupdates möglichst 1–3 min, vollständige Sicherheits-/Architektur-Releases nach notwendigem Prüfaufwand. Diese Werte sind Entwicklungsziele; erst nach kontrolliertem Benchmark als erreicht kennzeichnen.

Reihenfolge: isolierter Referenzbenchmark → PR #68 CI + isolierter Optimierungsbenchmark → Entscheidung über Freigabe → V3.2 Prototyp → V3.3 gezielte QA-Reduktion → optionaler Direct-Deploy-MCP. Keine produktive Umstellung allein aufgrund von Zielwerten.
