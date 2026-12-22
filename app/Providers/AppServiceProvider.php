<?php

namespace App\Providers;

use App\Filesystem\CloudinaryPrivateAdapter;
use Cloudinary\Cloudinary;
use Cloudinary\Configuration\Configuration;
use GuzzleHttp\Client;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
