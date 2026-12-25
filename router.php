<?php
// Разрешаем только перечисленные страницы и статические ресурсы.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if ($path === '/') $path = '/index.php';
if (preg_match('~^/(index|welcome|register|login|logout|dashboard|settings|applications|calculator|consultant)\.php$~D', $path)) {
    require __DIR__ . $path;
} elseif (in_array($path, ['/assets/css/style.css','/assets/js/app.js','/assets/lake.svg'], true)) {
    header('Content-Type: ' . match(pathinfo($path, PATHINFO_EXTENSION)) {
        'css'=>'text/css', 'js'=>'application/javascript', 'svg'=>'image/svg+xml'
    });
    readfile(__DIR__ . $path);
} else {
    http_response_code(404);
    echo 'Страница не найдена';
}
