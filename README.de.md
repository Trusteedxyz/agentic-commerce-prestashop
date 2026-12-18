[English](README.md) | [Español](README.es.md) | [Français](README.fr.md) | **Deutsch**

# Trusteed AgenticTools für PrestaShop

KI-Agenten sind eine neue Art von Online-Käufern. Mit Trusteed, dem Netzwerk, das Unternehmen und Agenten verbindet, können sie zu Ihren Bedingungen in Ihrem Shop einkaufen.

- Legen Sie Ihre Geschäftsregeln fest: wer kaufen darf, bis zu welchem Betrag, welche Kategorien Sie Agenten nicht anbieten, Preisgrenzen, Lagerbestände, die Sie vor betrügerischen Agenten schützen, und mehr.
- Erhalten Sie signierte Belege. Jeder Kauf, den ein Agent per MCP über Trusteed tätigt, erzeugt einen kryptografisch signierten, überprüfbaren Beleg, in dem jede spätere Änderung seines Inhalts erkannt wird. Er hält fest, was der Agent getan hat; für sich allein ist er keine qualifizierte elektronische Signatur und kein qualifizierter Zeitstempel, sodass er kein fertiger Streitfallnachweis für eine Bank oder ein Gericht ist.
- Sehen Sie, was Agenten tun: wie viel sie ausgeben, was sie kaufen und wie oft.
- Sperren Sie Agenten, die gefährlich wirken oder Probleme verursachen.
- Nehmen Sie Käufe in digitalen Währungen über das X402-Protokoll an.
- Lassen Sie Agenten und Händler direkt miteinander handeln, Peer-to-Peer.
- Prüfen Sie, ob Agenten heute wirklich in Ihrem Shop einkaufen können: Das Agent-Readiness-Dashboard zeigt drei unabhängige Ansichten (was andere sagen, was Sie versprechen im Vergleich zu dem, was Sie tun, und was wir beobachtet haben) und fasst sie nie zu einem Gesamtwert zusammen.

## Videoanleitung

Eine Einführung in das Modul: Installation, Verbindung Ihres Shops und Nutzung aller Bereiche (Video auf Englisch).

