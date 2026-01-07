<?php

use Illuminate\Support\Facades\Artisan;

require_once __DIR__ . '/../vendor/autoload.php';

(new Laravel\Lumen\Bootstrap\LoadEnvironmentVariables(dirname(__DIR__)))->bootstrap();

date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));
$app = new Laravel\Lumen\Application(dirname(__DIR__));

$app->configure('app');
$app->configure('mail');

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class
);
$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->register(Illuminate\Mail\MailServiceProvider::class);

$app->alias('mail.manager', Illuminate\Mail\MailManager::class);
$app->alias('mail.manager', Illuminate\Contracts\Mail\Factory::class);

$app->alias('mailer', Illuminate\Mail\Mailer::class);
$app->alias('mailer', Illuminate\Contracts\Mail\Mailer::class);
$app->alias('mailer', Illuminate\Contracts\Mail\MailQueue::class);

$app->withFacades(true, [
    Illuminate\Support\Facades\DB::class => 'DB',
    Illuminate\Support\Facades\Mail::class => 'Mail'
]);

$app->middleware([
    App\Http\Middleware\CorsMiddleware::class,
    App\Http\Middleware\ThrottleRequests::class
]);

$app->routeMiddleware([ 'auth' => App\Http\Middleware\ShadowAuthenticate::class ]);

$app->router->group(['namespace' => 'App\Http\Controllers', 'prefix' => '/api'], function ($router) {
    require __DIR__ . '/api.php';
});

$app->router->group(['namespace' => 'App\Http\Controllers'], function ($router) {
    $router->get('/quiz/{id}', function () {
        return file_get_contents('card.html');
    });
    $router->get('/', fn () => Artisan::call('migrate'));
});

return $app;
