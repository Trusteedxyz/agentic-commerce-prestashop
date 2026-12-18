[English](README.md) | **Español** | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed AgenticTools para PrestaShop

Los agentes de IA son un tipo nuevo de comprador online. Con Trusteed, la red que conecta a negocios y agentes, pueden comprar en tu tienda con las condiciones que tú fijes.

- Define tus reglas de negocio: a quién dejas comprar, hasta qué importe, qué categorías no quieres ofrecer a los agentes, límites de precio, niveles de stock que te protejan de agentes fraudulentos, y más.
- Recibe recibos firmados. Cada compra que un agente hace por MCP a través de Trusteed genera un recibo firmado criptográficamente y verificable, en el que cualquier cambio posterior en su contenido se detecta. Registra lo que hizo el agente; por sí solo no es una firma ni un sello de tiempo electrónicos cualificados, así que no sirve como evidencia de disputa lista para un banco o un tribunal.
- Consulta lo que hacen los agentes: cuánto gastan, qué productos compran y con qué frecuencia.
- Bloquea a los agentes que parezcan peligrosos o den problemas.
- Los pagos en divisas digitales mediante el protocolo x402 están en sandbox (solo valor de prueba); no están disponibles para compras reales.
- Deja que agentes y comercios comercien directamente entre pares (peer-to-peer).
- Comprueba si los agentes pueden comprar hoy en tu tienda: el panel de preparación para agentes muestra tres vistas independientes (lo que dicen otros, lo que prometes frente a lo que haces y lo que hemos observado) y nunca las fusiona en una sola puntuación.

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

Cada compra que un agente hace por MCP a través de Trusteed genera un recibo de confianza firmado, un registro en el que cualquier cambio posterior se detecta, que aparece en **Mis Ventas → Ventas IA**. Haz clic en una fila para ver el detalle: ID del agente, herramienta invocada, hashes de entrada y salida, JWS. También puedes descargar el recibo como ZIP y conservarlo como tu propia evidencia de lo que hizo el agente. El recibo se firma con un JWS Ed25519, así que cualquier cambio posterior en su contenido se puede detectar. No es una firma ni un sello electrónico cualificado: hoy no hay detrás ningún certificado emitido por un QTSP ni un sello de tiempo cualificado, por lo que por sí solo no tiene presunción de validez legal. Las demás vías de compra (ACP REST, WebMCP, pago en navegador) se miden por separado. La cobertura medida se publica en /status y /api/v1/health (`trust_receipt_coverage`).

## Funcionalidades

Trusteed AgenticTools reúne Trust Center, Merchant Center, herramientas agénticas MCP y enforcement de checkout en un único módulo de PrestaShop.

- Trust Center: recibos de confianza firmados, claves de firma, registro de auditoría, desglose de la puntuación de confianza.
- Merchant Center: pedidos, métodos de pago, agentes, reglas de checkout, estado de certificación y de NLWeb.
- 2 herramientas MCP nativas para el add-on PrestaShop MCP Server (marketplace ID 96617): `trusteed_sign_trust_receipt` y `trusteed_verify_agent_signature`. Los agentes (Claude Desktop y otros) pueden firmar recibos y verificar firmas de agente directamente desde PrestaShop. El módulo incluye además herramientas de despacho de pago para ACP, AP2 y x402, pero no se ofrecen como disponibles: ACP y x402 están en sandbox (solo valor de prueba) y AP2 está planificado.
- Enforcement de checkout: las reglas del comercio (importe máximo, países bloqueados, horario comercial y más) se aplican en cada checkout, con o sin agente.
- Evaluador offline de respaldo: aplica las mismas reglas universales en local cuando la API remota de reglas no está disponible, en lugar de un permitir/bloquear genérico por defecto.
- Auto-registro self-serve: registro de la tienda en Trusteed con un clic. También puedes pegar las credenciales a mano.
- Comportamiento configurable ante caídas: cuando la API de reglas no responde y no hay una copia local reciente, el módulo viene en modo `balanced`. Deja pasar el checkout y registra esa decisión. Pon `TRUSTEED_CEL_FALLBACK_MODE` en `strict` si prefieres que lo bloquee.

## Compatibilidad