[![Videoanleitung ansehen (auf Englisch)](https://img.youtube.com/vi/cJAefKjvIn4/maxresdefault.jpg)](https://youtu.be/cJAefKjvIn4)

[Englisch (English)](https://youtu.be/cJAefKjvIn4)

## Screenshots

| Start                                       | Trust Score                                              | Merchant Center: Bestellungen                             |
| ------------------------------------------- | -------------------------------------------------------- | ---------------------------------------------------------- |
| ![Start](screenshots/01-home-dashboard.png) | ![Trust Score](screenshots/02-trust-score-breakdown.png) | ![Bestellungen](screenshots/03-merchant-center-orders.png) |

| Merchant Center: Zahlungsmethoden                         | Merchant Center: Zertifizierungen                                     | Meine Verkäufe                                        |
| ---------------------------------------------------------- | ---------------------------------------------------------------------- | ----------------------------------------------------- |
| ![Zahlungen](screenshots/03b-merchant-center-payments.png) | ![Zertifizierungen](screenshots/04-merchant-center-certifications.png) | ![Meine Verkäufe](screenshots/05-my-sales-orders.png) |

| Trust Receipts (Meine Verkäufe → KI-Verkäufe)      | Agenten                               |
| -------------------------------------------------- | ------------------------------------- |
| ![Belege](screenshots/06-my-sales-ai-receipts.png) | ![Agenten](screenshots/07-agents.png) |

| Beleg-Detail: Download als ZIP                                 | Agent Readiness                                        |
| --------------------------------------------------------------- | ------------------------------------------------------ |
| ![Beleg-Download](screenshots/08-my-sales-receipt-download.png) | ![Agent Readiness](screenshots/09-agent-readiness.png) |

Jeder Kauf, den ein Agent per MCP über Trusteed tätigt, erzeugt einen signierten Vertrauensbeleg (Trust Receipt), einen Datensatz, in dem jede spätere Änderung erkannt wird, der unter **Meine Verkäufe → KI-Verkäufe** aufgeführt wird. Mit einem Klick auf eine Zeile sehen Sie die Details: Agenten-ID, aufgerufenes Tool, Input- und Output-Hashes, JWS. Den Beleg können Sie außerdem als ZIP-Datei herunterladen und als eigenen Nachweis dafür aufbewahren, was der Agent getan hat. Der Beleg ist mit einem Ed25519-JWS signiert, sodass sich jede nachträgliche Änderung seines Inhalts erkennen lässt. Er ist keine qualifizierte elektronische Signatur und kein qualifiziertes Siegel: Dahinter stehen heute weder ein von einem QTSP ausgestelltes Zertifikat noch ein qualifizierter Zeitstempel, deshalb genießt er für sich allein keine Vermutung der Rechtswirksamkeit. Andere Kaufwege (ACP REST, WebMCP, Browser-Zahlung) werden separat gemessen. Die gemessene Abdeckung wird unter /status und /api/v1/health (`trust_receipt_coverage`) veröffentlicht.

## Funktionen

Trusteed AgenticTools vereint Trust Center, Merchant Center, agentische MCP-Tools und Checkout-Durchsetzung in einem einzigen PrestaShop-Modul.

- Trust Center: signierte Trust Receipts, Signaturschlüssel, Audit-Log, Aufschlüsselung des Trust Scores.
- Merchant Center: Bestellungen, Zahlungsmethoden, Agenten, Checkout-Regeln, Zertifizierungs- und NLWeb-Status.
- 5 native MCP-Tools für das PrestaShop-MCP-Server-Add-on (Marketplace-ID 96617): `trusteed_sign_trust_receipt`, `trusteed_verify_agent_signature`, `trusteed_dispatch_payment_acp`, `trusteed_dispatch_payment_ap2`, `trusteed_dispatch_payment_x402`. Agenten (Claude Desktop und andere) können Belege signieren und Zahlungen direkt aus PrestaShop auslösen.
- Checkout-Durchsetzung: Händlerregeln (Höchstbetrag, gesperrte Länder, Geschäftszeiten und mehr) gelten bei jedem Checkout, ob mit Agent oder von einem Menschen.
- Offline-Sicherheitsventil-Evaluator: setzt dieselben universellen Regeln lokal durch, wenn die entfernte Regel-API nicht erreichbar ist, statt pauschal zu erlauben oder zu blockieren.
- Selbstbedienungs-Auto-Registrierung: Registrierung des Shops bei Trusteed mit einem Klick. Sie können Ihre Zugangsdaten auch manuell einfügen.
- Konfigurierbares Verhalten bei Ausfällen: Ist die Regel-API nicht erreichbar und liegt kein aktueller lokaler Snapshot vor, wird das Modul im Modus `balanced` ausgeliefert. Es lässt den Checkout durch und protokolliert diese Entscheidung. Setzen Sie `TRUSTEED_CEL_FALLBACK_MODE` auf `strict`, damit er stattdessen blockiert wird.

## Kompatibilität

| Komponente | Deklarierter Bereich                                         | Tatsächlich getestet gegen                                                                    |
| ---------- | ------------------------------------------------------------ | --------------------------------------------------------------------------------------------- |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` in `trusteed.php`) | 8.2.0 (alle Screenshots in diesem README; noch kein automatisiertes E2E für andere Versionen) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                                                                      |

Der Bereich 8.0.0–9.99.99 ist das, was das Modul dem PrestaShop-Modulmanager _deklariert_.
Er wurde außerhalb von 8.2.0 nicht durchgängig getestet. Es gibt noch keine CI, die PHPUnit
gegen mehrere PrestaShop-Versionen ausführt; behandeln Sie die Unterstützung von 9.x bis
dahin als unbestätigt.

## Voraussetzungen

- PrestaShop 8.0.0 oder neuer
- PHP 8.1 oder neuer
- Ein Trusteed-Konto ([kostenlos registrieren auf trusteed.xyz](https://trusteed.xyz))

## Installation

### Manueller Upload

1. **Laden Sie die installierbare `.zip`** aus dem neuesten GitHub-Release herunter:
   [**⬇ Neueste Version herunterladen**](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases/latest)
   oder durchsuchen Sie alle Versionen auf der [Releases-Seite](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases).
2. In Ihrem PrestaShop-**Back Office**: **Module → Modul-Manager → Modul hochladen**.
3. Wählen Sie die heruntergeladene `.zip` aus und klicken Sie auf **Dieses Modul hochladen**.
4. Klicken Sie auf **Konfigurieren**.

### Aus dem Quellcode (die Zip selbst bauen)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git
cd agentic-commerce-prestashop
bash bin/build-zip.sh   # erzeugt dist/trusteed-agentic-commerce-prestashop-<version>.zip
```

Das Modul enthält einen PSR-4-Fallback-Autoloader für den Namespace `Trusteed\` und läuft deshalb auch ohne `vendor/`-Verzeichnis. Das Build-Skript packt keins ein, und `composer install` ist optional.

### Über Composer (optional, für IDE-Tooling / lokale Entwicklung)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git trusteed
cd trusteed
composer install --no-dev --optimize-autoloader
```

Laden Sie anschließend den entstandenen Ordner `trusteed/` wie oben beschrieben als `.zip` hoch. Für Produktivinstallationen können Sie das überspringen, siehe den Hinweis zum Fallback-Autoloader oben.

## Konfiguration

1. Melden Sie sich in Ihrem PrestaShop-**Back Office** an.
2. Gehen Sie zu **Module → Trusteed AgenticTools → Konfigurieren**.
3. Klicken Sie entweder auf **Diesen Shop automatisch registrieren** (Ein-Klick-Registrierung, die Merchant ID und Secret automatisch ausfüllt), oder fügen Sie Ihre **Merchant ID** und Ihr **S2S-Secret** manuell von [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings) ein.
4. Speichern. Die Werte werden geprüft (HTTPS-Endpunkt, 64-stelliges Hex-Secret) und gespeichert. Das Speichern kontaktiert Trusteed **nicht**; nur **Diesen Shop automatisch registrieren** führt einen echten Aufruf aus.

### Konfigurationsschlüssel

| Schlüssel                      | Standard                   | Zweck                                                                                                                                                                                       |
| ------------------------------ | -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_API_BASE`            | `https://api.trusteed.xyz` | Endpunkt des Trusteed-Backends                                                                                                                                                              |
| `TRUSTEED_CEL_MERCHANT_ID`     | _(leer)_                   | Von Trusteed ausgestellte Merchant ID                                                                                                                                                       |
| `TRUSTEED_EMBED_S2S_SECRET`    | _(leer)_                   | Server-zu-Server-Secret für die Embed-/Enforcement-API                                                                                                                                      |
| `TRUSTEED_BOOTSTRAP_TOKEN`     | _(leer)_                   | Veraltetes Embed-Bootstrap-Token (durch Auto-Registrierung ersetzt)                                                                                                                         |
| `TRUSTEED_CEL_ENABLED`         | `0`                        | Hauptschalter für das Checkout-Enforcement. Solange `0`, wird bei keinem Checkout eine Regel ausgewertet                                                                                    |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(leer)_                   | Installations-ID für den signierten Regel-Snapshot                                                                                                                                          |
| `TRUSTEED_CEL_HMAC_SECRET`     | _(leer)_                   | HMAC-Secret für Snapshot- und Regelauswertungs-Aufrufe                                                                                                                                      |
| `TRUSTEED_CEL_FALLBACK_MODE`   | `balanced`                 | Verhalten, wenn die Regel-API nicht erreichbar ist und kein lokaler Snapshot vorliegt: `balanced` und `permissive` lassen den Checkout durch und protokollieren das, `strict` blockiert ihn |

Neu in 2.3.18, alle standardmäßig ausgeschaltet:

| Schlüssel                          | Standard | Zweck                                                                                                                               |
| ---------------------------------- | -------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_AGENT_QUOTE_ENABLED`     | `0`      | Signiertes Versandangebot für Agenten                                                                                               |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0`      | Discovery-Dokumente und `/llms.txt` auf Ihrer Domain (erfordert Friendly URLs und dass `/.well-known/` an PrestaShop geleitet wird) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0`      | Nur lesende WebMCP-Tools auf Startseite, Kategorie- und Produktseiten                                                                            |
| `TRUSTEED_STORE_SLUG`              | —        | Kurzname des Shops, wird von Trusteed ausgefüllt                                                                                    |

Neu in 2.3.19, standardmäßig ausgeschaltet: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Mit `1` lädt der Shop die Trusteed-WebMCP-Bridge (Version 0.3.5, Integritäts-Hash fest hinterlegt) von `trusteed.xyz`: Die Browser der Besucher laden dieses externe Skript, das Nutzungsereignisse (Tool-Name, Registrierungsmodus, Bridge-Version, Dauer oder Fehlercode, User-Agent, Kurzname des Shops; kein Konto, kein Warenkorb, kein Seiteninhalt) an `trusteed.xyz` sendet, außer der Browser sendet Do Not Track oder Global Privacy Control. Für diese Telemetrie gibt es keinen eigenen Schalter. Zum Einschalten setzen Sie ihn in der Tabelle `configuration` auf `1` und leeren den Cache; in dieser Version gibt es dafür keinen Schalter auf der Einstellungsseite.

Das Enforcement bleibt vollständig inaktiv, bis `TRUSTEED_CEL_ENABLED` den Wert `1` hat **und** alle drei Schlüssel `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` und `TRUSTEED_CEL_HMAC_SECRET` gesetzt sind. Fehlt einer davon, lässt das Modul jeden Checkout durch, ohne eine einzige Regel auszuwerten.

## Admin-Seiten

Nach der Installation erscheint ein **Trusteed**-Menü in der Seitenleiste des PrestaShop-Back-Office. Nur für Englisch gibt es übersetzte Bezeichnungen: in allen anderen Sprachen, auch auf Deutsch, zeigt die Seitenleiste die unten aufgeführten spanischen Bezeichnungen.

| Seite                        | Beschreibung                                                                    |
| ---------------------------- | ------------------------------------------------------------------------------- |
| Inicio                       | Übersicht über Reputation und aktuelle Verkäufe                                 |
| Mis ventas                   | Bestellliste und KI-Trust-Receipts                                              |
| Agentes                      | Verbundene Agenten-Identitäten                                                  |
| Mis reglas                   | Checkout-Enforcement-Regeln                                                     |
| Métodos de pago              | Zahlungsmethoden, die Agenten beim Checkout nutzen können                       |
| Confianza                    | Trust Score, signierte Belege, Signaturschlüssel, Audit-Log                     |
| Ajustes                      | Moduleinstellungen und Auto-Registrierung                                       |
| Centro de comercio           | Nicht im Menü: Bestellungen, Zahlungsmethoden, Agenten, Zertifizierungen, NLWeb |
| Seguridad                    | Nicht im Menü: Audit-Log und Anomalie-Warnungen                                 |
| ¿Pueden comprar los agentes? | Nicht im Menü: ob Agenten in diesem Shop tatsächlich kaufen können              |

## FAQ

**Welche Daten werden übermittelt?** Nur das, was Durchsetzungsregeln und Trust Receipts brauchen: Bestellsummen, Land und Agenten-Identität. Kartenzahlungsdaten laufen nie über Trusteed. Die gesamte Kommunikation läuft über HTTPS.

**Welche Agenten werden unterstützt?** Jeder Agent, der über das PrestaShop-MCP-Server-Add-on (Marketplace-ID 96617) verbunden ist, darunter Claude Desktop und andere MCP-kompatible Clients.

**Verlangsamt es meinen Shop?** Nein. Die Checkout-Durchsetzung läuft nur bei der Bestellvalidierung synchron, mit einem lokalen Offline-Fallback, wenn die entfernte API nicht erreichbar ist.

## Das Dashboard zur Agenten-Bereitschaft

**Finden mich Agenten?** ist eine Seite in Ihrem Verwaltungsbereich. Sie
beantwortet eine einzige Frage: Wenn ein KI-Einkaufsagent Ihren Shop besucht,
findet er dann das vor, was Sie erwarten?

Die Seite zeigt nie eine einzelne Note. Sie hat drei Spalten und mittelt sie
nicht, weil sie unterschiedliche Fragen beantworten und einander widersprechen
können:

| Spalte                                                   | Was sie bedeutet                                                                                                                                                                     |
| -------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Was ein Dritter sagt**                                 | Das Urteil eines externen Scanners, wörtlich zitiert. Wir rechnen es nie in eine eigene Skala um, denn wer die Note eines anderen umrechnet, korrigiert seine eigene Prüfung           |
| **Stimmt überein, was Sie sagen, mit dem, was Sie tun?** | 16 Prüfungen, die das, was Ihr Shop **ankündigt**, mit dem vergleichen, was er **tatsächlich antwortet**. Das kann kein externer Scanner leisten, weil es Ihre Zugangsdaten braucht |
| **Was wir gesehen haben**                                | Echter Agentenverkehr im gewählten Zeitraum: welche Agenten kamen, welche Werkzeuge sie nutzten, wie weit sie kamen und woran sie scheiterten                                        |

Konnte eine Prüfung nicht laufen, markiert die Seite sie als **nicht geprüft**
und nennt den Grund. Sie wird nie verworfen und nie als bestanden gewertet.
«Wir konnten nicht nachsehen» und «wir haben nachgesehen und es war in Ordnung»
sind verschiedene Antworten, und die Seite sagt Ihnen, welche Sie gerade lesen.

### Was jede Prüfung betrachtet

| Prüfung | Was sie erkennt                                                         |
| ------- | ----------------------------------------------------------------------- |
| C1      | Sie kündigen Werkzeuge an, die Ihr Shop nicht bereitstellt              |
| C2      | Sie kündigen ein Checkout-Protokoll an, dessen Endpunkt nicht antwortet |
| C3      | Der Katalogpreis ist nicht der berechnete Preis                         |
| C4      | Als verfügbar angekündigt, obwohl nicht verfügbar                       |
| C5      | Ihre Rückgaberichtlinie sagt je nach Quelle etwas anderes               |
| C6      | Sie kündigen etwas als verfügbar an, das abgeschaltet ist               |
| C7      | Aktivierte Regeln, die mangels Daten nicht greifen können               |
| C8      | Ihre Regeln beobachten, blockieren aber nicht                           |
| C9      | Die angekündigte Authentifizierungsmethode funktioniert nicht           |
| C10     | Ein Agent kann jeden Betrag ohne Ihre Bestätigung kaufen                |
| C11     | Die Verkaufsstelle verwendet abgelaufene Regeln                         |
| C12     | Vorgänge ohne signierten Beleg                                          |
| C13     | Angekündigte Adressen, die nicht funktionieren                          |
| C14     | Agenten sehen veraltete Daten Ihres Shops                               |
| C15     | Identitätsnachweise kurz vor Ablauf                                     |
| C16     | Die zugesagte Lieferzeit ist nicht die eingehaltene                     |

Einige Prüfungen brauchen mehr als Ihre Einstellungen, und die Seite sagt es,
statt eine Lücke zu lassen:

- Erfordert einen verbundenen Shop (C3, C4, C5, C14). Diese Prüfungen vergleichen
  mit Ihrem echten Katalog, und ohne Zugangsdaten gibt es nichts zu vergleichen.
- Erfordert ausgelieferte Bestellungen (C16). Sie vergleicht Zusage und
  tatsächliche Einhaltung, und das geht nicht ohne Historie.
- Diesmal gab es nichts zu vergleichen. C12 etwa hat nichts zu prüfen, bevor ein
  Agent einen Kauf abgeschlossen hat. Das ist kein Durchfallen.

Die Prüfungen laufen einmal täglich, und die Seite zeigt jedes Ergebnis mit
seinem Datum, damit ein Urteil von gestern auch wie eines von gestern aussieht.
Ein gespeichertes «alles in Ordnung», das als aktuell dargestellt wird, wäre
genau die Selbsttäuschung, die diese Seite aufdecken soll.

## Änderungsprotokoll

### 2.3.19

- Hinzugefügt, standardmäßig ausgeschaltet: optionale Trusteed-WebMCP-Bridge im Shop (`TRUSTEED_WEBMCP_BRIDGE_ENABLED`, Version 0.3.5, von `trusteed.xyz` geladen, Integritäts-Hash fest hinterlegt). In dieser Version gibt es dafür keinen Schalter auf der Einstellungsseite.
- Geändert: Die nur lesenden WebMCP-Tools laufen auch auf Kategorieseiten; die mitgelieferten Tool-Skripte registrieren sich in `window.toolManager`, wenn der Browser es bereitstellt, sonst in `modelContext`.
- Geändert: Die auf Ihrer Domain ausgelieferte `/llms.txt` (bei eingeschaltetem Discovery) beschreibt jetzt die Kaufschritte des Agenten: Gastkauf, Vorschau und ob die Summe endgültig ist, Zahlungsoptionen und Freigabelink für den Käufer.
- Nach dem Update im PrestaShop-Admin „Upgrade“ verwenden. Es gibt keinen Datenbankschritt.

### 2.3.18

- Hinzugefügt, standardmäßig ausgeschaltet: signiertes Versandangebot für Agenten, Discovery-Dokumente auf Ihrer Domain und nur lesende WebMCP-Tools auf Startseite und Produktseite.
- Discovery wird in den Moduleinstellungen unter „Discovery by AI agents“ eingeschaltet.
- Geändert: Der nur lesende Webservice-Schlüssel liest jetzt auch die Shopsprachen (`languages`, nur GET); das Upgrade fügt diese Berechtigung einem vorhandenen Schlüssel hinzu.
- Behoben: `/.well-known/ucp` findet Ihren Shop jetzt.
- Nach dem Update im PrestaShop-Backoffice „Upgrade“ ausführen.

### 2.3.17

- Sicherheit: Das Upgrade ersetzt jetzt den Zahlungs-Override, den frühere Aktualisierungen unverändert gelassen haben (GHSA-2j2x-5q52-g48m).
- Wenn Checkout oder Upgrade mit `Declaration of PaymentModule::validateOrder(...) must be compatible` abbrechen (Override aus 2.3.6 oder älter), löschen Sie zuerst `override/classes/PaymentModule.php` (falls andere Module die Datei nutzen, nur die Methoden mit `module: trusteed`) und `var/cache/*/class_index.php`.
- Behoben: Die Neuinstallation von 2.3.15 und 2.3.16 brach mit einem SQL-Fehler ab.
- Nach dem Aktualisieren der Moduldateien im PrestaShop-Backoffice auf Upgrade klicken und anschließend die Protokolle unter Erweiterte Einstellungen prüfen.

### 2.3.16

- Hinzugefügt: neuer Tab „Agenturen mit Zugriff“ in den Einstellungen des Panels: Sie sehen, welche Agenturen die Daten Ihres Shops einsehen können, wann jede zuletzt zugegriffen hat und deren Zugriffsprotokoll. Einen ausstehenden Zugriff können Sie bestätigen oder jederzeit entziehen.
- Hinzugefügt: „Verkäufe nach Agent“: die Verkäufe, die Agenten in den letzten 30 Tagen getätigt haben, nach Agent und Kanal. Erscheint, sobald Trusteed die Daten hat.
- Hinzugefügt: eine Auswahl der Vertrauensstufe Ihrer Regeln für Agenten sowie die Möglichkeit, einen bestimmten Agenten zu sperren oder zuzulassen.
- Geändert: Beträge der Regeln werden in der Shop-Währung statt in Cent angezeigt; der Pflichtfeld-Hinweis erscheint nur, wenn das Feld fehlt.
- Geändert: Lässt sich eine Zahl nicht messen, zeigt das Panel „nicht gemessen“ statt 0.
- Geändert: verständlichere Texte zu Agenten-Aktionen in den Belegen und in den Bildschirmen für Vertrauensstufen und Agenten.
- Keine Änderungen an Datenbank oder Einstellungen: Nach dem Update ist nichts auszuführen.

### 2.3.15

- Geändert: Bereinigung der Marke. Die Composer-Metadaten verwenden jetzt den Namen Trusteed. Keine Änderungen an Datenbank oder Konfiguration: Nach dem Update ist nichts auszuführen. Diese Version enthält auch 2.3.14.

### 2.3.14

- Hinzugefügt: Signiert der Browser eines Agenten seine Anfragen an Ihren Shop (RFC 9421 / Web Bot Auth) und Trusteed verifiziert die Signatur, merkt sich das Modul sie 30 Minuten auf dem Server und erkennt die Bestellung des Agenten weiterhin, auch wenn sie ohne Signatur gesendet wird. Verwenden Sie nach dem Update Upgrade im PrestaShop-Admin.

Vollständiges Änderungsprotokoll: [CHANGELOG.md](CHANGELOG.md).

## Support

- Support-E-Mail: support@trusteed.xyz
- GitHub Issues: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)

## Lizenz

MIT. Den vollständigen Text finden Sie in [LICENSE](LICENSE).
