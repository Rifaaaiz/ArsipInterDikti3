<?php

namespace App\Console\Commands;

use App\Filesystem\CloudinaryPrivateAdapter;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Uji end-to-end disk "arsip" di Cloudinary dengan file percobaan (bukan data asli):
 * upload PDF -> exists -> baca ulang -> pastikan URL tanpa tanda tangan ditolak -> hapus.
 */
class CloudinarySelfTest extends Command
{
    protected $signature = 'arsip:cloud-selftest';

    protected $description = 'Uji upload/baca/hapus file percobaan di Cloudinary privat';

    public function handle(): int
    {
        $disk = Storage::disk('arsip');
        $adapter = $disk->getAdapter();
        if (! $adapter instanceof CloudinaryPrivateAdapter) {
            $this->error('ARSIP_STORAGE bukan cloudinary.');

            return self::FAILURE;
        }

        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj "
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
        $path = 'selftest/qa-'.Str::lower(Str::random(16)).'.pdf';
        $ok = true;
        $step = function (string $name, bool $pass, string $info = '') use (&$ok) {
            $ok = $ok && $pass;
            $this->line(($pass ? '[OK]   ' : '[GAGAL] ').$name.($info !== '' ? " - {$info}" : ''));
        };

        try {
            $step('upload', $disk->put($path, $pdf));
            $step('exists', $disk->exists($path));
            $step('baca ulang identik', $disk->get($path) === $pdf);
            $step('mime', $disk->mimeType($path) === 'application/pdf', (string) $disk->mimeType($path));

            $cloud = parse_url((string) config('cloudinary.cloud_url'), PHP_URL_HOST);
            $publicId = $adapter->publicId($path);
            $http = new Client(['http_errors' => false, 'timeout' => 30]);
            foreach (['upload', 'authenticated'] as $type) {
                $status = $http->get("https://res.cloudinary.com/{$cloud}/raw/{$type}/{$publicId}")->getStatusCode();
                $step("URL tanpa tanda tangan ({$type}) ditolak", $status !== 200, "HTTP {$status}");
            }

            $step('hapus', $disk->delete($path));
            // Invalidasi CDN Cloudinary butuh beberapa detik setelah destroy.
            $gone = false;
            for ($i = 0; $i < 12 && ! $gone; $i++) {
                $gone = ! $adapter->existsInCloud($path);
                if (! $gone) {
                    sleep(5);
                }
            }
            $step('tidak ada setelah hapus', $gone);
        } catch (Throwable $e) {
            $step('exception', false, class_basename($e).': '.preg_replace('/[A-Za-z0-9_-]{25,}/', '<redacted>', $e->getMessage()));
        }

        $this->line($ok ? 'HASIL: BERHASIL' : 'HASIL: GAGAL');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
