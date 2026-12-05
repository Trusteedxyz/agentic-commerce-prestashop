<?php

declare(strict_types=1);

/**
 * Upgrade script to 2.3.14 — firma de navegador verificada, arrastrada por sesión y carrito.
 *
 *  - tabla `trusteed_browser_signature` y sus columnas de rastro (idempotente: CREATE IF NOT EXISTS + ALTER si falta).
 *  - hooks `actionFrontControllerInitAfter` (verifica sólo las peticiones con firma) y `actionValidateOrder`
 *    (enlaza carrito→pedido).
 *  - reinstala los overrides, como 2.3.1: el `PaymentModule.php` copiado en la tienda no se refresca solo y
 *    sin esto no cargaría las clases nuevas.
 *
 * Defensivo, como los anteriores: un fallo no aborta la actualización; el peor caso es el estado anterior.
 *
 * @param \Trusteed $module
 */
function upgrade_module_2_3_14($module): bool
{
    try {
        \Trusteed\Enforcement\DbBrowserSignatureStore::migrate();
        $module->registerHook('actionFrontControllerInitAfter');
        $module->registerHook('actionValidateOrder');
        if (method_exists($module, 'installOverrides')) {
            $module->installOverrides();
        }
    } catch (\Throwable $e) {
        if (class_exists('PrestaShopLogger')) {
            \PrestaShopLogger::addLog('[trusteed.upgrade.2.3.14] failed: ' . $e->getMessage(), 3, null, null, null, true);
        }
    }

    return true;
}
