[English](README.md) | **Español** | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed AgenticTools para PrestaShop

Comprueba primero tu tienda: <https://trusteed.xyz/es/audit> · Agencias e integradores: <https://trusteed.xyz/es/partners>

Los agentes de IA empiezan a comprar por las personas. Este módulo te permite decidir qué puede hacer un agente en tu tienda PrestaShop y guarda un registro de lo que hizo.

- **Tú pones los límites.** Activa las reglas de checkout que encajen con tu tienda: importe máximo de pedido, países, horario comercial, categorías o productos bloqueados, compras que esperan tu aprobación y más.
- **Tú guardas el registro.** Las compras de agentes completadas por los endpoints MCP de Trusteed pueden generar un recibo firmado de lo que hizo el agente. Lo ves y lo descargas desde tu back office.
- **Ves quién actúa.** El panel muestra qué agentes interactúan con tu tienda y puedes bloquear o permitir a uno concreto.
- **Tus demás clientes no quedan en medio.** Si no se puede contactar con Trusteed, un cliente que compra sin agente no se bloquea por ello.

Trusteed no gestiona tu dinero y nunca recibe números de tarjeta: los pagos siguen pasando por tu propio proveedor de pago.

## Guía en vídeo

Recorrido por el módulo: instalación, conexión de tu tienda y uso de todos los paneles.

