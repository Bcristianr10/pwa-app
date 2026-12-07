<?php

namespace Tests\Feature;

use App\Models\Name;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NameTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_list_or_add_names(): void
    {
        $this->getJson('/names')->assertUnauthorized();
        $this->postJson('/names', [])->assertUnauthorized();
    }

    public function test_users_see_names_added_by_anyone(): void
    {
        $name = Name::factory()->create();

        $this->actingAs(User::factory()->create())
            ->getJson('/names')
            ->assertOk()
            ->assertJsonFragment(['name' => $name->name]);
    }

    public function test_resending_the_same_queued_name_does_not_duplicate_it(): void
    {
        $user = User::factory()->create();
        $payload = ['uuid' => (string) Str::uuid(), 'user_id' => $user->id, 'name' => 'Ana'];

        $this->actingAs($user)->postJson('/names', $payload)->assertCreated();
        $this->actingAs($user)->postJson('/names', $payload)->assertOk();

        $this->assertDatabaseCount('names', 1);
    }

    public function test_a_name_queued_by_another_account_is_rejected(): void
    {
        $payload = ['uuid' => (string) Str::uuid(), 'user_id' => User::factory()->create()->id, 'name' => 'Ana'];

        $this->actingAs(User::factory()->create())->postJson('/names', $payload)->assertConflict();

        $this->assertDatabaseCount('names', 0);
    }

    public function test_users_can_edit_and_delete_any_name(): void
    {
        $name = Name::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->putJson("/names/{$name->id}", ['name' => 'Luis'])->assertOk();
        $this->assertDatabaseHas('names', ['id' => $name->id, 'name' => 'Luis']);

        $this->deleteJson("/names/{$name->id}")->assertNoContent();
        $this->assertModelMissing($name);
    }
}
