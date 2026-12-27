<?php

declare(strict_types=1);

/*
 * Test harness: a throw-away WHMCS root whose modules/addons/hitechcloud is the core checkout
 * (CI clones hitechcloud-whmcs-core into ./core; override with HITECHCLOUD_CORE_DIR).
 */
define('WHMCS', true);
define('HITECHCLOUD_RESELLER_TESTING', true);

$core = rtrim((string) (getenv('HITECHCLOUD_CORE_DIR') ?: dirname(__DIR__) . '/core'), '/');
if (!is_file($core . '/modules/addons/hitechcloud/vendor/autoload.php')) {
    fwrite(STDERR, "Core not found at $core: git clone https://github.com/hitechcloudvn/hitechcloud-whmcs-core core && composer install --working-dir=core\n");
    exit(1);
}
$root = sys_get_temp_dir() . '/hc-whmcs-root-' . getmypid();
@mkdir($root . '/modules/addons', 0777, true);
if (!file_exists($root . '/modules/addons/hitechcloud')) {
    symlink($core . '/modules/addons/hitechcloud', $root . '/modules/addons/hitechcloud');
}
register_shutdown_function(static function () use ($root): void {
    @unlink($root . '/modules/addons/hitechcloud');
    @rmdir($root . '/modules/addons');
    @rmdir($root . '/modules');
    @rmdir($root);
});
define('ROOTDIR', $root);

require $core . '/modules/addons/hitechcloud/vendor/autoload.php';
require $core . '/stubs/whmcs.php';
require $core . '/tests/Support/WhmcsDb.php';
require $core . '/tests/Support/MockApi.php';
require dirname(__DIR__) . '/modules/servers/hitechcloud_storage/hitechcloud_storage.php';
