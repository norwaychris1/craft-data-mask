<?php
// With DATAMASK_CRAFT_BASE set (a Craft project folder with Data Mask installed), boot that whole Craft
// app so the tests in tests/integration can run. Without it only the unit tests run.
$craftBase = getenv('DATAMASK_CRAFT_BASE');
if ($craftBase && is_file($craftBase . '/bootstrap.php')) {
    require $craftBase . '/bootstrap.php';
    require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';
    return;
}

// Finds Composer's autoloader: DATAMASK_AUTOLOAD, then this plugin's own vendor, then a Craft project above it.
$candidates = array_filter([
    getenv('DATAMASK_AUTOLOAD') ?: null,
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
]);
foreach ($candidates as $file) {
    if (is_file($file)) {
        require $file;
        require_once dirname($file) . '/yiisoft/yii2/Yii.php';
        spl_autoload_register(function ($class) {
            $prefix = 'urgesta\\datamask\\';
            if (strpos($class, $prefix) === 0) {
                $path = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($path)) {
                    require $path;
                }
            }
        });
        return;
    }
}
fwrite(STDERR, "No Composer autoloader found. Set DATAMASK_AUTOLOAD to a vendor/autoload.php that has yiisoft/yii2.\n");
exit(1);
