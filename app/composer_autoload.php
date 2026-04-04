<?php

$composerAutoload = __DIR__ . '/../vendor/autoload.php';

try {
    return require $composerAutoload;
} catch (\Throwable $e) {
    $isStaticLoaderScopeError =
        strpos($e->getMessage(), 'Cannot modify property Composer\\Autoload\\ClassLoader::$') !== false
        && strpos(str_replace('\\', '/', $e->getFile()), 'vendor/composer/autoload_static.php') !== false;

    if (!$isStaticLoaderScopeError) {
        throw $e;
    }
}

require_once __DIR__ . '/../vendor/composer/platform_check.php';
require_once __DIR__ . '/../vendor/composer/ClassLoader.php';

$loader = new \Composer\Autoload\ClassLoader(__DIR__ . '/../vendor');

$map = require __DIR__ . '/../vendor/composer/autoload_namespaces.php';
foreach ($map as $namespace => $path) {
    $loader->set($namespace, $path);
}

$map = require __DIR__ . '/../vendor/composer/autoload_psr4.php';
foreach ($map as $namespace => $path) {
    $loader->setPsr4($namespace, $path);
}

$classMap = require __DIR__ . '/../vendor/composer/autoload_classmap.php';
if ($classMap) {
    $loader->addClassMap($classMap);
}

$autoloadFiles = __DIR__ . '/../vendor/composer/autoload_files.php';
if (is_file($autoloadFiles)) {
    foreach ((require $autoloadFiles) as $file) {
        require_once $file;
    }
}

$loader->register(true);

return $loader;