| Componente | Rango declarado                                              | Verificado de verdad contra                                                            |
| ---------- | ------------------------------------------------------------ | -------------------------------------------------------------------------------------- |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` en `trusteed.php`) | 8.2.0 (todas las capturas de este README; sin E2E automatizado en otras versiones aún) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                                                               |

El rango 8.0.0–9.99.99 es lo que el módulo _declara_ al gestor de módulos de PrestaShop.
No se ha probado de extremo a extremo fuera de 8.2.0. Todavía no hay CI corriendo PHPUnit
contra varias versiones de PrestaShop; trata el soporte de 9.x como no verificado hasta que
exista.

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
3. Haz clic en **Auto-registrar esta tienda** (registro en un clic que rellena automáticamente el Merchant ID y el secreto), o pega manualmente tu **Merchant ID** y **S2S secret** desde [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Guarda. Se validan los valores (endpoint HTTPS, secreto de 64 caracteres hex) y se almacenan. Guardar **no** contacta con Trusteed; solo **Auto-registrar esta tienda** hace una llamada real.

### Claves de configuración

| Clave                          | Por defecto                | Propósito                                                                                                                                                                           |
| ------------------------------ | -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_API_BASE`            | `https://api.trusteed.xyz` | Endpoint del backend de Trusteed                                                                                                                                                    |
| `TRUSTEED_CEL_MERCHANT_ID`     | _(vacío)_                  | Merchant ID emitido por Trusteed                                                                                                                                                    |
| `TRUSTEED_EMBED_S2S_SECRET`    | _(vacío)_                  | Secreto servidor-a-servidor para la API de embed/enforcement                                                                                                                        |
| `TRUSTEED_BOOTSTRAP_TOKEN`     | _(vacío)_                  | Token embed-bootstrap heredado (reemplazado por el auto-registro)                                                                                                                   |
| `TRUSTEED_CEL_ENABLED`         | `0`                        | Interruptor general del enforcement de checkout. Mientras valga `0`, no se evalúa ninguna regla en ningún checkout                                                                  |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(vacío)_                  | ID de instalación para la copia firmada de reglas                                                                                                                                   |
| `TRUSTEED_CEL_HMAC_SECRET`     | _(vacío)_                  | Secreto HMAC para las llamadas de copia de reglas y de evaluación                                                                                                                   |
| `TRUSTEED_CEL_FALLBACK_MODE`   | `balanced`                 | Comportamiento cuando la API de reglas no responde y no hay copia local: `balanced` y `permissive` dejan pasar el checkout y registran el permitir-por-defecto, `strict` lo bloquea |

Añadidos en la 2.3.18, todos apagados por defecto:

