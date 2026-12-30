<?php

namespace Tests\Feature\Proofrun;

use App\Enums\AiProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_renders(): void
    {
        config(['inertia.ssr.enabled' => false]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('canLogin', true)
                ->where('canRegister', true));
    }

    public function test_the_landing_page_lists_every_ai_provider(): void
    {
        preg_match_all("/id: '([^']+)'/", file_get_contents(resource_path('js/landing/providers.ts')), $matches);

        $this->assertSame(array_column(AiProvider::cases(), 'value'), $matches[1]);
    }
}
