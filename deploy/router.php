<?php

/*
 * Router del servidor integrado de PHP (`php -S`) para la imagen. Equivale al de `php artisan serve`
 * (vendor/laravel/framework/.../server.php), pero no depende del directorio de trabajo: los ficheros
 * reales de public/ (build, favicon...) se sirven tal cual y todo lo demás pasa por index.php.
 */

$public = dirname(__DIR__).'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '');

// Un fichero real dentro de public/ (nunca un .php: solo index.php se ejecuta) lo sirve el servidor.
if ($uri !== '/' && ! str_ends_with($uri, '.php') && is_file($public.$uri)) {
    return false;
}

require_once $public.'/index.php';
