<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Province;
use App\Models\Town;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuxiliaryRouteCoverageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Notification::fake();
    }

    public function test_location_selects_filter_by_parent_and_sort_by_name(): void
    {
        $country = Country::factory()->create();
        $other = Country::factory()->create();
        $province = Province::factory()->create(['name' => 'Zeta', 'country_id' => $country->id]);
        $first = Province::factory()->create(['name' => 'Alfa', 'country_id' => $country->id]);
        Province::factory()->create(['country_id' => $other->id]);
        $town = Town::factory()->create(['name' => 'Zeta', 'province_id' => $province->id]);
        $start = Town::factory()->create(['name' => 'Alfa', 'province_id' => $province->id]);
        Town::factory()->create(['province_id' => $first->id]);

        $this->getJson('/api/provinces')->assertOk()->assertExactJson([]);
        $this->getJson('/api/towns')->assertOk()->assertExactJson([]);
        $this->getJson('/api/provinces?country_id='.$country->id)->assertOk()
            ->assertExactJson([$first->only('id', 'name'), $province->only('id', 'name')]);
        $this->getJson('/api/towns?province_id='.$province->id)->assertOk()
            ->assertExactJson([$start->only('id', 'name'), $town->only('id', 'name')]);
    }

    public function test_health_language_and_cookie_endpoints(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
        $this->from('/login')->get(route('language', 'en'))
            ->assertRedirect('/login')->assertSessionHas('locale', 'en');
    }

    public function test_pending_verification_screen_does_not_log_the_user_in(): void
    {
        $user = User::factory()->create();
        $this->withSession(['pending_login' => ['user_id' => $user->id, 'email' => $user->email]])
            ->get(route('login.verify.show'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/LoginVerify')->where('email', $user->email));
        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_guest_cannot_access_internal_services_or_send_verification(): void
    {
        $this->getJson('/api/admin/content/demo')->assertUnauthorized();
        $this->getJson('/secondary-menu')->assertUnauthorized();
        $this->postJson(route('verification.send'))->assertUnauthorized();
        Notification::assertNothingSent();
    }
}
