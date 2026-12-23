<?php

namespace App\Providers;

use App\Filesystem\CloudinaryPrivateAdapter;
use Cloudinary\Cloudinary;
use Cloudinary\Configuration\Configuration;
use GuzzleHttp\Client;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    /** Highest page number any paginated list accepts. */
    public const MAX_PAGE = 10000;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One random CSP nonce per request; Blade prints it on every <script> tag and the
        // SecurityHeaders middleware puts the same value into the Content-Security-Policy.
        $this->app->singleton('csp.nonce', fn () => base64_encode(random_bytes(16)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Only accept page numbers that are integers between 1 and MAX_PAGE. Anything else
        // (text, zero, negative, huge values that would overflow the query offset) falls back
        // to page 1, or to MAX_PAGE when the number is simply too large.
        Paginator::currentPageResolver(function (string $pageName = 'page'): int {
            $page = request()->input($pageName);

            if (! is_scalar($page) || filter_var($page, FILTER_VALIDATE_INT) === false || (int) $page < 1) {
                return 1;
            }

            return min((int) $page, self::MAX_PAGE);
        });

        Storage::extend('cloudinary_private', function ($app, array $config) {
            $configuration = new Configuration((string) config('cloudinary.cloud_url'));
            $configuration->url->secure = true;
            $configuration->url->longUrlSignature = false;
            $configuration->url->analytics = false;

            $adapter = new CloudinaryPrivateAdapter(
                new Cloudinary($configuration),
                new Client(['http_errors' => false, 'timeout' => $config['timeout'] ?? 60, 'connect_timeout' => 10]),
                $config['prefix'] ?? 'simarsip',
                isset($config['fallback_disk']) ? Storage::disk($config['fallback_disk'])->getDriver() : null,
            );

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
