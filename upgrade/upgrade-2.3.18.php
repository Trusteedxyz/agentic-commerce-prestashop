<?php

declare(strict_types=1);

/**
 * Upgrade script to 2.3.18 — cotización de envío para agentes, descubrimiento en el dominio y tools de lectura.
 *
 *  - ajustes nuevos, apagados; un valor que ya exista no se toca.
 *  - hooks `moduleRoutes` y `displayHeader` (idempotente; instalaciones antiguas pueden no tenerlos).
 *  - borra la caché `TRUSTEED_UCP_WELLKNOWN_CACHE`, que ya nadie lee.
 *  - añade `GET languages` a la clave de lectura ya creada, si la hay. Una sola fila: la clave no se lee,
 *    no se regenera y los demás permisos quedan como estén.
 *
 * Un fallo no aborta la actualización; el peor caso es el estado anterior, y queda en Registros.
 *
 * @param \Trusteed $module
 */
function upgrade_module_2_3_18($module): bool
{
    try {
        \Trusteed\Service\AgentSurfaceFlags::installDefaults();
        $module->registerHook('moduleRoutes');
        $module->registerHook('displayHeader');
        \Configuration::deleteByName('TRUSTEED_UCP_WELLKNOWN_CACHE');
        $account = '`' . _DB_PREFIX_ . 'webservice_account`';
        $permission = '`' . _DB_PREFIX_ . 'webservice_permission`';
        $granted = \Db::getInstance()->execute(
            "INSERT INTO $permission (`resource`, `method`, `id_webservice_account`)"
            . " SELECT 'languages', 'GET', a.`id_webservice_account` FROM $account a"
            . " WHERE a.`description` = '" . \Trusteed\Service\ReadOnlyWebserviceKey::DESCRIPTION . "'"
            . " AND NOT EXISTS (SELECT 1 FROM $permission p WHERE p.`id_webservice_account` = a.`id_webservice_account`"
            . " AND p.`resource` = 'languages' AND p.`method` = 'GET')"
        );
        // execute() devuelve false sin lanzar: sin esto el fallo no dejaría rastro.
        if (!$granted && class_exists('PrestaShopLogger')) {
            \PrestaShopLogger::addLog('[trusteed.upgrade.2.3.18] could not add GET languages to the read-only Webservice key', 2, null, null, null, true);
        }
    } catch (\Throwable $e) {
        if (class_exists('PrestaShopLogger')) {
            \PrestaShopLogger::addLog('[trusteed.upgrade.2.3.18] failed: ' . $e->getMessage(), 3, null, null, null, true);
        }
    }

    return true;
}