| Clave                              | Por defecto | Propósito                                                                                                                   |
| ---------------------------------- | ----------- | --------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_AGENT_QUOTE_ENABLED`     | `0`         | Cotización de envío firmada para agentes                                                                                    |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0`         | Documentos de descubrimiento y `/llms.txt` en tu dominio (requiere URL amigables y que `/.well-known/` llegue a PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0`         | Herramientas WebMCP de solo lectura en la portada, las categorías y la ficha de producto                                                    |
| `TRUSTEED_STORE_SLUG`              | —           | Nombre corto de la tienda; lo rellena Trusteed                                                                              |

Añadido en la 2.3.19, apagado por defecto: `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Con `1`, el escaparate carga desde `trusteed.xyz` el puente WebMCP de Trusteed (versión 0.3.5, con su hash de integridad fijado): los navegadores de los visitantes piden ese script externo, que envía eventos de uso (nombre de la herramienta, modo de registro, versión del puente, tiempo o código de error, user agent y nombre corto de la tienda; sin cuenta, carrito ni contenido de la página) a `trusteed.xyz`, salvo que el navegador envíe Do Not Track o Global Privacy Control. No hay un interruptor aparte para esa telemetría. Para encenderlo, pon `1` en la tabla `configuration` y vacía la caché; en esta versión no hay interruptor en la página de ajustes del módulo.

El enforcement permanece completamente inerte hasta que `TRUSTEED_CEL_ENABLED` valga `1` **y** estén puestas las tres claves `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` y `TRUSTEED_CEL_HMAC_SECRET`. Si falta cualquiera de ellas, el módulo deja pasar todos los checkouts sin evaluar una sola regla.

## Páginas de administración

Tras la instalación aparece un menú **Trusteed** en la barra lateral del Back Office de PrestaShop:

| Página                       | Descripción                                                                       |
| ---------------------------- | --------------------------------------------------------------------------------- |
| Inicio                       | Resumen de reputación y ventas recientes                                          |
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

**¿Qué datos se envían?** Solo lo que requieren las reglas de enforcement y los recibos de confianza: importes de pedido, país e identidad del agente. Ningún dato de tarjeta de pago pasa por Trusteed. Toda la comunicación usa HTTPS.

**¿Qué agentes son compatibles?** Cualquier agente conectado a través del add-on PrestaShop MCP Server (marketplace ID 96617), incluidos Claude Desktop y otros clientes compatibles con MCP.

**¿Ralentiza mi tienda?** No. El enforcement de checkout se ejecuta de forma síncrona solo en la validación del pedido, con un respaldo local offline cuando la API remota no está disponible.

## El panel de preparación agéntica

**¿Me encuentran los agentes?** es una página de tu panel de administración.
Responde a una sola pregunta: cuando un agente de compra con IA visita tu
tienda, ¿encuentra lo que tú crees que encuentra?

La página nunca enseña una nota única. Tiene tres columnas y no las promedia,
porque responden a preguntas distintas y pueden contradecirse entre sí:

| Columna                                      | Qué es                                                                                                                                                                              |
| -------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Lo que dice un tercero**                   | El veredicto de un escáner externo, citado tal cual. Nunca lo convertimos a una escala nuestra, porque reescalar la nota de otro sería corregir nuestro propio examen             |
| **¿Coincide lo que dices con lo que haces?** | 16 comprobaciones que contrastan lo que tu tienda **anuncia** con lo que **responde de verdad**. Ningún escáner externo puede hacer esta parte, porque necesita tus credenciales |
| **Lo que hemos visto pasar**                 | Tráfico agéntico real en la ventana elegida: qué agentes llegaron, qué herramientas usaron, hasta dónde llegaron y dónde fallaron                                                   |

Si una comprobación no se ha podido hacer, la página la marca como **sin
comprobar** y da el motivo. Nunca se descarta ni cuenta como aprobada. «No hemos
podido mirar» y «hemos mirado y está bien» son respuestas distintas, y la página
te dice cuál estás leyendo.

### Qué mira cada comprobación

| Comprobación | Qué detecta                                                          |
| ------------ | -------------------------------------------------------------------- |
| C1           | Anuncias herramientas que tu tienda no sirve                         |
| C2           | Anuncias un protocolo de compra cuyo endpoint no responde            |
| C3           | El precio del catálogo no es el que se cobra                         |
| C4           | Se anuncia disponible lo que no lo está                              |
| C5           | Tu política de devoluciones dice cosas distintas según dónde se mire |
| C6           | Anuncias como disponible algo que está apagado                       |
| C7           | Reglas activadas que no pueden actuar por falta de datos             |
| C8           | Tus reglas observan pero no bloquean                                 |
| C9           | La forma de identificarse que anuncias no funciona                   |
| C10          | Un agente puede comprar cualquier importe sin tu confirmación        |
| C11          | El punto de venta usa reglas caducadas                               |
| C12          | Operaciones sin comprobante firmado                                  |
| C13          | Direcciones anunciadas que no funcionan                              |
| C14          | Los agentes ven datos desfasados de tu tienda                        |
| C15          | Credenciales de identidad a punto de caducar                         |
| C16          | El plazo de entrega que prometes no es el que cumples                |

Algunas comprobaciones necesitan algo más que tu configuración para ejecutarse, y
la página lo dice en vez de dejar un hueco:

- Necesita tu tienda conectada (C3, C4, C5, C14). Comparan contra tu catálogo
  real, y sin credenciales no hay con qué comparar.
- Necesita pedidos entregados (C16). Compara lo que prometes con lo que has
  cumplido, y eso exige historial.
- Esta vez no había nada que comparar. C12, por ejemplo, no tiene nada que mirar
  hasta que un agente completa una compra. Eso no es un suspenso.

Las comprobaciones se ejecutan una vez al día y la página enseña cada resultado
con su fecha, para que el veredicto de ayer se vea como el de ayer. Presentar
como actual un «todo bien» guardado sería justo el autoengaño que esta página
existe para cazar.

## Historial de cambios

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

- Email de soporte: support@trusteed.xyz
- Issues en GitHub: [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)

## Licencia

MIT. Ver [LICENSE](LICENSE) para el texto completo.
