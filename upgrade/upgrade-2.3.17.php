<?php

declare(strict_types=1);

/**
 * Upgrade script to 2.3.17 — versión de seguridad.
 *
 * Hasta 2.3.16 los scripts se llamaban `upgrade/X.Y.Z.php` (sin prefijo `upgrade-`) y PrestaShop nunca los
 * ejecutó: las tiendas actualizadas conservan el override `PaymentModule` de la versión que instalaron
 * (GHSA-2j2x-5q52-g48m) y les faltan tablas, hooks y pestañas. Aquí se repone todo, también para las que ya
 * figuran en 2.3.16 y por tanto no ejecutarán los scripts anteriores.
 *
 * Un fallo no aborta la actualización (PrestaShop desactivaría el módulo): queda en Parámetros avanzados > Registros.
 *
 * @param \Trusteed $module
 */
function upgrade_module_2_3_17($module): bool
{
    trusteed_2_3_17_replace_override($module);

    try {
        \Trusteed\Storage\CartAgentStorage::createTable();
        \Trusteed\Storage\CartAgentStorage::ensureChannelColumn();
        \Trusteed\Storage\CartAgentStorage::ensureIndexes();
        \Trusteed\Enforcement\DbBrowserSignatureStore::migrate();
        $module->registerHook('displayHeader');
        $module->registerHook('actionFrontControllerInitAfter');
        $module->registerHook('actionValidateOrder');
        $module->syncAdminTabs();
    } catch (\Throwable $e) {
        trusteed_2_3_17_log('no se pudieron completar tablas, hooks o menú: ' . $e->getMessage(), 3);
    }

    return true;
}

/**
 * `installOverrides()` a secas lanza «already overridden» sobre el override viejo: hay que quitar antes el nuestro.
 * `uninstallOverrides()` sólo retira los métodos marcados `module: trusteed`; los de otros módulos se quedan.
 * Si reponerlo falla, se restaura el fichero tal como estaba: un override viejo es mejor que ninguno.
 *
 * @param \Trusteed $module
 */
function trusteed_2_3_17_replace_override($module): void
{
    $file     = _PS_OVERRIDE_DIR_ . 'classes/PaymentModule.php';
    $previous = is_file($file) ? (string) file_get_contents($file) : null;

    try {
        // Desactivado en todas las tiendas: no debe quedar override (2.3.1/2.3.14 lo reponen y entonces falla «Activar»).
        $shops = (int) \Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'module_shop` WHERE `id_module` = ' . (int) $module->id
        );
        if ($shops === 0) {
            if (!$module->uninstallOverrides()) {
                throw new \RuntimeException('no se pudo quitar el override del módulo desactivado');
            }
            return;
        }
        if (!$module->uninstallOverrides() || !$module->installOverrides()) {
            throw new \RuntimeException('PrestaShop devolvió false');
        }
        trusteed_2_3_17_log('override PaymentModule actualizado', 1);
    } catch (\Throwable $e) {
        if ($previous !== null) {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0755, true);
            }
            if (file_put_contents($file, $previous) === false) {
                trusteed_2_3_17_log('ATENCIÓN: no se pudo restaurar override/classes/PaymentModule.php', 3);
            }
            \PrestaShopAutoload::getInstance()->generateIndex();
        }
        trusteed_2_3_17_log(
            'ATENCIÓN: el override PaymentModule NO se ha actualizado y el control del checkout puede seguir en la versión'
            . ' vulnerable o no estar activo. Revise override/classes/PaymentModule.php (permisos o conflicto con otro'
            . ' módulo) y desactive y vuelva a activar el módulo. Detalle: ' . $e->getMessage(),
            3
        );
    }
}

function trusteed_2_3_17_log(string $message, int $severity): void
{
    if (class_exists('PrestaShopLogger')) {
        \PrestaShopLogger::addLog('[trusteed.upgrade.2.3.17] ' . $message, $severity, null, null, null, true);
    }
}
