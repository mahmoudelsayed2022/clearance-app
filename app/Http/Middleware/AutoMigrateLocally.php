<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Local demo convenience: when new migration files arrive (for example after
 * an update is copied in while the server is running), run them and the
 * idempotent seeders before handling the request.
 *
 * Only active when APP_ENV=local and AUTO_MIGRATE=true. Never use in production.
 */
class AutoMigrateLocally
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isLocal() && config('app.auto_migrate')) {
            $this->migrateIfNeeded();
        }

        return $next($request);
    }

    private function migrateIfNeeded(): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        $fingerprint = md5(implode('|', array_map('basename', $files)));
        $marker = storage_path('framework/migrations.fingerprint');

        if (is_file($marker) && trim((string) file_get_contents($marker)) === $fingerprint) {
            return;
        }

        // One request at a time does the work; others wait briefly.
        Cache::lock('auto-migrate', 120)->block(60, function () use ($marker, $fingerprint) {
            if (is_file($marker) && trim((string) file_get_contents($marker)) === $fingerprint) {
                return;
            }

            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);

            file_put_contents($marker, $fingerprint);
        });
    }
}
