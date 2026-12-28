<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Storage\SupabaseStorageAdapter;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use Tests\TestCase;

class SupabaseStorageAdapterTest extends TestCase
{
    public function test_builds_public_cdn_url(): void
    {
        $adapter = new SupabaseStorageAdapter(
            proxyUrl: 'https://demo.supabase.co/functions/v1/storage-proxy',
            token: 'secret-token',
            publicBaseUrl: 'https://demo.supabase.co/storage/v1/object/public/vehicules',
        );

        $this->assertSame(
            'https://demo.supabase.co/storage/v1/object/public/vehicules/vehicles/42/photo.jpg',
            $adapter->getUrl('/vehicles/42/photo.jpg'),
        );
    }

    public function test_write_read_exists_copy_and_delete_via_proxy(): void
    {
        Http::fake([
            'https://demo.supabase.co/functions/v1/storage-proxy*' => Http::sequence()
                ->push(['Key' => 'vehicules/vehicles/1/a.txt'], 200)
                ->push('', 200, ['Content-Length' => '5', 'Content-Type' => 'text/plain'])
                ->push('hello', 200)
                ->push(['Key' => 'vehicules/vehicles/1/b.txt'], 200)
                ->push(['deleted' => true], 200),
        ]);

        $adapter = new SupabaseStorageAdapter(
            proxyUrl: 'https://demo.supabase.co/functions/v1/storage-proxy',
            token: 'secret-token',
            publicBaseUrl: 'https://demo.supabase.co/storage/v1/object/public/vehicules',
        );

        $adapter->write('vehicles/1/a.txt', 'hello', new Config);
        $this->assertTrue($adapter->fileExists('vehicles/1/a.txt'));
        $this->assertSame('hello', $adapter->read('vehicles/1/a.txt'));
        $adapter->copy('vehicles/1/a.txt', 'vehicles/1/b.txt', new Config);
        $adapter->delete('vehicles/1/a.txt');

        Http::assertSentCount(5);
    }
}
