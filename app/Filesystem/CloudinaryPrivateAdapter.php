<?php

namespace App\Filesystem;

use Cloudinary\Cloudinary;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\StreamWrapper;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Penyimpanan dokumen arsip di Cloudinary secara privat.
 *
 * - Semua file diunggah sebagai resource_type "raw" dengan delivery type "authenticated",
 *   sehingga URL publik biasa tidak bisa membuka file.
 * - File hanya dibaca dari sisi server memakai signed URL; URL tersebut tidak pernah
 *   dikirim ke browser. Browser selalu lewat route Laravel yang memeriksa otorisasi.
 * - Public ID = prefix + path relatif (ekstensi ikut), jadi kolom file_path di database
 *   tetap sama seperti pada disk lokal (mis. "arsip/abc.pdf").
 * - File lama yang belum dimigrasi tetap dibaca dari disk fallback (disk "public").
 */
class CloudinaryPrivateAdapter implements FilesystemAdapter
{
    private const RESOURCE_TYPE = 'raw';

    private const DELIVERY_TYPE = 'authenticated';

    /** @var array<string, ResponseInterface|null> */
    private array $headCache = [];

    private ExtensionMimeTypeDetector $mimeDetector;

    public function __construct(
        private readonly Cloudinary $cloudinary,
        private readonly Client $http,
        private readonly string $prefix = 'simarsip',
        private readonly ?FilesystemOperator $fallback = null,
    ) {
        $this->mimeDetector = new ExtensionMimeTypeDetector;
    }

    public function publicId(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        return $this->prefix === '' ? $path : trim($this->prefix, '/').'/'.$path;
    }

    private function signedUrl(string $path): string
    {
        return (string) $this->cloudinary->raw($this->publicId($path))
            ->deliveryType(self::DELIVERY_TYPE)
            ->signUrl(true)
            ->toUrl();
    }

    private function head(string $path): ?ResponseInterface
    {
        if (! array_key_exists($path, $this->headCache)) {
            try {
                $response = $this->http->head($this->signedUrl($path));
                $this->headCache[$path] = $response->getStatusCode() === 200 ? $response : null;
            } catch (Throwable) {
                $this->headCache[$path] = null;
            }
        }

        return $this->headCache[$path];
    }

    private function inCloud(string $path): bool
    {
        return $this->head($path) !== null;
    }

    private function inFallback(string $path): bool
    {
        try {
            return $this->fallback?->fileExists($path) ?? false;
        } catch (Throwable) {
            return false;
        }
    }

    public function fileExists(string $path): bool
    {
        return $this->inCloud($path) || $this->inFallback($path);
    }

    public function directoryExists(string $path): bool
    {
        // Cloudinary tidak punya direktori; harus false agar Storage::exists()
        // (fileExists || directoryExists) tidak salah menganggap file ada.
        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'arsip');
        file_put_contents($tmp, $contents);
        $stream = fopen($tmp, 'rb');

        try {
            $this->writeStream($path, $stream, $config);
        } finally {
            // SDK Cloudinary dapat menutup stream sendiri setelah upload.
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($tmp);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        // Upload multipart hanya dikenali sebagai file jika stream berasal dari file lokal
        // (Guzzle memakai path-nya sebagai filename). Stream lain disalin ke file sementara.
        $tmp = null;
        $uri = (string) (stream_get_meta_data($contents)['uri'] ?? '');
        if ($uri === '' || ! is_file($uri)) {
            $tmp = tempnam(sys_get_temp_dir(), 'arsip');
            $target = fopen($tmp, 'wb');
            stream_copy_to_stream($contents, $target);
            fclose($target);
            $contents = fopen($tmp, 'rb');
        }

        try {
            $this->cloudinary->uploadApi()->upload($contents, [
                'public_id' => $this->publicId($path),
                'resource_type' => self::RESOURCE_TYPE,
                'type' => self::DELIVERY_TYPE,
                'overwrite' => true,
                'invalidate' => true,
                'use_filename' => false,
                'unique_filename' => false,
                'filename_override' => basename($path),
            ]);
            unset($this->headCache[$path]);
        } catch (Throwable $e) {
            throw UnableToWriteFile::atLocation($path, 'Upload ke Cloudinary gagal: '.class_basename($e), $e);
        } finally {
            if ($tmp !== null) {
                if (is_resource($contents)) {
                    fclose($contents);
                }
                @unlink($tmp);
            }
        }
    }

    public function read(string $path): string
    {
        $stream = $this->readStream($path);

        try {
            return (string) stream_get_contents($stream);
        } finally {
            fclose($stream);
        }
    }

    public function readStream(string $path)
    {
        try {
            $response = $this->http->get($this->signedUrl($path), ['stream' => true]);
            if ($response->getStatusCode() === 200) {
                return StreamWrapper::getResource($response->getBody());
            }
        } catch (Throwable) {
            // lanjut ke fallback
        }

        if ($this->inFallback($path)) {
            return $this->fallback->readStream($path);
        }

        throw UnableToReadFile::fromLocation($path, 'File tidak ditemukan di Cloudinary maupun penyimpanan lama.');
    }

    public function delete(string $path): void
    {
        try {
            $this->cloudinary->uploadApi()->destroy($this->publicId($path), [
                'resource_type' => self::RESOURCE_TYPE,
                'type' => self::DELIVERY_TYPE,
                'invalidate' => true,
            ]);
            unset($this->headCache[$path]);

            if ($this->inFallback($path)) {
                $this->fallback->delete($path);
            }
        } catch (Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, 'Hapus file gagal: '.class_basename($e), $e);
        }
    }

    public function deleteDirectory(string $path): void
    {
        // Tidak dipakai aplikasi; sengaja tidak menghapus massal di Cloudinary.
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Cloudinary tidak membutuhkan direktori.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        throw UnableToSetVisibility::atLocation($path, 'Dokumen arsip selalu privat.');
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        $mime = $this->mimeDetector->detectMimeTypeFromPath($path);

        if (! $mime && ($head = $this->head($path))) {
            $mime = strtok($head->getHeaderLine('Content-Type'), ';') ?: null;
        }

        if (! $mime && $this->inFallback($path)) {
            $mime = $this->fallback->mimeType($path);
        }

        if (! $mime) {
            throw UnableToRetrieveMetadata::mimeType($path);
        }

        return new FileAttributes($path, null, null, null, $mime);
    }

    public function lastModified(string $path): FileAttributes
    {
        if ($head = $this->head($path)) {
            $time = strtotime($head->getHeaderLine('Last-Modified')) ?: time();

            return new FileAttributes($path, null, null, $time);
        }

        if ($this->inFallback($path)) {
            return new FileAttributes($path, null, null, $this->fallback->lastModified($path));
        }

        throw UnableToRetrieveMetadata::lastModified($path);
    }

    public function fileSize(string $path): FileAttributes
    {
        if (($head = $this->head($path)) && $head->hasHeader('Content-Length')) {
            return new FileAttributes($path, (int) $head->getHeaderLine('Content-Length'));
        }

        if ($this->inFallback($path)) {
            return new FileAttributes($path, $this->fallback->fileSize($path));
        }

        throw UnableToRetrieveMetadata::fileSize($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return [];
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $stream = $this->readStream($source);
            $this->writeStream($destination, $stream, $config);
            if (is_resource($stream)) {
                fclose($stream);
            }
        } catch (Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    /**
     * Unggah file lama dari disk fallback ke Cloudinary (dipakai command migrasi).
     */
    public function existsInCloud(string $path): bool
    {
        unset($this->headCache[$path]);

        return $this->inCloud($path);
    }
}
