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

### 2.3.2 bis 2.3.4

- Neu: ein optionaler, schreibgeschützter Webservice-Schlüssel. Ein Einwilligungsblock auf der Konfigurationsseite erlaubt Trusteed Lesezugriff auf den Katalog; er listet genau auf, was angelegt wird, ohne Klick wird nichts erstellt, und Sie können den Schlüssel auf derselben Seite widerrufen.
- Neu: das Back-Office-Menü entspricht jetzt dem der anderen Plattformen, mit einem eigenen Eintrag „Zahlungsmethoden".
- Geändert: ein menschlicher Checkout wird nie durch einen Fehler auf unserer Seite blockiert (Netzwerkfehler, Timeout, unlesbare Antwort oder fehlender Snapshot), auch nicht im strikten Modus. Der Fallback-Modus entscheidet nur über Agenten-Checkouts. Ein unerwarteter interner Fehler wird genauso behandelt.
- Geändert: strengere Prüfung des Regel-Snapshots und der Signaturschlüssel (JWKS): begrenzte Antwortgrößen, Wiederholungslimit beim Schlüssel-Refresh, ein sichereres Cache-Format und strengere Token-Prüfungen (maximales Alter, kritische Header).
- Geändert: das Modul meldet seine Fähigkeiten jetzt wieder alle 7 Tage und nicht nur bei einem Versionswechsel, damit ein ruhiger Shop nicht als inaktiv gilt.
- Behoben: Warenkorbpositionen mit alternativen Feldnamen werden jetzt erkannt, und Regelcodes werden vor dem Vergleich normalisiert.
- Behoben: beim Update wird ein fehlender Index für die Tabelle der Agenten-Warenkörbe angelegt, sodass das Aufräumen abgelaufener Warenkörbe nicht mehr die ganze Tabelle durchsucht.

### 2.3.1: Sicherheitskorrektur

