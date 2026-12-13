<?php

declare(strict_types=1);

namespace {
    if (!defined('_PS_OVERRIDE_DIR_')) {
        define('_PS_OVERRIDE_DIR_', sys_get_temp_dir() . '/trusteed-override-' . getmypid() . '/');
    }
    if (!class_exists('PrestaShopAutoload')) {
        class PrestaShopAutoload
        {
            public static function getInstance(): self { return new self(); }
            public function generateIndex(): void {}
        }
    }
}

namespace Trusteed\Tests\Upgrade {

    require_once __DIR__ . '/../enforcement/ValidateOrderHookFlowHarness.php';
    require_once __DIR__ . '/../../src/Storage/CartAgentStorage.php';
    require_once __DIR__ . '/../../src/Enforcement/BrowserSignatureStore.php';
    require_once __DIR__ . '/../../src/Enforcement/DbBrowserSignatureStore.php';
    require_once __DIR__ . '/../../upgrade/upgrade-2.3.17.php';

    use PHPUnit\Framework\TestCase;

    final class Upgrade2317Test extends TestCase
    {
        private const OLD = "<?php\n/*\n    * module: trusteed\n    * version: 2.3.0\n    */\n";

        private string $file;

        protected function setUp(): void
        {
            $this->file = _PS_OVERRIDE_DIR_ . 'classes/PaymentModule.php';
            if (!is_dir(dirname($this->file))) {
                mkdir(dirname($this->file), 0755, true);
            }
            file_put_contents($this->file, self::OLD);
            \Db::$valueToReturn = 1;
        }

        public function testADisabledModuleEndsUpWithoutOverride(): void
        {
            \Db::$valueToReturn = 0;
            $module = $this->module(false);

            upgrade_module_2_3_17($module);

            self::assertFileDoesNotExist($this->file);
            self::assertNotContains('install', $module->calls);
        }

        private function module(bool $installFails): object
        {
            return new class ($this->file, $installFails) {
                public int $id = 7;
                /** @var list<string> */
                public array $calls = [];
                public function __construct(private string $file, private bool $installFails) {}
                public function uninstallOverrides(): bool { $this->calls[] = 'uninstall'; unlink($this->file); return true; }
                public function installOverrides(): bool
                {
                    $this->calls[] = 'install';
                    if ($this->installFails) {
                        throw new \Exception('already overridden');
                    }
                    file_put_contents($this->file, 'new');
                    return true;
                }
                public function registerHook($h): bool { $this->calls[] = $h; return true; }
                public function syncAdminTabs(): bool { $this->calls[] = 'tabs'; return true; }
            };
        }

        public function testRemovesTheOldOverrideBeforeInstallingTheNewOneAndRepairsTheRest(): void
        {
            $module = $this->module(false);

            self::assertTrue(upgrade_module_2_3_17($module));
            self::assertSame('new', file_get_contents($this->file));
            self::assertSame(
                ['uninstall', 'install', 'displayHeader', 'actionFrontControllerInitAfter', 'actionValidateOrder', 'tabs'],
                $module->calls
            );
        }

        public function testRestoresThePreviousOverrideWhenTheNewOneCannotBeInstalled(): void
        {
            self::assertTrue(upgrade_module_2_3_17($this->module(true)));
            self::assertSame(self::OLD, file_get_contents($this->file));
        }

        public function testEveryUpgradeScriptHasTheNamePrestaShopLoads(): void
        {
            foreach (glob(__DIR__ . '/../../upgrade/*.php') ?: [] as $script) {
                self::assertMatchesRegularExpression('/^upgrade-\d+\.\d+\.\d+\.php$/', basename($script));
            }
        }
    }
}