[![Ver la guía en vídeo](https://img.youtube.com/vi/TRZDO-aI_Vc/maxresdefault.jpg)](https://youtu.be/TRZDO-aI_Vc)

[Español](https://youtu.be/TRZDO-aI_Vc) · [English](https://youtu.be/cJAefKjvIn4)

## Capturas de pantalla

| Inicio                                       | Puntuación de confianza                                 | Merchant Center: Pedidos                             |
| -------------------------------------------- | ------------------------------------------------------- | ----------------------------------------------------- |
| ![Inicio](screenshots/01-home-dashboard.png) | ![Puntuación](screenshots/02-trust-score-breakdown.png) | ![Pedidos](screenshots/03-merchant-center-orders.png) |

| Merchant Center: Métodos de pago                      | Merchant Center: Certificaciones                                     | Mis Ventas                                        |
| ------------------------------------------------------ | --------------------------------------------------------------------- | ------------------------------------------------- |
| ![Pagos](screenshots/03b-merchant-center-payments.png) | ![Certificaciones](screenshots/04-merchant-center-certifications.png) | ![Mis Ventas](screenshots/05-my-sales-orders.png) |

| Recibos de confianza (Mis Ventas → Ventas IA)       | Agentes                               |
| --------------------------------------------------- | ------------------------------------- |
| ![Recibos](screenshots/06-my-sales-ai-receipts.png) | ![Agentes](screenshots/07-agents.png) |

| Detalle del comprobante: descarga en ZIP                                | Agent Readiness                                        |
| ------------------------------------------------------------------------ | ------------------------------------------------------ |
| ![Descarga de comprobante](screenshots/08-my-sales-receipt-download.png) | ![Agent Readiness](screenshots/09-agent-readiness.png) |

Las compras de agentes completadas por los endpoints MCP de Trusteed pueden generar un recibo de confianza firmado, un registro en el que cualquier cambio posterior se detecta, que aparece en **Mis Ventas → Ventas IA**. Haz clic en una fila para ver el detalle: ID del agente, herramienta llamada, hashes de entrada y salida, JWS. También puedes descargar el recibo como ZIP y guardarlo como tu propio registro de lo que hizo el agente. El recibo está firmado con un JWS Ed25519, así que cualquier cambio posterior en su contenido puede detectarse. No es una firma ni un sello electrónicos cualificados: hoy no hay detrás un certificado emitido por un QTSP ni un sello de tiempo cualificado, así que por sí solo no goza de presunción de validez legal. Otras vías de compra (ACP REST, WebMCP, pago en navegador) se miden aparte. La cobertura se mide y se publica en [https://trusteed.xyz/status](https://trusteed.xyz/status) y [https://api.trusteed.xyz/api/v1/health](https://api.trusteed.xyz/api/v1/health) (`trust_receipt_coverage`).

## Funcionalidades

Trusteed AgenticTools reúne reglas de checkout, gestión de agentes, recibos firmados y herramientas opcionales para agentes en un único módulo de PrestaShop.

### Disponible en cuanto conectas tu tienda

- **Panel en el back office**: Inicio, Mis ventas (pedidos y recibos firmados, descargables en ZIP), Agentes (bloquear o permitir a un agente concreto), Mis reglas, Métodos de pago, Confianza (puntuación de confianza, claves de firma, registro de auditoría) y Ajustes.
- **Auto-registro self-serve**: un clic conecta tu tienda con Trusteed y rellena el Merchant ID, la clave servidor-a-servidor, el Installation ID y la clave de firma. Si la dirección de tu tienda ya estaba registrada, el módulo demuestra por sí solo que controlas el dominio, con un fichero de un solo uso. También puedes pegar tus credenciales a mano.
- **Eventos de pedido para tu registro**: los envíos, las entregas y los reembolsos se envían firmados a Trusteed.
- **Válvula de seguridad offline**: cuando Trusteed no responde, el módulo aplica en local tus reglas universales (importe máximo de pedido, países bloqueados, horario comercial, direcciones de apartado de correos, tope de tarjetas regalo) a partir de la última copia firmada de tus reglas.
- **Avisos, no bloqueos**: el panel te avisa si el add-on oficial PrestaShop MCP Server funciona sin autenticación o si se escribe un pedido por el Webservice sin pasar por Trusteed.

### Reglas de checkout (apagadas hasta que las enciendas)

| Ajuste | Qué hace | Por defecto |
| --- | --- | --- |
| **Protect my checkout** (Proteger mi checkout) | Aplica tus reglas en el checkout. Las reglas para agentes se aplican a agentes; las marcadas para todos o para personas se aplican también a tus demás clientes. Requiere que la tienda esté conectada. | Apagado |
| **Requerir tu aprobación para checkouts de agente** (regla en Mis reglas) | Una compra de agente queda retenida hasta que la apruebas. La encuentras en Mis ventas → Por aprobar. | Apagado |
| **If Trusteed does not answer** (Si Trusteed no responde) | Solo para checkouts de agentes: *Strict* los bloquea, *Balanced* los deja pasar (solo se escribe una línea en el registro (log) de la tienda), *Permissive* los deja pasar. A un cliente sin agente nunca se le bloquea porque Trusteed no esté disponible, en ningún modo. En todos los modos, un checkout de agente se retiene si no se pueden cargar tus reglas firmadas o su firma no cuadra. | Balanced |
| **Signature of browser agents** (Firma de agentes de navegador) | Comprueba la firma (Web Bot Auth, RFC 9421) que puede adjuntar el navegador de un agente. *Observe* solo la comprueba y la registra. *Enforce* además reconoce a un agente verificado y trata una firma falsificada como un agente anónimo. | Observe |
| **Checkout tools for browser agents** (Herramientas de checkout para agentes de navegador) | Desde la página de pedido, un agente que navega por tu tienda puede leer y actualizar el carrito y pedir que se complete el checkout. Nunca hace el pedido: lo confirma el comprador. Un carrito tratado así cuenta como checkout de agente para tus reglas. | Apagado |

### Descubrimiento y datos que puedes compartir (apagados hasta que los enciendas)

| Ajuste | Qué hace | Por defecto |
| --- | --- | --- |
| **Discovery by AI agents** (Descubrimiento por agentes de IA) | Publica `/llms.txt` y los ficheros de descubrimiento bajo `/.well-known/` en tu propio dominio para que los agentes sepan cómo comprar contigo. Requiere URL amigables, que `/.well-known/` llegue a PrestaShop y la tienda conectada. | Apagado |
| **Let Trusteed read your catalogue** (Dejar que Trusteed lea tu catálogo) | Crea una clave de Webservice de solo lectura (un botón, revocable) para que Trusteed compare lo que se cuenta a los agentes con tu catálogo real (precios, stock, variantes, impuestos). | Nada hasta que pulses el botón |
| **PayPal** | En Métodos de pago puedes conectar tu propia cuenta de PayPal o enviar a Trusteed la cuenta del módulo PayPal de PrestaShop. Trusteed recibe entonces el Client ID y el Secret de esa app de PayPal. Los pagos van a tu propia cuenta de PayPal. | Apagado hasta que lo conectes |
| **Returns and withdrawal page** (Página de devoluciones y desistimiento) | Indica a Trusteed la dirección de la página con tu política de devoluciones, junto con la de tus condiciones. | Nada si no eliges página |

### Con acompañamiento (aún sin interruptor en el panel)

Estas funciones quedan apagadas tras instalar o actualizar. Trusteed las enciende contigo durante la puesta en marcha.

- **Cotización real de envío e impuestos para agentes**: Trusteed pregunta a tu tienda, con una petición firmada, cuánto costaría un carrito con envío e impuestos. El carrito y la dirección temporales usados para el cálculo se borran.
- **Herramientas de compra de solo lectura en tu escaparate**: búsqueda de productos y detalle de producto (WebMCP) en la portada, las categorías y la ficha de producto. Sin escrituras.
- **Puente WebMCP de Trusteed**: permite que los agentes de navegador sin WebMCP nativo usen esas herramientas. El módulo carga desde `trusteed.xyz` una versión fijada y con comprobación de integridad; mira la nota de las claves de configuración sobre lo que envía.

### Opcional: add-on PrestaShop MCP Server

El panel y la protección del checkout funcionan sin él. Si instalas el add-on oficial (marketplace ID 96617), el módulo añade para los agentes la herramienta `verify_agent_signature`. También se incluye una herramienta de pago x402: está en pruebas (sin dinero real) y apagada por defecto.

Las herramientas cuyo nombre empieza por `trusteed_` son herramientas de back office para el comercio: las usa un empleado de la tienda a través del add-on y requieren un empleado con sesión iniciada y el secreto servidor a servidor del módulo. No son herramientas para agentes compradores, que compran por los puntos de acceso MCP de Trusteed y, si los activas, por las herramientas WebMCP de tu escaparate. Dos de ellas (la firma de recibos y el pago AP2) están Previstas y todavía no se ofrecen.

## Compatibilidad

| Componente | Rango declarado                                              | Verificado contra                                |
| ---------- | ------------------------------------------------------------ | ------------------------------------------------ |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` en `trusteed.php`) | 8.2.0 (de extremo a extremo; todas las capturas de este README) y 9.2.2 (2026-12-18: instalación, activación, ganchos, checkout por pasos y modo de caída; aún no el flujo de aprobación del agente) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                         |

El rango 8.0.0–9.99.99 es lo que el módulo _declara_ al gestor de módulos de PrestaShop. Las comprobaciones de extremo a extremo hechas hasta ahora se ejecutaron en 8.2.0; en 9.2.2 el módulo se instala y se activa en una tienda limpia y el checkout se completa con el módulo activo (probado el 2026-12-18).

## Requisitos

- PrestaShop 8.0.0 o superior
- PHP 8.1 o superior
- Una cuenta de Trusteed ([regístrate gratis en trusteed.xyz](https://trusteed.xyz))

## Instalación

### Subida manual

1. **Descarga el `.zip` instalable** desde el último Release de GitHub:
   [**⬇ Descargar la última versión**](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases/latest)
   o consulta todas las versiones en la [página de Releases](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases).
2. En tu **Back Office** de PrestaShop: **Módulos → Gestor de módulos → Subir un módulo**.
3. Selecciona el `.zip` descargado y haz clic en **Subir este módulo**.
4. Haz clic en **Configurar**.

### Desde el código fuente (compilar el zip tú mismo)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git
cd agentic-commerce-prestashop
bash bin/build-zip.sh   # genera dist/trusteed-agentic-commerce-prestashop-<versión>.zip
```

El módulo incluye un autoloader PSR-4 de respaldo para el namespace `Trusteed\`, así que funciona incluso sin un directorio `vendor/`. El script de build no lo incluye y `composer install` es opcional.

### Vía Composer (opcional, para herramientas de IDE / desarrollo local)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git trusteed
cd trusteed
composer install --no-dev --optimize-autoloader
```

Después sube la carpeta `trusteed/` resultante como `.zip` según lo descrito arriba. En producción puedes saltarte este paso; mira la nota del autoloader de respaldo más arriba.

## Configuración

1. Inicia sesión en tu **Back Office** de PrestaShop.
2. Ve a **Módulos → Trusteed AgenticTools → Configurar**.
3. Haz clic en **Auto-registrar esta tienda** (Auto-register this store). Conecta tu tienda con Trusteed y rellena el Merchant ID, el secreto servidor-a-servidor, el Installation ID y la clave de firma. O pega manualmente tu **Store ID in Trusteed** (Merchant ID) y **S2S secret** desde [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Enciende **Protect my checkout** y elige tus reglas en **Mis reglas**.
5. Guarda. Se validan los valores (endpoint HTTPS, secreto de 64 caracteres hex) y se almacenan. Guardar **no** contacta con Trusteed; sí lo hacen **Auto-registrar esta tienda** y los demás botones de la página de ajustes.

Al actualizar, sube el nuevo zip y pulsa **Actualizar** en el gestor de módulos.

### Claves de configuración

| Clave | Por defecto | Propósito |
| --- | --- | --- |
| `TRUSTEED_API_BASE` | `https://api.trusteed.xyz` | Endpoint del backend de Trusteed |
| `TRUSTEED_CEL_MERCHANT_ID` | _(vacío)_ | Merchant ID emitido por Trusteed |
| `TRUSTEED_EMBED_S2S_SECRET` | _(vacío)_ | Secreto servidor-a-servidor para la API de embed/enforcement |
| `TRUSTEED_BOOTSTRAP_TOKEN` | _(vacío)_ | Token embed-bootstrap heredado (reemplazado por el auto-registro) |
| `TRUSTEED_CEL_ENABLED` | `0` | Interruptor general del enforcement de checkout («Protect my checkout»). Mientras valga `0`, no se evalúa ninguna regla en ningún checkout |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(vacío)_ | ID de instalación para la copia firmada de reglas |
| `TRUSTEED_CEL_HMAC_SECRET` | _(vacío)_ | Secreto HMAC para las llamadas de copia de reglas y de evaluación |
| `TRUSTEED_CEL_FALLBACK_MODE` | `balanced` | Qué pasa con un checkout de AGENTE cuando Trusteed no responde pero existe una copia verificada de tus reglas: `strict` lo bloquea, `balanced` lo deja pasar (solo se escribe una línea en el registro (log) de la tienda), `permissive` lo deja pasar. A un cliente sin agente nunca se le bloquea por una caída |

Añadidos en la 2.3.18, todos apagados por defecto:

| Clave | Por defecto | Propósito |
| --- | --- | --- |
| `TRUSTEED_AGENT_QUOTE_ENABLED` | `0` | Cotización de envío firmada para agentes (responde 404 mientras está apagada) |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0` | Documentos de descubrimiento y `/llms.txt` en tu dominio (requiere URL amigables y que `/.well-known/` llegue a PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0` | Herramientas WebMCP de solo lectura en la portada, las categorías y la ficha de producto |
| `TRUSTEED_STORE_SLUG` | — | Nombre corto de la tienda; lo rellena Trusteed |

Otros ajustes:

| Clave | Por defecto | Propósito |
| --- | --- | --- |
| `TRUSTEED_WEBMCP_CHECKOUT_TOOLS` | `off` | Herramientas de checkout para agentes de navegador (`off` u `on`) |
| `TRUSTEED_BROWSER_SIGNATURE_MODE` | `observe` | Firma de agentes de navegador: `off`, `observe` o `enforce` |
| `TRUSTEED_UCP_WELLKNOWN_ENABLED` | `0` | Interruptor antiguo que publica solo `/.well-known/ucp` |
| `TRUSTEED_POLICY_RETURNS_CMS_ID` | _(vacío)_ | Página que elegiste como política de devoluciones y desistimiento |
| `TRUSTEED_PAYPAL_SYNC_ENABLED` | _(vacío)_ | Se activa al conectar con Trusteed la cuenta del módulo PayPal de PrestaShop |
| `TRUSTEED_TOOL_VERIFY_SIG` | on | Herramienta `verify_agent_signature` (solo con el add-on MCP Server) |
| `TRUSTEED_TOOL_PAY_X402` | off | Herramienta de pago x402, en pruebas (sin dinero real) |

Añadido en la 2.3.19, apagado por defecto: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Con `1` y la tienda conectada, el escaparate carga desde `trusteed.xyz` el puente WebMCP de Trusteed (versión 0.3.6, con su hash de integridad fijado): los navegadores de los visitantes piden ese script externo, que envía eventos de uso (nombre de la herramienta, modo de registro, versión del puente, tiempo o código de error, user agent y nombre corto de la tienda; sin cuenta, carrito ni contenido de la página) a `trusteed.xyz`, salvo que el navegador envíe Do Not Track o Global Privacy Control. Como en cualquier petición, `trusteed.xyz` recibe la dirección IP del visitante. No hay un interruptor aparte para esa telemetría. Para encenderlo, usa el interruptor «Puente WebMCP» de la página de ajustes del módulo (apagado por defecto, con su propio botón de guardar).

Opcional, apagado por defecto: `TRUSTEED_WEBMCP_NETWORK_TOOLS` (`0`; si no existe, cuenta como apagado, sin paso de actualización). Es el ajuste «Catálogo y puntuación para agentes de navegador» de la página de ajustes del módulo y solo tiene efecto mientras el puente WebMCP (el ajuste «Puente WebMCP» que tiene encima) esté encendido. Requiere que el puente WebMCP esté activado y que el servicio de Trusteed admita tu tienda; hasta entonces, las peticiones de los agentes a Trusteed fallarán. Con `1`, el `<script>` del puente lleva `data-network-tools="true"` y, para responder a los agentes de IA que navegan por tu tienda, el navegador del visitante se conecta directamente a Trusteed (`trusteed.xyz`): Trusteed recibe la dirección IP y el navegador del visitante, la dirección de tu tienda y lo que el agente busque. No se envían cookies, datos del carrito ni datos de cuenta del visitante, y las respuestas solo contienen tu catálogo público y tu puntuación pública. Con el ajuste apagado, el puente no hace ninguna de estas peticiones de catálogo ni de puntuación. Si lo activas, menciónalo en la política de privacidad de tu tienda. El módulo informa a Trusteed (informe de capacidades firmado, a diario y al guardar estos ajustes) de si este ajuste está activado; Trusteed activa el servicio de catálogo para tu tienda solo mientras esté activado y el informe sea reciente (72 h). Si el reloj del servidor de tu tienda se desvía más de 10 minutos, Trusteed no activa ese ajuste hasta que se corrija la hora; desactivarlo siempre se aplica.

El enforcement permanece completamente inerte hasta que `TRUSTEED_CEL_ENABLED` valga `1` **y** estén puestas las tres claves `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` y `TRUSTEED_CEL_HMAC_SECRET`. Si falta cualquiera de ellas, el módulo deja pasar todos los checkouts sin evaluar una sola regla.

## Páginas de administración

Tras la instalación aparece un menú **Trusteed** en la barra lateral del Back Office de PrestaShop:

| Página                       | Descripción                                                                       |
| ---------------------------- | --------------------------------------------------------------------------------- |
| Inicio                       | Resumen de reputación y actividad reciente                                          |
| Mis ventas                   | Lista de pedidos y recibos de confianza IA                                        |
| Agentes                      | Identidades de agentes conectados                                                 |
| Mis reglas                   | Reglas de enforcement de checkout                                                 |
| Métodos de pago              | Métodos de pago que los agentes pueden usar en el checkout                        |
| Confianza                    | Puntuación de confianza, recibos firmados, claves de firma, registro de auditoría |
| Ajustes                      | Ajustes del módulo y auto-registro                                                |
| Centro de comercio           | Fuera del menú: pedidos, métodos de pago, agentes, certificaciones, NLWeb         |
| Seguridad                    | Fuera del menú: registro de auditoría y alertas de anomalías                      |
| ¿Pueden comprar los agentes? | Fuera del menú: si los agentes pueden comprar de verdad en esta tienda            |

## Preguntas frecuentes

**¿Qué datos se envían?** Solo lo que requieren el registro, las reglas y los recibos. Al registrarte: la URL de tu tienda, su nombre, el email del administrador y las versiones de PrestaShop y del módulo. En el checkout, con la protección encendida: los productos del carrito (ID, precios, cantidades, categorías), importes, códigos de descuento, método de pago, país e información sobre el agente. Eventos de pedido (enviado, entregado, reembolsado: referencia del pedido, importe, moneda, fechas). Pagos fallidos y códigos de descuento rechazados (el código y el motivo). Cada día, al guardar los ajustes del puente WebMCP o de agentes de navegador, y al cambiar la versión del módulo: la versión del módulo, qué señales de carrito puede aportar tu tienda y si el ajuste de agentes de navegador está activado. Si el reloj del servidor de tu tienda está desviado más de 10 minutos, Trusteed no activa ese ajuste hasta que se corrija la hora; desactivarlo siempre se aplica. Solo si los enciendes: tu catálogo (clave de solo lectura), las direcciones de tus páginas de condiciones y las credenciales de tu app de PayPal. Ningún dato de tarjeta de pago pasa por Trusteed. Toda la comunicación usa HTTPS.

**¿Qué agentes son compatibles?** Los agentes llegan a tu tienda por los endpoints MCP de Trusteed y, si los enciendes, por las herramientas WebMCP de tu escaparate. El add-on PrestaShop MCP Server (marketplace ID 96617) es opcional: solo añade la herramienta extra `verify_agent_signature`.

**¿Cuándo contacta el módulo con Trusteed?** Al guardar un carrito, al validar un pedido, cuando un pedido se envía, se entrega o se reembolsa, cuando falla un pago o se rechaza un código de descuento, cuando una petición trae cabeceras de firma de agente (con un tope de 1,5 segundos), cuando pulsas un botón de la página de ajustes y para el aviso periódico descrito arriba. Si Trusteed no responde, se aplica el respaldo local descrito en Funcionalidades.

**¿Qué pasa si lo desinstalo?** El módulo borra la clave de Webservice de solo lectura que creó y pide a Trusteed que la olvide, avisa a Trusteed de la desinstalación y elimina sus ajustes de conexión.

## El panel de preparación agéntica

**¿Pueden comprar aquí los agentes de IA?** es una página de tu panel de administración. Responde a una sola pregunta: cuando un agente de compra con IA visita tu tienda, ¿encuentra lo que crees que encuentra?

La página nunca muestra una única puntuación. Tiene tres vistas y jamás las promedia, porque responden a preguntas distintas y pueden contradecirse:

| Vista | Qué es |
| --- | --- |
| **Lo que dicen otros** | El análisis de herramientas independientes como Cloudflare o isagentready.com, tal como lo publican, con su fecha y un enlace a la fuente. Nunca lo convertimos a una escala nuestra |
| **Lo que afirma tu tienda** | Cada promesa que haces a un agente, comparada con lo que tu tienda responde de verdad. Lo que no se pudo verificar se marca como tal y no cuenta como aprobado |
| **Lo que hemos observado** | Tráfico real de agentes en la ventana elegida: qué agentes llegaron, qué herramientas usaron y dónde fallaron |

Si algo no se pudo comprobar, la página lo dice y da el motivo. Nunca se omite ni cuenta como aprobado. Las comprobaciones se ejecutan una vez al día y la página muestra cada resultado con su fecha, así que el veredicto de ayer se ve como el de ayer.

## Historial de cambios

### 2.3.22

- Corregido: el panel del módulo y los dos scripts del escaparate, que la 2.3.21 publicó atrasados. Los contadores dicen que las compras «necesitaron aprobación»; borrar las credenciales de pago guardadas pide confirmación; las herramientas WebMCP de pago (apagadas de serie) se registran ahora bien.
- Añadido: columna «Nombre declarado» de los agentes en «Mis ventas» y en agentes invitados (lo dice el propio agente; Trusteed no lo ha verificado). Las URL de los scripts del escaparate llevan la versión del módulo.
- Tras actualizar, usa «Actualizar» en la administración de PrestaShop. No hay paso de base de datos.

### 2.3.21

- Añadido, apagado por defecto: un interruptor «Puente WebMCP» en la página de ajustes del módulo (antes solo se podía encender en la tabla `configuration`) y el ajuste opcional «Catálogo y puntuación para agentes de navegador» (`TRUSTEED_WEBMCP_NETWORK_TOOLS`). Sin paso de actualización: las tiendas que ya tienen el módulo siguen apagadas.
- Cambiado: el puente WebMCP que carga el escaparate pasa a la versión 0.3.6 (versión y hash de integridad fijados en el módulo). El módulo informa a Trusteed, con firma, de si el ajuste para agentes de navegador está activo: cada día en vez de cada semana, y al guardar estos ajustes.
- Cambiado: el `/llms.txt` servido en tu dominio (con el descubrimiento activado) indica las credenciales según el tipo de tienda, enlaza la guía de compra para agentes y, con herramientas WebMCP activas, añade una sección para agentes de navegador. El texto de ayuda del modo Balanced describe ahora lo que ocurre de verdad: solo se escribe una línea en el registro (log) de la tienda.
- Tras actualizar, usa «Actualizar» en la administración de PrestaShop. No hay paso de base de datos.

### 2.3.20

- Cambiado: los textos del panel del módulo sobre recibos dicen ahora que el recibo se emite cuando la compra pasa por el checkout de Trusteed con la protección activada; x402 y ACP figuran en pruebas, sin dinero real; menos jerga en las descripciones de las reglas.
- Interno: textos, más un interruptor solo para pruebas en el código, para que la prueba del cortacircuitos ya no dependa de que APCu esté instalado. El módulo se comporta igual que antes.
- Tras actualizar, usa «Actualizar» en la administración de PrestaShop. No hay paso de base de datos.

### 2.3.19

- Añadido, apagado por defecto: puente WebMCP de Trusteed opcional en el escaparate (`TRUSTEED_WEBMCP_BRIDGE_ENABLED`, versión 0.3.5, cargado desde `trusteed.xyz` con hash de integridad fijado). En esta versión no hay interruptor en la página de ajustes.
- Cambiado: las herramientas WebMCP de solo lectura también funcionan en las páginas de categoría; los scripts de herramientas incluidos se registran en `window.toolManager` si el navegador lo expone y, si no, en `modelContext`.
- Cambiado: el `/llms.txt` que se sirve en tu dominio (con el descubrimiento encendido) describe ahora los pasos de compra del agente: compra como invitado, vista previa y si el total es definitivo, opciones de pago y enlace de aprobación del comprador.
- Tras actualizar, usa «Actualizar» en la administración de PrestaShop. No hay paso de base de datos.

### 2.3.18

- Añadido, apagado por defecto: cotización de envío firmada para agentes, documentos de descubrimiento en tu dominio y herramientas WebMCP de solo lectura en la portada y la ficha de producto.
- El descubrimiento se enciende en los ajustes del módulo, en «Descubrimiento por agentes de IA».
- Cambiado: la clave de Webservice de solo lectura también lee los idiomas de la tienda (`languages`, solo GET); la actualización añade ese permiso a una clave ya creada.
- Corregido: `/.well-known/ucp` ya encuentra tu tienda.
- Tras actualizar, usa «Actualizar» en la administración de PrestaShop.

### 2.3.17

- Seguridad: la actualización sustituye ahora el override de pagos que las actualizaciones anteriores dejaban sin cambiar (GHSA-2j2x-5q52-g48m).
- Si el checkout o la actualización fallan con `Declaration of PaymentModule::validateOrder(...) must be compatible` (override de 2.3.6 o anterior), borre antes `override/classes/PaymentModule.php` (si otros módulos lo usan, solo los métodos marcados `module: trusteed`) y `var/cache/*/class_index.php`.
- Corregido: la instalación limpia de 2.3.15 y 2.3.16 se detenía con un error de SQL.
- Después de actualizar los ficheros del módulo, pulse Actualizar en el panel de PrestaShop y revise Parámetros avanzados > Registros.

### 2.3.16

- Añadido: nueva pestaña «Agencias con acceso» en Ajustes del panel: ves qué agencias pueden consultar los datos de tu tienda, cuándo accedió cada una por última vez y su registro de accesos. Puedes confirmar un acceso pendiente o retirarlo cuando quieras.
- Añadido: «Ventas por agente»: las ventas que hicieron agentes en los últimos 30 días, por agente y por canal. Aparece cuando Trusteed tiene los datos.
- Añadido: un selector del peldaño de confianza de tus reglas para agentes y la opción de bloquear o permitir un agente concreto.
- Cambiado: los importes de las reglas se muestran en la moneda de la tienda y no en céntimos, y el aviso de campo obligatorio sale solo si el campo falta.
- Cambiado: cuando una cifra no se puede medir, el panel dice «no medido» en lugar de mostrar un 0.
- Cambiado: textos más claros de las acciones de agentes en los recibos y en las pantallas de peldaños y de agentes.
- Sin cambios en la base de datos ni en los ajustes: no hay nada que ejecutar tras actualizar.

### 2.3.15

- Cambiado: limpieza de marca. Los metadatos de Composer usan ahora el nombre Trusteed. Sin cambios en la base de datos ni en la configuración: no hay nada que ejecutar tras actualizar. Esta versión incluye también la 2.3.14.

### 2.3.14

- Añadido: si el navegador de un agente firma sus peticiones a tu tienda (RFC 9421 / Web Bot Auth) y Trusteed verifica la firma, el módulo la recuerda en el servidor durante 30 minutos y sigue reconociendo el pedido del agente aunque se envíe sin firma. Tras actualizar, usa Actualizar en el administrador de PrestaShop.

Historial completo de cambios: [CHANGELOG.md](CHANGELOG.md).

## Soporte

- Issues en GitHub: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)
- Más información en [trusteed.xyz](https://trusteed.xyz)

## Licencia

MIT. Ver [LICENSE](LICENSE) para el texto completo.
