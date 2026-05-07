<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Facade;

/*
|--------------------------------------------------------------------------
| Bootstrap Laravel Framework
|--------------------------------------------------------------------------
|
| This script is responsible for loading the autoloader and creating the
| application instance. It also handles console commands and exceptions.
|
*/

require_once __DIR__.'/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all of the various parts.
|
*/

// On Vercel use a custom Application that redirects bootstrap/cache to /tmp
if (!empty($_ENV['APP_STORAGE_PATH'])) {
    $app = new App\VercelApplication(
        $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
    );
    $app->useStoragePath($_ENV['APP_STORAGE_PATH']);
} else {
    $app = new Illuminate\Foundation\Application(
        $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)
    );
}

/*
|--------------------------------------------------------------------------
| Bind Important Interfaces
|--------------------------------------------------------------------------
|
| Next, we need to bind some important interfaces into the container so
| we will be able to resolve them when needed. The kernels serve the
| incoming requests to this application from both the web and CLI.
|
*/

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);

/*
|--------------------------------------------------------------------------
| Return The Application
|--------------------------------------------------------------------------
|
| This script returns the application instance. The instance that is
| returned by this script is the one that is used by the container
| to resolve any bindings or dependencies that are needed later.
|
*/

return $app;