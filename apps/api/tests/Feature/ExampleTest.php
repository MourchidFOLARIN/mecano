<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Trouvez votre prochain véhicule en toute confiance', false);
        $response->assertSee('Véhicules contrôlés, prix transparents, contact direct sur WhatsApp.', false);
        $response->assertSee('Aucun véhicule publié', false);
    }
}
