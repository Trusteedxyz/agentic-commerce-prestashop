[English](README.md) | [Español](README.es.md) | [Français](README.fr.md) | **Deutsch**

# Trusteed AgenticTools für PrestaShop

Prüfen Sie zuerst Ihren Shop: <https://trusteed.xyz/en/audit> · Agenturen und Integratoren: <https://trusteed.xyz/en/partners> (auf Englisch)

KI-Agenten beginnen, für Menschen einzukaufen. Mit diesem Modul legen Sie fest, was ein Agent in Ihrem PrestaShop-Shop tun darf, und behalten eine Aufzeichnung dessen, was er getan hat.

- **Sie setzen die Grenzen.** Aktivieren Sie die Checkout-Regeln, die zu Ihrem Shop passen: maximaler Bestellwert, Länder, Geschäftszeiten, gesperrte Kategorien oder Produkte, Käufe, die auf Ihre Freigabe warten, und mehr.
- **Sie behalten die Aufzeichnung.** Käufe von Agenten, die über die MCP-Endpunkte von Trusteed abgeschlossen werden, können einen signierten Beleg darüber erzeugen, was der Agent getan hat. Sie sehen ihn in Ihrem Back Office und laden ihn dort herunter.
- **Sie sehen, wer handelt.** Das Panel zeigt, welche Agenten mit Ihrem Shop interagieren, und Sie können einen bestimmten Agenten sperren oder zulassen.
- **Ihre übrigen Kunden geraten nicht dazwischen.** Ist Trusteed nicht erreichbar, wird ein Kunde, der ohne Agent einkauft, deswegen nicht blockiert.

Trusteed verwaltet Ihr Geld nicht und erhält nie Kartennummern: Zahlungen laufen weiterhin über Ihren eigenen Zahlungsanbieter.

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

