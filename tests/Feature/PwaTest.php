<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaTest extends TestCase
{
    public function test_the_login_page_links_the_manifest_and_registers_the_service_worker(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('manifest.json')
            ->assertSee('serviceWorker.register', false);
    }
}
