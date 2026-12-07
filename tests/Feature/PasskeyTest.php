<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_request_passkey_login_options(): void
    {
        $this->getJson('/passkeys/login/options')
            ->assertOk()
            ->assertJsonStructure(['options' => ['challenge']]);
    }

    public function test_registering_a_device_requires_confirming_the_password(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson('/user/passkeys/options')->assertStatus(423);

        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertCreated();
        $this->getJson('/user/passkeys/options')->assertOk();
    }
}
