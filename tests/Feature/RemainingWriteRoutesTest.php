<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\MarketingList;
use App\Models\MarketingListUser;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RemainingWriteRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        Queue::fake();
    }

    private function assertNoDelivery(): void
    {
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    private function panel(): array
    {
        $actor = User::factory()->create(['isAdmin' => true]);
        $audit = ['created_by' => $actor->id, 'updated_by' => $actor->id];
        [$active, $other] = Company::factory()->count(2)->create(['status' => 1] + $audit);
        $actor->companies()->attach([$active->id, $other->id], ['position' => 'test']);
        $this->actingAs($actor)->withSession(['currentCompany' => $active->id, 'locale' => 'es']);
        $list = MarketingList::factory()->create($audit + [
            'company_id' => $active->id, 'owner_id' => $actor->id, 'status' => 1, 'members_count' => 0,
        ]);

        return [$list, $actor, $other];
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['status' => 1, 'accept_emails' => true]);
    }

    public function test_mixed_selection_adds_only_new_eligible_global_users_without_sending(): void
    {
        [$list, $actor] = $this->panel();
        $url = route('marketing-list-users.store-from-contacts', $list);
        $first = $this->member();
        $second = $this->member();
        $blocked = $this->member(['accept_emails' => false]);
        $inactive = $this->member(['status' => 0]);
        $missing = $this->member(['email' => '']);
        $deleted = $this->member();
        $deleted->delete();
        $excluded = [$blocked->id, $inactive->id, $missing->id, $deleted->id];
        $this->post($url, ['user_ids' => $excluded])->assertSessionHas('alert', __('ningun_usuario_puede_recibir_emails'));
        $this->assertSame(0, MarketingListUser::countForList($list->id));
        $this->post($url, ['user_ids' => [$first->id]])->assertRedirect(route('marketing-lists.edit', [$list->id, 'members']));
        $payload = ['user_ids' => [$first->id, (string) $second->id, ...$excluded]];
        $this->post($url, $payload)->assertRedirect(route('marketing-lists.edit', [$list->id, 'members']))
            ->assertSessionHas('msg', __('miembros_agregados'));
        $this->post($url, $payload)->assertSessionHas('msg', __('usuarios_ya_presentes_en_lista'));
        $this->assertEquals(2, $list->refresh()->members_count);
        $this->assertSame(2, MarketingListUser::countForList($list->id));
        foreach ([$first, $second] as $user) {
            $this->assertDatabaseHas('marketing_list_users', [
                'marketing_list_id' => $list->id, 'user_id' => $user->id, 'status' => 1,
                'created_by' => $actor->id, 'updated_by' => $actor->id,
            ]);
        }
        Notification::assertNothingSent();
        $this->assertNoDelivery();
    }

    public function test_super_admin_must_switch_company_before_adding_members(): void
    {
        [$list, $actor, $other] = $this->panel();
        $actor->assignRole(Role::findOrCreate('Super Admin', 'web'));
        $url = route('marketing-list-users.store-from-contacts', $list);
        $payload = ['user_ids' => [$this->member()->id], 'company_id' => $list->company_id];
        $this->withSession(['currentCompany' => $other->id])->postJson($url, $payload)->assertForbidden();
        $this->assertSame(0, MarketingListUser::countForList($list->id));
        $this->assertEquals(0, $list->refresh()->members_count);
        $this->withSession(['currentCompany' => $list->company_id])->post($url, $payload)->assertRedirect();
        $this->assertEquals(1, $list->refresh()->members_count);
        Notification::assertNothingSent();
        $this->assertNoDelivery();
    }

    public function test_invalid_selections_do_not_add_partial_members(): void
    {
        [$list] = $this->panel();
        $url = route('marketing-list-users.store-from-contacts', $list);
        $id = $this->member()->id;
        foreach ([[], [$id, $id], [$id, 'invalid'], [$id, $id + 10000]] as $ids) {
            $this->postJson($url, ['user_ids' => $ids])->assertUnprocessable()
                ->assertJsonValidationErrors($ids ? 'user_ids.1' : 'user_ids');
        }
        $this->assertSame(0, MarketingListUser::countForList($list->id));
        $this->assertEquals(0, $list->refresh()->members_count);
        Notification::assertNothingSent();
        $this->assertNoDelivery();
    }

    public function test_count_failure_rolls_back_inserted_members(): void
    {
        [$list] = $this->panel();
        $payload = ['user_ids' => [$this->member()->id, $this->member()->id]];
        $failed = false;
        DB::listen(function (QueryExecuted $query) use (&$failed) {
            if (!$failed && preg_match('/^update ["\x60]?marketing_lists["\x60]? set .*members_count/i', $query->sql)) {
                $failed = true;
                throw new \RuntimeException('Synthetic counter failure');
            }
        });
        $this->post(route('marketing-list-users.store-from-contacts', $list), $payload)
            ->assertSessionHas('alert', __('error_guardando_miembros'));
        $this->assertTrue($failed);
        $this->assertSame(0, MarketingListUser::countForList($list->id));
        $this->assertEquals(0, $list->refresh()->members_count);
        Notification::assertNothingSent();
        $this->assertNoDelivery();
    }

    public function test_resend_uses_authenticated_account_only(): void
    {
        $actor = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $this->actingAs($actor)->from(route('verification.notice'))->post(route('verification.send'), [
            'id' => $other->id, 'email' => $other->email,
        ])->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($actor, VerifyEmail::class, 1);
        Notification::assertNotSentTo($other, VerifyEmail::class);
        $this->assertFalse($actor->refresh()->hasVerifiedEmail());
        $this->assertNoDelivery();
    }

    public function test_verified_account_returns_to_dashboard_without_notification(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor)->post(route('verification.send'))->assertRedirect(route('dashboard.index'));
        Notification::assertNothingSent();
        $this->assertNoDelivery();
    }

    public function test_resend_limit_is_per_account_and_resets_after_one_minute(): void
    {
        $this->freezeTime();
        $actor = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = route('verification.send');
        $this->actingAs($actor);
        for ($i = 0; $i < 6; $i++) {
            $this->post($url)->assertRedirect()->assertSessionHas('status', 'verification-link-sent');
        }
        $this->postJson($url)->assertTooManyRequests();
        Notification::assertSentToTimes($actor, VerifyEmail::class, 6);
        $this->actingAs($other)->post($url)->assertRedirect();
        Notification::assertSentToTimes($other, VerifyEmail::class, 1);
        $this->travel(59)->seconds();
        $this->actingAs($actor)->postJson($url)->assertTooManyRequests();
        Notification::assertSentToTimes($actor, VerifyEmail::class, 6);
        $this->travel(1)->second();
        $this->post($url)->assertRedirect();
        Notification::assertSentToTimes($actor, VerifyEmail::class, 7);
        $this->assertNoDelivery();
    }
}
