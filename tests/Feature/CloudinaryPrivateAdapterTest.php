<?php

namespace Tests\Feature;

use App\Filesystem\CloudinaryPrivateAdapter;
use Cloudinary\Cloudinary;
use Cloudinary\Configuration\Configuration;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use Tests\TestCase;

class CloudinaryPrivateAdapterTest extends TestCase
{
    private array $requests = [];

    private function disk(array $responses, bool $withFallback = true): FilesystemAdapter
    {
        $this->requests = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->requests));

        $config = new Configuration('cloudinary://123456789012345:fake-secret-for-tests@demo-cloud');
        $config->url->secure = true;
        $config->url->longUrlSignature = true;
        $config->url->analytics = false;

        Storage::fake('public');
        $adapter = new CloudinaryPrivateAdapter(
            new Cloudinary($config),
            new Client(['handler' => $stack, 'http_errors' => false]),
            'simarsip',
            $withFallback ? Storage::disk('public')->getDriver() : null,
        );

        return new FilesystemAdapter(new Filesystem($adapter), $adapter);
    }

    public function test_exists_and_read_use_signed_authenticated_raw_url(): void
    {
        $disk = $this->disk([
            new Response(200, ['Content-Length' => '11']),
            new Response(200, [], '%PDF-isi-uji'),
        ]);

        $this->assertTrue($disk->exists('arsip/abc.pdf'));
        $this->assertSame('%PDF-isi-uji', $disk->get('arsip/abc.pdf'));

        $url = (string) $this->requests[0]['request']->getUri();
        $this->assertStringContainsString('/demo-cloud/raw/authenticated/s--', $url);
        $this->assertStringEndsWith('/simarsip/arsip/abc.pdf', $url);
        $this->assertSame('HEAD', $this->requests[0]['request']->getMethod());
    }

    public function test_missing_file_falls_back_to_legacy_public_disk(): void
    {
        $disk = $this->disk([
            new Response(404),
            new Response(404),
        ]);
        Storage::disk('public')->put('arsip/lama.pdf', 'file-lama');

        $this->assertTrue($disk->exists('arsip/lama.pdf'));
        $this->assertSame('file-lama', $disk->get('arsip/lama.pdf'));
        $this->assertFalse($disk->exists('arsip/tidak-ada.pdf'));
    }

    public function test_response_streams_with_mime_from_extension_and_cloud_length(): void
    {
        $disk = $this->disk([
            new Response(200, ['Content-Length' => '12', 'Content-Type' => 'application/octet-stream']),
            new Response(200, [], '%PDF-isi-uji'),
        ]);

        $response = $disk->response('arsip/abc.pdf', 'abc.pdf', [], 'inline');

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('12', $response->headers->get('Content-Length'));
        ob_start();
        $response->sendContent();
        $this->assertSame('%PDF-isi-uji', ob_get_clean());
    }

    public function test_public_url_is_never_exposed(): void
    {
        $disk = $this->disk([]);

        $this->expectException(\RuntimeException::class);
        $disk->url('arsip/abc.pdf');
    }
}