- Behoben: Eine Anfrage mit fehlerhafter Agent-Token-Signatur konnte dazu führen, dass das Modul alle Checkout-Regeln übersprang, statt die Anfrage abzulehnen. Verantwortungsvoll gemeldet von Salúa Es-sair. Siehe [GHSA-2j2x-5q52-g48m](https://github.com/Trusteedxyz/agentic-commerce-prestashop/security/advisories/GHSA-2j2x-5q52-g48m).
- Behoben: Derselbe Fehler ließ sich auch durch jeden menschlichen Checkout auslösen, nicht nur durch Agenten: ein falscher PrestaShop-API-Aufruf sorgte dafür, dass bei einer normalen Storefront-Bestellung nie eine Händlerregel ausgewertet wurde.
- Neu: Ein Klick auf „Aktualisieren" aktualisiert jetzt tatsächlich den Core-Override des Moduls auf der Festplatte. Bisher tat das nur eine Neuinstallation.

### 2.3.0

- Neu: Das Badge in der oberen Leiste hat jetzt drei Zustände. Es erschien bisher erst **nach** der Konfiguration. Wer installierte und nicht fertig wurde, bekam gar kein Signal. Es warnt nun bei unfertiger Einrichtung und separat, wenn der Shop registriert ist, das Checkout-Enforcement aber nicht aktiv.
- Behoben: Die Auto-Registrierung meldete «Zugangsdaten automatisch konfiguriert», nachdem sie zwei von fünf Schlüsseln gesetzt hatte. Sie benennt jetzt, was sie gesetzt hat, und weist darauf hin, dass das Enforcement zwei weitere Werte braucht, die die Auto-Registrierung nicht ausstellen kann.
- Neu: War die Shop-URL bereits unter einem anderen Install-Key registriert, kann das Modul die Domain-Kontrolle nachweisen und den Shop zurückholen. Dieser Fall hatte bisher keinen Ausweg: er verlangte einen Schlüssel, den man nie besessen hatte.

### 2.2.4

- Neu: wenn eine Prüfung nicht durchgeführt werden konnte, erklärt das Panel jetzt, was sie freischalten würde (nichts zu tun, Einrichtung nötig, Daten stehen noch aus, oder eine unserer eigenen Prüfungen ist fehlgeschlagen) statt einer unerklärten grauen Liste.
- Neu: das Panel zeigt jetzt, welcher unserer Server Ihre Anfrage beantwortet hat, ein kurzes, undurchsichtiges Kürzel. Nützlich zum Vergleich mit dem, was der Support sieht; es verrät nie einen Hostnamen oder Dienstnamen.

### 2.2.3

- Neu: Unter Einstellungen wählen Sie jetzt aus, welche Werkzeuge Ihr Shop an Agenten ausliefert. Wenn Sie nie eine Liste gespeichert haben, sagt Ihnen das Panel, dass der ausgelieferte Umfang der Grundumfang der Plattform ist und nicht Ihre Wahl.
- Neu: eine Schaltfläche, um die Prüfung ohne Warten auf den täglichen Durchlauf zu wiederholen, und das Panel merkt sich, was sich seit der vorherigen Prüfung geändert hat.
- Geändert: unsere eigenen Störungen zählen nicht mehr als Abweichungen Ihres Shops. Das Panel trennt sie, weil Sie daran nichts ändern können.

### 2.2.2

- Behoben: Die Seite zur Agenten-Bereitschaft wurde ohne ihr Stylesheet ausgeliefert, sodass das Panel unformatiert dargestellt wurde.
- Behoben: Das Panel konnte die Oberfläche in einer Sprache und die Diagnose in einer anderen anzeigen. Die ermittelte Sprache wird jetzt zusammen mit den Texten weitergereicht, statt zweimal getrennt erkannt zu werden.
- Neu: Jeder Befund enthält einen Link dorthin, wo er behoben wird, und die Zusagen des Händlers (die Lieferzeit und die übrigen) erscheinen mit dem jeweils vorhandenen Beleg.
- Geändert: Ein Shop ohne bisherige Prüfung wird als „wird geprüft“ angezeigt statt als „wird einmal täglich geprüft“: Das Öffnen des Panels startet die erste Prüfung bereits im Hintergrund.

### 2.2.1

- Behoben: die Seite «Agent Readiness» zeigte stattdessen die Startseite. `resolveSection()` prüft gegen eine Positivliste, in der `agent-readiness` fehlte, und fiel still zurück.
- Behoben: zwei Admin-Hinweise (fehlende Konfiguration, fehlende Assets) waren fest auf Spanisch codiert und wurden allen Händlern unabhängig von ihrer Backend-Sprache angezeigt. Einer forderte den Händler auf, einen Build-Befehl aus einem Monorepo auszuführen, was für Händler unmöglich ist. Beide laufen jetzt über die Modulübersetzung.

### 2.2.0

- Neu: Dashboard zur Agenten-Bereitschaft. _Finden mich Agenten?_ ist jetzt im Verwaltungsbereich verfügbar. Es vergleicht, was Ihr Shop ankündigt, mit dem, was er tatsächlich antwortet, in 16 Prüfungen und zeigt alle sechzehn, nicht nur die fehlgeschlagenen. Eine Prüfung, die nicht laufen konnte, nennt den Grund (Shop nicht verbunden, noch keine ausgelieferten Bestellungen, diesmal nichts zu vergleichen), statt eine Lücke zu lassen, die wie ein Defekt wirkt. Siehe «Das Dashboard zur Agenten-Bereitschaft» oben.
- Behoben: die Diagnose wurde innerhalb der API auf Spanisch verfasst und unverändert angezeigt: Wer den Bereich auf Englisch nutzte, las englische Überschriften über spanischen Befunden. Die Prüfungen liefern jetzt sprachneutrale Codes, und der Text wird beim Ausliefern in Ihrer Sprache erzeugt.
- Behoben: Prüfung C1 («Sie kündigen Werkzeuge an, die Ihr Shop nicht bereitstellt») wertete den gesamten öffentlichen Katalog als bereitgestellt, wenn keine Werkzeugliste konfiguriert war: gemeldet wurden 46 von 48, tatsächlich liefert der Server 12. Der Fehler ging in die schmeichelhafte Richtung, genau die, die dieses Dashboard aufdecken soll.
- Behoben: Prüfung C6 («Sie kündigen etwas als verfügbar an, das abgeschaltet ist») meldete eine Funktion als abgeschaltet, sobald ihr Schalter nicht gesetzt war, auch bei Schaltern, die standardmäßig aktiv sind. Das war ein Fehlalarm in jedem Shop.

### 2.1.1

- Behoben: das Admin-Panel-Bundle (`views/js/admin-spa.js`) wurde unminifiziert ausgeliefert: 869 KB / 25.064 Zeilen statt der 490 KB / 41 Zeilen, die der dokumentierte Build-Befehl (`pnpm run build:ps`) tatsächlich erzeugt. Die Herkunft ließ sich nicht verifizieren. Neu aus der Quelle gebaut.
- Behoben: die Regel R047 (Käuferbestätigung ab einem Betrag anfordern) hatte kein Formularfeld im Admin-Panel; ihre Parameter existierten im Schema, konnten aber nur über die API gesetzt werden.

### 2.1.0

- Sicherheitsfix: der Agent-Token-Verifizierer behandelte `exp`, `iat` und `nonce` als optional. Jede darauf aufbauende Schutzmaßnahme (Ablauf, die 330s-Lebensdauergrenze, der Replay-Schutz) hing an einem `isset`, sodass ein Token, das den Claim schlicht wegließ, die Prüfung übersprang: ohne `exp` galt es ewig, ohne `nonce` wurde nichts dedupliziert. Alle drei sind jetzt verpflichtend (`nonce` 16–64 Zeichen), passend zum kanonischen Token-Schema.
- Sicherheitsfix: ein `iat` in der Zukunft wird nun abgelehnt. Zusammen mit der 330s-Grenze ergab sich ein gleitendes Fenster: ein um eine Stunde vorgezogenes `iat` erkaufte eine Stunde reale Gültigkeit, obwohl `exp - iat` innerhalb der Grenze blieb.
- Fix: Regel R036 (maximaler Positionswert) las ihre Obergrenze aus einem Parameter namens `maxCents`, von R035 übernommen. Der kanonische Name lautet `maxCentsPerLine` und ist der einzige, den das strikte Schema des Händlerpanels akzeptiert, sodass die Regel nie auslösen konnte.
- Entfernt: der R007-Zweig des Offline-Evaluators. Er blockierte bei `trustScore < 0.3` unter einem Kommentar, der von einer "Hochrisikoland-Prüfung" sprach: er tat also weder das, was der Kommentar behauptete, noch das, was der kanonische Regelname bedeutet. Das echte Signal von R007 ist händlerübergreifender Missbrauchszustand, der in der Backend-Datenbank liegt und für den Offline-Pfad unerreichbar ist. Hier ALLOW zurückzugeben ist kein Fail-Open über ein verfügbares Signal, weil es dieses Signal in diesem Kontext nicht gibt. Das maßgebliche R007-Urteil liefert der Server. Wer die Vertrauensschwelle wollte, meint R006; wer das Land meinte, R014/R019.
- Neu: das Modul meldet jetzt, welche Warenkorb-Signale diese Installation projizieren kann (`POST /api/v1/enforcement/capabilities`, HMAC-signiert, einmal pro Modulversion aus einem bereits registrierten Back-Office-Hook). Ohne das liefert eine Regel, deren Signal nie eintrifft, bei jedem Checkout `NO_SIGNAL`: sie passiert stillschweigend, und der Händler sieht eine Regel in ENFORCE, die nichts blockiert.

### 2.0.1

- Fix: Admin-SPA-Bundle neu gebaut (Streitfall-Nachweis Phase A: Die echte Belegliste ist jetzt unter Meine Verkäufe eingebunden, wie bei Magento und WooCommerce).
- Neu: Paketier-Skript `bin/build-zip.sh`. Die installierbare `.zip` wird jetzt als GitHub-Release-Asset veröffentlicht, sodass Händler sie nicht mehr selbst bauen müssen.

### 2.0.0

**Wichtig:** Dieses Release ersetzt Inhalt, der in diesem Repository fälschlich unter `v1.0.0` veröffentlicht wurde. Statt dieses Moduls für Checkout-Durchsetzung und AgenticTools wurde ein anderes, eigenständiges Modul („Trusteed Trust Center“) ausgeliefert. Dies ist das erste korrekte Release.

- Fix: Die Checkout-Durchsetzung wurde bei organischen Checkouts (ohne Agent) komplett übersprungen. Händlerregeln wie Höchstbetrag, gesperrte Länder und Geschäftszeiten liefen nur, wenn ein Agenten-Token vorhanden war. Diese Regeln gelten jetzt bei jedem Checkout, unabhängig davon, ob ein Agent beteiligt ist.
- Neu: ein Offline-Sicherheitsventil-Evaluator, der dieselben universellen Händlerregeln lokal durchsetzt, wenn die entfernte API zur Regelauswertung nicht erreichbar ist.
- Neu: Selbstbedienungs-Auto-Registrierung (Registrierung des Shops mit einem Klick, zusätzlich zum bestehenden manuellen Einfügen der Zugangsdaten).
- Vollständiges technisches Rebranding von `mcpwebstore`/`Mcpwebstore` zu `trusteed`/`Trusteed`: PSR-4-Namespace, technischer Modulname, Konfigurationskonstanten und die Namen der 5 MCP-Tools, die Agenten aufrufen.

## Support

- Support-E-Mail: support@trusteed.xyz
- GitHub Issues: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)

## Lizenz

MIT. Den vollständigen Text finden Sie in [LICENSE](LICENSE).