Käufe von Agenten, die über die MCP-Endpunkte von Trusteed abgeschlossen werden, können einen signierten Vertrauensbeleg erzeugen, einen Eintrag, in dem jede spätere Änderung erkannt wird; er erscheint unter **Mis ventas → AI Sales** (Meine Verkäufe → KI-Verkäufe). Klicken Sie auf eine Zeile, um die Details zu sehen: Agenten-ID, aufgerufenes Tool, Hashes von Ein- und Ausgabe, JWS. Sie können den Beleg auch als ZIP-Datei herunterladen und als eigene Aufzeichnung dessen aufbewahren, was der Agent getan hat. Der Beleg ist mit einem Ed25519-JWS signiert, daher lässt sich jede spätere Änderung seines Inhalts erkennen. Er ist keine qualifizierte elektronische Signatur oder Siegel: Heute steht kein von einem QTSP ausgestelltes Zertifikat und kein qualifizierter Zeitstempel dahinter, er genießt daher allein keine Vermutung rechtlicher Gültigkeit. Andere Kaufwege (ACP REST, WebMCP, Zahlung im Browser) werden gesondert gemessen. Die Abdeckung wird gemessen und unter [https://trusteed.xyz/status](https://trusteed.xyz/status) und [https://api.trusteed.xyz/api/v1/health](https://api.trusteed.xyz/api/v1/health) (`trust_receipt_coverage`) veröffentlicht.

## Funktionen

Trusteed AgenticTools vereint Checkout-Regeln, Agentenverwaltung, signierte Belege und optionale Tools für Agenten in einem einzigen PrestaShop-Modul.

### Verfügbar, sobald Ihr Shop verbunden ist

- **Panel im Back Office**: Inicio (Start), Mis ventas (Meine Verkäufe: Bestellungen und signierte Belege, als ZIP herunterladbar), Agentes (einen bestimmten Agenten sperren oder zulassen), Mis reglas (Meine Regeln), Métodos de pago (Zahlungsarten), Confianza (Vertrauen: Vertrauenswert, Signaturschlüssel, Audit-Log) und Ajustes (Einstellungen).
- **Selbstbedienungs-Registrierung**: Ein Klick verbindet Ihren Shop mit Trusteed und füllt Merchant ID, Server-zu-Server-Schlüssel, Installation ID und Signaturschlüssel aus. War die Adresse Ihres Shops schon registriert, weist das Modul selbst nach, dass Sie die Domain kontrollieren, mit einer Einmal-Datei. Sie können Ihre Zugangsdaten auch von Hand einfügen.
- **Bestellereignisse für Ihre Aufzeichnung**: Versand, Zustellung und Erstattungen werden signiert an Trusteed gesendet.
- **Offline-Sicherheitsventil**: Antwortet Trusteed nicht, wendet das Modul Ihre universellen Regeln (maximaler Bestellwert, gesperrte Länder, Geschäftszeiten, Postfachadressen, Obergrenze für Geschenkkarten) lokal anhand der letzten signierten Kopie Ihrer Regeln an.
- **Warnungen, keine Sperren**: Das Panel warnt Sie, wenn das offizielle Add-on PrestaShop MCP Server ohne Authentifizierung läuft oder wenn eine Bestellung über den Webservice geschrieben wird, ohne Trusteed zu durchlaufen.

### Checkout-Regeln (aus, bis Sie sie einschalten)

| Einstellung | Was sie tut | Standard |
| --- | --- | --- |
| **Protect my checkout** (Meinen Checkout schützen) | Wendet Ihre Regeln im Checkout an. Regeln für Agenten gelten für Agenten; Regeln, die für alle oder für Personen gekennzeichnet sind, gelten auch für Ihre übrigen Kunden. Der Shop muss verbunden sein. | Aus |
| **Require your approval for agent checkouts** (Regel unter Mis reglas: Ihre Freigabe für Agenten-Checkouts verlangen) | Ein Agentenkauf wird zurückgehalten, bis Sie ihn freigeben. Sie finden ihn unter Mis ventas → To approve (Zu genehmigen). | Aus |
| **If Trusteed does not answer** (Wenn Trusteed nicht antwortet) | Nur für Agenten-Checkouts: *Strict* blockiert sie, *Balanced* lässt sie durch (es wird nur eine Zeile in das Protokoll (Log) des Shops geschrieben), *Permissive* lässt sie durch. Ein Kunde ohne Agent wird in keinem Modus blockiert, weil Trusteed nicht verfügbar ist. In jedem Modus wird ein Agenten-Checkout zurückgehalten, wenn Ihre signierten Regeln nicht geladen werden können oder ihre Signatur nicht stimmt. | Balanced |
| **Signature of browser agents** (Signatur von Browser-Agenten) | Prüft die Signatur (Web Bot Auth, RFC 9421), die der Browser eines Agenten anhängen kann. *Observe* prüft und protokolliert sie nur. *Enforce* erkennt zusätzlich einen verifizierten Agenten und behandelt eine gefälschte Signatur als anonymen Agenten. | Observe |
| **Checkout tools for browser agents** (Checkout-Tools für Browser-Agenten) | Von der Bestellseite aus kann ein Agent, der Ihren Shop durchstöbert, den Warenkorb lesen und aktualisieren und darum bitten, den Checkout abzuschließen. Er gibt die Bestellung nie selbst auf: Der Käufer bestätigt sie. Ein so behandelter Warenkorb zählt für Ihre Regeln als Agenten-Checkout. | Aus |

### Entdeckung und Daten, die Sie teilen können (aus, bis Sie sie einschalten)

| Einstellung | Was sie tut | Standard |
| --- | --- | --- |
| **Discovery by AI agents** (Entdeckung durch KI-Agenten) | Veröffentlicht `/llms.txt` und die Discovery-Dateien unter `/.well-known/` auf Ihrer eigenen Domain, damit Agenten wissen, wie sie bei Ihnen einkaufen. Erfordert sprechende URLs, dass `/.well-known/` an PrestaShop geleitet wird, und einen verbundenen Shop. | Aus |
| **Let Trusteed read your catalogue** (Trusteed Ihren Katalog lesen lassen) | Legt einen schreibgeschützten Webservice-Schlüssel an (ein Button, widerrufbar), damit Trusteed vergleichen kann, was Agenten erzählt wird, mit Ihrem echten Katalog (Preise, Bestand, Varianten, Steuern). | Nichts, bis Sie den Button drücken |
| **PayPal** | Unter Métodos de pago können Sie Ihr eigenes PayPal-Konto verbinden oder Trusteed das Konto des PrestaShop-PayPal-Moduls übermitteln. Trusteed erhält dann die Client ID und das Secret dieser PayPal-App. Zahlungen gehen auf Ihr eigenes PayPal-Konto. | Aus, bis Sie es verbinden |
| **Returns and withdrawal page** (Seite für Rückgabe und Widerruf) | Teilt Trusteed die Adresse der Seite mit Ihrer Rückgaberichtlinie mit, zusammen mit der Seite Ihrer AGB. | Nichts, wenn Sie keine Seite wählen |

### Mit Begleitung (noch kein Schalter im Panel)

Diese Funktionen bleiben nach Installation oder Update aus. Trusteed schaltet sie gemeinsam mit Ihnen bei der Einrichtung ein.

- **Echtes Versand- und Steuerangebot für Agenten**: Trusteed fragt Ihren Shop mit einer signierten Anfrage, was ein Warenkorb mit Versand und Steuern kosten würde. Der für die Berechnung genutzte temporäre Warenkorb und die Adresse werden gelöscht.
- **Schreibgeschützte Einkaufs-Tools in Ihrem Storefront**: Produktsuche und Produktdetails (WebMCP) auf Startseite, Kategorie- und Produktseiten. Keine Schreibzugriffe.
- **WebMCP-Bridge von Trusteed**: Ermöglicht Browser-Agenten ohne native WebMCP-Unterstützung, diese Tools zu nutzen. Das Modul lädt von `trusteed.xyz` eine festgelegte, per Integritäts-Hash geprüfte Version; siehe den Hinweis bei den Konfigurationsschlüsseln dazu, was sie sendet.

### Optional: Add-on PrestaShop MCP Server

Das Panel und der Checkout-Schutz funktionieren auch ohne ihn. Wenn Sie das offizielle Add-on installieren (Marketplace-ID 96617), fügt das Modul für Agenten das Tool `verify_agent_signature` hinzu. Enthalten ist außerdem ein x402-Zahlungstool: Es ist in Erprobung (ohne echtes Geld) und standardmäßig aus.

Die Tools, deren Name mit `trusteed_` beginnt, sind Back-Office-Tools für den Händler: Ein Shop-Mitarbeiter nutzt sie über das Add-on, und sie erfordern einen angemeldeten Mitarbeiter und das Server-zu-Server-Geheimnis des Moduls. Es sind keine Tools für kaufende Agenten, die über die MCP-Endpunkte von Trusteed und, wenn Sie sie aktivieren, über die WebMCP-Tools Ihres Shops einkaufen. Zwei davon (Belegsignatur und AP2-Zahlung) sind Geplant und werden noch nicht angeboten.

## Kompatibilität

| Komponente | Deklarierter Bereich                                         | Geprüft mit                                      |
| ---------- | ------------------------------------------------------------ | ------------------------------------------------ |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` in `trusteed.php`) | 8.2.0 (End-to-End; alle Screenshots in dieser README) und 9.2.2 (2026-12-18: Installation, Aktivierung, Hooks, Checkout in Schritten und Ausfallmodus; noch nicht der Freigabe-Ablauf des Agenten) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                         |

Der Bereich 8.0.0–9.99.99 ist das, was das Modul gegenüber dem Modulmanager von PrestaShop _deklariert_. Die bisherigen End-to-End-Prüfungen liefen auf 8.2.0; auf 9.2.2 wird das Modul in einem frischen Shop installiert und aktiviert, und der Checkout läuft mit aktivem Modul durch (getestet am 2026-12-18).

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

1. Melden Sie sich im **Back Office** von PrestaShop an.
2. Gehen Sie zu **Module → Trusteed AgenticTools → Konfigurieren**.
3. Klicken Sie auf **Diesen Shop automatisch registrieren** (Auto-register this store). Das verbindet Ihren Shop mit Trusteed und füllt Merchant ID, Server-zu-Server-Secret, Installation ID und Signaturschlüssel aus. Oder fügen Sie **Store ID in Trusteed** (Merchant ID) und **S2S secret** von Hand aus [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings) ein.
4. Schalten Sie **Protect my checkout** ein und wählen Sie Ihre Regeln unter **Mis reglas**.
5. Speichern. Die Werte werden geprüft (HTTPS-Endpunkt, 64-stelliges Hex-Secret) und gespeichert. Speichern kontaktiert Trusteed **nicht**; **Diesen Shop automatisch registrieren** und die übrigen Buttons der Einstellungsseite tun es.

Laden Sie bei einem Update das neue Zip hoch und klicken Sie im Modulmanager auf **Aktualisieren**.

### Konfigurationsschlüssel

| Schlüssel | Standard | Zweck |
| --- | --- | --- |
| `TRUSTEED_API_BASE` | `https://api.trusteed.xyz` | Endpunkt des Trusteed-Backends |
| `TRUSTEED_CEL_MERCHANT_ID` | _(leer)_ | Von Trusteed vergebene Merchant ID |
| `TRUSTEED_EMBED_S2S_SECRET` | _(leer)_ | Server-zu-Server-Secret für die Embed-/Enforcement-API |
| `TRUSTEED_BOOTSTRAP_TOKEN` | _(leer)_ | Veralteter Embed-Bootstrap-Token (durch die automatische Registrierung ersetzt) |
| `TRUSTEED_CEL_ENABLED` | `0` | Hauptschalter des Checkout-Enforcements („Protect my checkout“). Solange er `0` ist, wird in keinem Checkout eine Regel ausgewertet |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(leer)_ | Installations-ID für die signierte Regelkopie |
| `TRUSTEED_CEL_HMAC_SECRET` | _(leer)_ | HMAC-Secret für Regelkopie- und Auswertungsaufrufe |
| `TRUSTEED_CEL_FALLBACK_MODE` | `balanced` | Was mit einem AGENTEN-Checkout geschieht, wenn Trusteed nicht antwortet, aber eine verifizierte Kopie Ihrer Regeln vorliegt: `strict` blockiert ihn, `balanced` lässt ihn durch (es wird nur eine Zeile in das Protokoll (Log) des Shops geschrieben), `permissive` lässt ihn durch. Ein Kunde ohne Agent wird durch einen Ausfall nie blockiert |

Neu in 2.3.18, alle standardmäßig aus:

| Schlüssel | Standard | Zweck |
| --- | --- | --- |
| `TRUSTEED_AGENT_QUOTE_ENABLED` | `0` | Signiertes Versandangebot für Agenten (antwortet 404, solange aus) |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0` | Discovery-Dokumente und `/llms.txt` auf Ihrer Domain (erfordert sprechende URLs und dass `/.well-known/` an PrestaShop geleitet wird) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0` | Schreibgeschützte WebMCP-Tools auf Start-, Kategorie- und Produktseiten |
| `TRUSTEED_STORE_SLUG` | — | Kurzname des Shops; wird von Trusteed gesetzt |

Weitere Einstellungen:

| Schlüssel | Standard | Zweck |
| --- | --- | --- |
| `TRUSTEED_WEBMCP_CHECKOUT_TOOLS` | `off` | Checkout-Tools für Browser-Agenten (`off` oder `on`) |
| `TRUSTEED_BROWSER_SIGNATURE_MODE` | `observe` | Signatur von Browser-Agenten: `off`, `observe` oder `enforce` |
| `TRUSTEED_UCP_WELLKNOWN_ENABLED` | `0` | Älterer Schalter, der nur `/.well-known/ucp` veröffentlicht |
| `TRUSTEED_POLICY_RETURNS_CMS_ID` | _(leer)_ | Seite, die Sie als Rückgabe- und Widerrufsrichtlinie gewählt haben |
| `TRUSTEED_PAYPAL_SYNC_ENABLED` | _(leer)_ | Wird gesetzt, wenn Sie das Konto des PrestaShop-PayPal-Moduls mit Trusteed verbinden |
| `TRUSTEED_TOOL_VERIFY_SIG` | on | Tool `verify_agent_signature` (nur mit dem MCP-Server-Add-on) |
| `TRUSTEED_TOOL_PAY_X402` | off | x402-Zahlungstool, in Erprobung (ohne echtes Geld) |

Neu in 2.3.19, standardmäßig ausgeschaltet: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Mit `1` und verbundenem Shop lädt der Shop die Trusteed-WebMCP-Bridge (Version 0.3.6, Integritäts-Hash fest hinterlegt) von `trusteed.xyz`: Die Browser der Besucher laden dieses externe Skript, das Nutzungsereignisse (Tool-Name, Registrierungsmodus, Bridge-Version, Dauer oder Fehlercode, User-Agent, Kurzname des Shops; kein Konto, kein Warenkorb, kein Seiteninhalt) an `trusteed.xyz` sendet, außer der Browser sendet Do Not Track oder Global Privacy Control. Wie bei jeder Anfrage erhält `trusteed.xyz` die IP-Adresse des Besuchers. Für diese Telemetrie gibt es keinen eigenen Schalter. Zum Einschalten verwenden Sie den Schalter „WebMCP-Bridge“ auf der Einstellungsseite des Moduls (standardmäßig aus, mit eigener Speichern-Schaltfläche).

Optional, standardmäßig ausgeschaltet: `TRUSTEED_WEBMCP_NETWORK_TOOLS` (`0`; fehlt der Eintrag, gilt er als ausgeschaltet, kein Upgrade-Schritt). Das ist die Einstellung „Katalog und Score für Browser-Agenten“ auf der Einstellungsseite des Moduls; sie wirkt nur, solange die WebMCP-Bridge (die Einstellung „WebMCP-Bridge“ darüber) eingeschaltet ist. Voraussetzung ist, dass die WebMCP-Bridge aktiviert ist und der Trusteed-Dienst Ihren Shop unterstützt; bis dahin schlagen die Anfragen der Agenten an Trusteed fehl. Mit `1` erhält das `<script>` der Bridge `data-network-tools="true"`, und um KI-Agenten zu antworten, die Ihren Shop durchsuchen, verbindet sich der Browser des Besuchers direkt mit Trusteed (`trusteed.xyz`): Trusteed erhält die IP-Adresse und den Browser des Besuchers, Ihre Shop-Adresse und das, wonach der Agent sucht. Es werden keine Cookies, Warenkorbdaten oder Kontodaten des Besuchers gesendet, und die Antworten enthalten nur Ihren öffentlichen Katalog und Ihren öffentlichen Score. Bei ausgeschalteter Einstellung stellt die Bridge keine dieser Katalog- oder Score-Anfragen. Erwähnen Sie es in der Datenschutzerklärung Ihres Shops, wenn Sie es einschalten. Das Modul meldet Trusteed (signierter Capabilities-Bericht, täglich und beim Speichern dieser Einstellungen), ob diese Einstellung aktiviert ist; Trusteed schaltet den Katalogdienst für Ihren Shop nur ein, solange sie aktiviert ist und der Bericht aktuell ist (72 h). Wenn die Uhr Ihres Shop-Servers um mehr als 10 Minuten abweicht, schaltet Trusteed diese Einstellung nicht ein, bis die Uhrzeit korrigiert ist; Ausschalten gilt immer. (Übersetzung ohne muttersprachliche Prüfung.)

Das Enforcement bleibt vollständig inaktiv, bis `TRUSTEED_CEL_ENABLED` den Wert `1` hat **und** alle drei Schlüssel `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` und `TRUSTEED_CEL_HMAC_SECRET` gesetzt sind. Fehlt einer davon, lässt das Modul alle Checkouts durch, ohne eine einzige Regel auszuwerten.

## Admin-Seiten

Nach der Installation erscheint ein **Trusteed**-Menü in der Seitenleiste des PrestaShop-Back-Office. Nur für Englisch gibt es übersetzte Bezeichnungen: in allen anderen Sprachen, auch auf Deutsch, zeigt die Seitenleiste die unten aufgeführten spanischen Bezeichnungen.

| Seite                        | Beschreibung                                                                    |
| ---------------------------- | ------------------------------------------------------------------------------- |
| Inicio                       | Übersicht über Reputation und aktuelle Aktivität                                 |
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

**Welche Daten werden gesendet?** Nur das, was Registrierung, Regeln und Belege erfordern. Bei der Registrierung: die URL Ihres Shops, sein Name, die E-Mail des Administrators sowie die Versionen von PrestaShop und Modul. Im Checkout, bei eingeschaltetem Schutz: die Produkte im Warenkorb (IDs, Preise, Mengen, Kategorien), Beträge, Rabattcodes, Zahlungsart, Land und Informationen zum Agenten. Bestellereignisse (versandt, zugestellt, erstattet: Bestellreferenz, Betrag, Währung, Daten). Fehlgeschlagene Zahlungen und abgelehnte Rabattcodes (der Code und der Grund). Täglich, beim Speichern der Einstellungen der WebMCP-Brücke oder der Browser-Agenten und bei jedem Wechsel der Modulversion: die Modulversion, welche Warenkorb-Signale Ihr Shop liefern kann und ob die Einstellung für Browser-Agenten eingeschaltet ist. Weicht die Uhr des Shop-Servers um mehr als 10 Minuten ab, schaltet Trusteed diese Einstellung nicht ein, bis die Uhrzeit korrigiert ist; Ausschalten gilt immer. [Übersetzung ohne muttersprachliche Prüfung] Nur wenn Sie sie einschalten: Ihr Katalog (schreibgeschützter Schlüssel), die Adressen Ihrer Richtlinienseiten und die Zugangsdaten Ihrer PayPal-App. Es laufen nie Zahlungskartendaten über Trusteed. Die gesamte Kommunikation nutzt HTTPS.

**Welche Agenten werden unterstützt?** Agenten erreichen Ihren Shop über die MCP-Endpunkte von Trusteed und, wenn Sie sie einschalten, über die WebMCP-Tools Ihres Storefronts. Das Add-on PrestaShop MCP Server (Marketplace-ID 96617) ist optional: Es fügt nur das zusätzliche Tool `verify_agent_signature` hinzu.

**Wann kontaktiert das Modul Trusteed?** Beim Speichern eines Warenkorbs, bei der Validierung einer Bestellung, wenn eine Bestellung versandt, zugestellt oder erstattet wird, wenn eine Zahlung fehlschlägt oder ein Rabattcode abgelehnt wird, wenn eine Anfrage Agenten-Signatur-Header trägt (begrenzt auf 1,5 Sekunden), wenn Sie einen Button auf der Einstellungsseite drücken und für die oben beschriebene periodische Meldung. Antwortet Trusteed nicht, gilt der unter Funktionen beschriebene lokale Fallback.

**Was passiert bei der Deinstallation?** Das Modul löscht den schreibgeschützten Webservice-Schlüssel, den es angelegt hat, und bittet Trusteed, ihn zu vergessen, meldet Trusteed die Deinstallation und entfernt seine Verbindungseinstellungen.

## Das Dashboard zur Agenten-Bereitschaft

**Can AI agents buy here?** (Können KI-Agenten hier kaufen?) ist eine Seite in Ihrem Admin-Bereich. Sie beantwortet eine einzige Frage: Findet ein KI-Einkaufsagent, der Ihren Shop besucht, das, was Sie denken, dass er findet?

Die Seite zeigt nie einen einzelnen Wert. Sie hat drei Ansichten und mittelt sie nie, weil sie unterschiedliche Fragen beantworten und einander widersprechen können:

| Ansicht | Was es ist |
| --- | --- |
| **Was andere sagen** | Die Analyse unabhängiger Werkzeuge wie Cloudflare oder isagentready.com, so wie sie veröffentlicht wird, mit Datum und Link zur Quelle. Wir rechnen sie nie auf eine eigene Skala um |
| **Was Ihr Shop behauptet** | Jedes Versprechen an einen Agenten, verglichen mit dem, was Ihr Shop tatsächlich antwortet. Was sich nicht prüfen ließ, wird als solches gekennzeichnet und zählt nicht als bestanden |
| **Was wir beobachtet haben** | Echter Agentenverkehr im gewählten Zeitfenster: welche Agenten kamen, welche Tools sie nutzten und wo sie scheiterten |

Konnte etwas nicht geprüft werden, sagt die Seite das und nennt den Grund. Es wird nie weggelassen und nie als bestanden gezählt. Die Prüfungen laufen einmal täglich, und die Seite zeigt jedes Ergebnis mit Datum, sodass das Urteil von gestern auch wie das von gestern aussieht.

## Änderungsprotokoll

### 2.3.22

- Behoben: das Modul-Panel und die zwei Shop-Skripte, die 2.3.21 in veraltetem Stand ausgeliefert hat. Die Zähler sagen, dass Käufe eine Freigabe brauchten; das Löschen gespeicherter Zugangsdaten eines Zahlungsanbieters fragt nach; die WebMCP-Checkout-Tools (standardmäßig aus) werden jetzt unabhängig von der Ladereihenfolge der Skripte registriert.
- Neu: Spalte „Angegebener Name“ für Agenten in den Verkäufen und bei eingeladenen Agenten (Angabe des Agenten, von Trusteed nicht geprüft). Die URLs der Shop-Skripte tragen die Modulversion.
- Nach dem Update im PrestaShop-Admin „Upgrade“ verwenden. Es gibt keinen Datenbankschritt.

### 2.3.21

- Neu, standardmäßig ausgeschaltet: ein Schalter „WebMCP-Bridge“ auf der Einstellungsseite des Moduls (zuvor nur in der Tabelle `configuration` einschaltbar) und die optionale Einstellung „Katalog und Score für Browser-Agenten“ (`TRUSTEED_WEBMCP_NETWORK_TOOLS`). Kein Update-Schritt: Shops, die das Modul schon haben, bleiben ausgeschaltet.
- Geändert: Die WebMCP-Bridge, die der Shop lädt, ist jetzt Version 0.3.6 (Version und Integritäts-Hash im Modul fest hinterlegt). Das Modul meldet Trusteed signiert, ob die Einstellung für Browser-Agenten aktiv ist: täglich statt wöchentlich und beim Speichern dieser Einstellungen.
- Geändert: Die `/llms.txt` auf Ihrer Domain (bei aktiviertem Discovery) nennt die Zugangsdaten je Shop-Art, verlinkt die Kaufanleitung für Agenten und fügt bei aktiven WebMCP-Tools einen Abschnitt für Browser-Agenten hinzu. Der Hilfetext des Modus Balanced beschreibt jetzt, was wirklich passiert: Es wird nur eine Zeile ins Log des Shops geschrieben.
- Nach dem Update im PrestaShop-Admin „Upgrade“ verwenden. Es gibt keinen Datenbankschritt.

### 2.3.20

- Geändert: Die Texte im Modul-Panel zu Belegen sagen jetzt, dass der Beleg ausgestellt wird, wenn der Kauf über den Trusteed-Checkout mit aktiviertem Schutz läuft; x402 und ACP sind als in Erprobung ohne echtes Geld gekennzeichnet; weniger Fachjargon in den Regelbeschreibungen.
- Intern: Texte, dazu ein reiner Test-Schalter im Code, damit der Test des Leistungsschalters nicht mehr davon abhängt, ob APCu installiert ist. Das Modul verhält sich wie zuvor.
- Nach dem Update im PrestaShop-Admin „Upgrade“ verwenden. Es gibt keinen Datenbankschritt.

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

- GitHub-Issues: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)
- Weitere Informationen auf [trusteed.xyz](https://trusteed.xyz)

## Lizenz

MIT. Den vollständigen Text finden Sie in [LICENSE](LICENSE).
