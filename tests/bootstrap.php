<?php

declare(strict_types=1);

// Composer's autoloader when `composer install` ran; otherwise PSR-4 lookups in the folder named by
// NEXBIT_PHP_DEPS (a system PHP library folder such as /usr/share/php holding Psr/ and GuzzleHttp/).
$vendor = __DIR__ . '/../vendor/autoload.php';
if (is_file($vendor)) {
    require $vendor;
}
spl_autoload_register(static function (string $class): void {
    $roots = ['Nexbit\\Send\\Tests\\' => __DIR__ . '/', 'Nexbit\\Send\\' => __DIR__ . '/../src/'];
    foreach ($roots as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $f = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($f)) {
                require $f;
            }
            return;
        }
    }
    $deps = getenv('NEXBIT_PHP_DEPS');
    if ($deps) {
        $f = rtrim($deps, '/') . '/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
