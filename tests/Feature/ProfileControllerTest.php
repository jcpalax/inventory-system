<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_displays_authenticated_users_username(): void
    {
        $user = User::factory()->create(['username' => 'inventoryuser']);

        $response = $this->actingAs($user)->get(route('profile'));

        $response->assertOk();
        $response->assertSeeText('@inventoryuser');
    }
}
