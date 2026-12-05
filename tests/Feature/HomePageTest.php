<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_presence_homepage_with_login_and_registration_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Présence')
            ->assertSee('Organisez vos événements')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee('Laravel');
    }

    public function test_authenticated_user_sees_dashboard_link_instead_of_registration_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee(route('dashboard'), false)
            ->assertDontSee(route('register'), false);
    }
}
