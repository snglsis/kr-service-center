<?php
// Мінімальний автозавантажувач для запуску модульних тестів без Laravel/Composer (App\ -> app/).
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__.'/../app/'.str_replace('\\', '/', substr($class, 4)).'.php';
        if (is_file($file)) { require $file; }
    }
});
