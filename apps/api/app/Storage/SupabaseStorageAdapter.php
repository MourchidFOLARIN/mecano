<?php

declare(strict_types=1);

namespace App\Storage;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\StorageAttributes;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;

final class SupabaseStorageAdapter implements FilesystemAdapter
{
    public function __construct(
        private readonly string $proxyUrl,
        private readonly string $token,
        private readonly string $publicBaseUrl,
        private readonly int $timeoutSeconds = 20,
    ) {}

    public function getUrl(string $path): string
    {
        $clean = ltrim($path, '/');
        $encoded = implode('/', array_map('rawurlencode', explode('/', $clean)));

        return rtrim($this->publicBaseUrl, '/').'/'.$encoded;
    }

    public function fileExists(string $path): bool
    {
        $response = $this->client()->head($this->proxyUrl, [
            'path' => $this->normalize($path),
        ]);

        return $response->successful();
    }

    public function directoryExists(string $path): bool
    {
        $clean = trim($path, '/');

        return $clean === '' || $clean === 'vehicles' || $clean === 'livewire-tmp'
            || str_starts_with($clean, 'vehicles/')
            || str_starts_with($clean, 'livewire-tmp/');
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $mime = $this->detectMime($contents, $config);
        $url = $this->proxyUrl.'?'.http_build_query(['path' => $this->normalize($path)]);

        $response = $this->client()
            ->withBody($contents, $mime)
            ->put($url);

        if (! $response->successful()) {
            throw UnableToWriteFile::atLocation($path, 'HTTP '.$response->status());
        }
    }

    /**
     * @param  resource  $contents
     */
    public function writeStream(string $path, $contents, Config $config): void
    {
        $data = stream_get_contents($contents);
        if ($data === false) {
            throw UnableToWriteFile::atLocation($path, 'Unable to read upload stream.');
        }

        $this->write($path, $data, $config);
    }

    public function read(string $path): string
    {
        $response = $this->client()->get($this->proxyUrl, [
            'path' => $this->normalize($path),
        ]);

        if (! $response->successful()) {
            throw UnableToReadFile::fromLocation($path, 'HTTP '.$response->status());
        }

        return $response->body();
    }

    /**
     * @return resource
     */
    public function readStream(string $path)
    {
        $contents = $this->read($path);
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            throw UnableToReadFile::fromLocation($path, 'Unable to open memory stream.');
        }

        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $url = $this->proxyUrl.'?'.http_build_query(['path' => $this->normalize($path)]);
        $response = $this->client()->delete($url);

        if (! $response->successful() && $response->status() !== 404) {
            throw UnableToDeleteFile::atLocation($path, 'HTTP '.$response->status());
        }
    }

    public function deleteDirectory(string $path): void
    {
        foreach ($this->listContents($path, true) as $item) {
            if ($item->isFile()) {
                $this->delete($item->path());
            }
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Le stockage objet Supabase ne nécessite pas de création explicite de dossier.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Le bucket public gère la visibilité en lecture.
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($this->normalize($path), visibility: Visibility::PUBLIC);
    }

    public function mimeType(string $path): FileAttributes
    {
        $headers = $this->headHeaders($path);
        $mime = $headers['content-type'] ?? null;

        if (! is_string($mime) || $mime === '') {
            throw UnableToRetrieveMetadata::mimeType($path);
        }

        return new FileAttributes($this->normalize($path), mimeType: trim(explode(';', $mime)[0]));
    }

    public function lastModified(string $path): FileAttributes
    {
        $headers = $this->headHeaders($path);
        $raw = $headers['last-modified'] ?? null;
        $timestamp = is_string($raw) ? strtotime($raw) : false;

        if ($timestamp === false) {
            throw UnableToRetrieveMetadata::lastModified($path);
        }

        return new FileAttributes($this->normalize($path), lastModified: $timestamp);
    }

    public function fileSize(string $path): FileAttributes
    {
        $headers = $this->headHeaders($path);
        $raw = $headers['content-length'] ?? null;

        if (! is_numeric($raw)) {
            throw UnableToRetrieveMetadata::fileSize($path);
        }

        return new FileAttributes($this->normalize($path), fileSize: (int) $raw);
    }

    /**
     * @return iterable<StorageAttributes>
     */
    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $this->normalize($path);
        $url = $this->proxyUrl.'?'.http_build_query([
            'action' => 'list',
            'prefix' => $prefix,
        ]);

        $response = $this->client()->post($url);
        if (! $response->successful()) {
            return [];
        }

        $items = $response->json();
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! is_string($item['name'] ?? null)) {
                continue;
            }
            $name = $item['name'];
            $fullPath = $prefix !== '' ? $prefix.'/'.$name : $name;
            $meta = is_array($item['metadata'] ?? null) ? $item['metadata'] : [];
            $size = isset($meta['size']) && is_numeric($meta['size']) ? (int) $meta['size'] : null;
            $mime = isset($meta['mimetype']) && is_string($meta['mimetype']) ? $meta['mimetype'] : null;
            $updatedAt = isset($item['updated_at']) && is_string($item['updated_at'])
                ? (strtotime($item['updated_at']) ?: null)
                : null;

            $result[] = new FileAttributes(
                path: $fullPath,
                fileSize: $size,
                visibility: Visibility::PUBLIC,
                lastModified: $updatedAt,
                mimeType: $mime,
            );
        }

        return $result;
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (\Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $url = $this->proxyUrl.'?'.http_build_query([
            'action' => 'copy',
            'from' => $this->normalize($source),
            'to' => $this->normalize($destination),
        ]);

        $response = $this->client()->post($url);
        if (! $response->successful()) {
            throw UnableToCopyFile::fromLocationTo($source, $destination);
        }
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders([
            'X-Storage-Token' => $this->token,
        ])->timeout($this->timeoutSeconds);
    }

    /**
     * @return array<string, string>
     */
    private function headHeaders(string $path): array
    {
        $response = $this->client()->head($this->proxyUrl, [
            'path' => $this->normalize($path),
        ]);

        if (! $response->successful()) {
            throw UnableToRetrieveMetadata::create($path, 'metadata', 'HTTP '.$response->status());
        }

        $out = [];
        foreach ($response->headers() as $key => $values) {
            if (is_array($values) && isset($values[0]) && is_string($values[0])) {
                $out[strtolower($key)] = $values[0];
            }
        }

        return $out;
    }

    private function detectMime(string $contents, Config $config): string
    {
        $configured = $config->get('mimetype');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($contents);

        return is_string($detected) && $detected !== '' ? $detected : 'application/octet-stream';
    }

    private function normalize(string $path): string
    {
        return trim($path, '/');
    }
}
