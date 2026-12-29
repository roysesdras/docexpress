<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use Dotenv\Dotenv;

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

if (is_file($rootDir . '/.env')) {
    Dotenv::createImmutable($rootDir)->safeLoad();
}

$debug = (bool) config('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_STRICT));
date_default_timezone_set((string) config('app.timezone', 'UTC'));

Session::start();

try {
    $router = new Router();
    $registerRoutes = require $rootDir . '/config/routes.php';
    $registerRoutes($router);

    $request = new Request();
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $exception) {
    error_log(sprintf(
        "[%s] %s in %s:%d\n%s",
        date('c'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    ));

    if ($debug) {
        Response::html(
            '<pre style="font-family:monospace;padding:24px;background:#fef2f2;color:#991b1b;white-space:pre-wrap;">'
            . e($exception::class . ': ' . $exception->getMessage() . "\n\n" . $exception->getTraceAsString())
            . '</pre>',
            500
        )->send();
    } else {
        try {
            $errorHtml = \App\Core\View::render('errors/404', [
                'title' => 'Erreur interne | DocExpress',
                'code' => 500,
                'message' => 'Une erreur interne est survenue. Nos équipes ont été informées, veuillez réessayer dans un instant.',
            ], 'public');
            Response::html($errorHtml, 500)->send();
        } catch (Throwable) {
            Response::html('Une erreur interne est survenue.', 500)->send();
        }
    }
}
