<?php

namespace App\Providers;

use App\Support\Hospital;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('hospital-login', function (Request $request): array {
            $email = $request->input('email');
            $identity = is_string($email) ? Str::lower(trim($email)) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(60)->by('ip:'.$ip),
                Limit::perMinute(8)->by('identity:'.hash('sha256', $identity.'|'.$ip)),
            ];
        });

        $connection = DB::connection();

        if ($this->app->environment('testing')) {
            if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
                throw new RuntimeException('Hospital feature tests require SQLite in memory.');
            }

            return;
        }

        $expected = Hospital::expectedDatabaseName();
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== $expected) {
            throw new RuntimeException("This application requires the dedicated MySQL schema {$expected}.");
        }
    }
}
