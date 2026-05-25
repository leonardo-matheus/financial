<?php

/**
 * Shim para shared hosting: este arquivo vai para public_html/index.php
 * O Laravel real fica em ../finance-app/ (fora do webroot).
 *
 * Para usar:
 *   1) Suba o projeto inteiro para /home/d3f4ltco/finance-app/ (fora do public_html)
 *   2) Apague o public_html/ vazio
 *   3) Crie public_html/ novo com este arquivo (renomeado para index.php)
 *      + .htaccess (ver public_html_htaccess) + favicon.ico + robots.txt + assets de build
 *   4) Suba via FTP o conteúdo de finance-app/public/build/ para public_html/build/
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../finance-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../finance-app/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../finance-app/bootstrap/app.php';

$app->handleRequest(Request::capture());
