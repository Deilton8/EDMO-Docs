<?php

declare(strict_types=1);

/**
 * Ponto único de arranque: define a raiz da aplicação, regista o autoloader
 * (PSR-4: App\ => app/) e carrega as funções auxiliares globais.
 */

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/app/Support/helpers.php';
