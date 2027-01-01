<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyEmail;
use App\Models\CrmContact;
use App\Models\Phone;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\UserEmail;
use App\Models\UserNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactDataTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;
    private User $contact;
    private Company $active;
    private Company $other;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        Queue::fake();
        Role::findOrCreate('Super Admin', 'web');
        [$this->actor, $this->contact] = User::factory()->count(2)->create(['isAdmin' => true]);
        [$this->active, $this->other] = Company::factory()->count(2)->create([
            'created_by' => $this->actor->id, 'status' => 1,
        ]);
        foreach ([$this->actor, $this->contact] as $user) {
            $user->companies()->attach([$this->active->id, $this->other->id], ['position' => 'test']);
        }
        $this->actingAs($this->actor)->withSession([
            'currentCompany' => $this->active->id, 'companyModules' => ['companies', 'crm'], 'locale' => 'en',
        ]);
    }

    public function test_user_emails_follow_the_shared_user_and_cannot_be_reassigned(): void
    {
        $owner = ['user_id' => $this->contact->id];
        $this->postJson(route('user-emails.store'), $owner + ['email' => 'incorrecto'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson(route('user-emails.store'), $owner + ['email' => 'Uno@Example.test'])
            ->assertCreated()->assertJsonPath('email', 'uno@example.test');
        $email = UserEmail::where($owner)->sole();
        $url = route('user-emails.update', $email);
        $this->putJson($url, ['user_id' => $this->actor->id, 'email' => 'otro@example.test'])
            ->assertUnprocessable();
        $this->assertSame('uno@example.test', $email->refresh()->email);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->getJson(route('user-emails.get', $this->contact))->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.id', $email->id);
        $this->getJson(route('user-emails.get', $this->actor))->assertExactJson([]);
        $this->putJson($url, $owner + ['email' => 'Dos@Example.test'])->assertOk();
        $this->assertSame('dos@example.test', $email->refresh()->email);
        $this->deleteJson(route('user-emails.destroy', $email))->assertOk()->assertJsonPath('ok', true);
        $this->assertModelMissing($email);
    }

    public function test_addresses_require_location_and_keep_one_main_address_per_user(): void
    {
        $owner = ['user_id' => $this->contact->id];
        $store = route('user-addresses.store');
        $this->postJson($store, $owner)->assertUnprocessable()->assertJsonValidationErrors('address');
        $this->post($store, $owner + ['address' => 'Primera', 'is_main' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
        $first = UserAddress::where($owner)->sole();
        $this->post($store, $owner + ['address' => 'Segunda'])->assertRedirect()->assertSessionHasNoErrors();
        $second = UserAddress::where('address', 'Segunda')->sole();
        $this->assertTrue((bool) $first->refresh()->is_main);
        $edit = route('user-addresses.update', $second);
        $this->putJson($edit, ['user_id' => $this->actor->id, 'address' => 'Ajena'])->assertForbidden();
        $this->assertSame('Segunda', $second->refresh()->address);
        $this->withSession(['currentCompany' => $this->other->id]);
        $this->put($edit, $owner + ['address' => 'Cambio'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Cambio', $second->refresh()->address);
        $primary = route('user-addresses.primary');
        $this->postJson($primary, ['user_id' => $this->actor->id, 'address_id' => $second->id])->assertNotFound();
        $this->postJson($primary, $owner + ['address_id' => $second->id])->assertOk();
        $this->assertFalse((bool) $first->refresh()->is_main);
        $this->assertTrue((bool) $second->refresh()->is_main);
        $this->delete(route('user-addresses.destroy', $first))->assertRedirect();
        $this->assertSoftDeleted($first);
        $this->assertNotSoftDeleted($second);
    }

    public function test_company_email_selection_is_scoped_to_its_owner(): void
    {
        $owner = ['company_id' => $this->active->id];
        $other = CompanyEmail::create(['company_id' => $this->other->id,
            'email' => 'otra@example.test', 'featured' => true]);
        $store = route('company-emails.store');
        $this->post($store, $owner + ['email' => 'uno@example.test', 'featured' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
        $first = CompanyEmail::where($owner)->sole();
        $this->post($store, $owner + ['email' => 'dos@example.test'])->assertRedirect()->assertSessionHasNoErrors();
        $second = CompanyEmail::where('email', 'dos@example.test')->sole();
        $this->put(route('company-emails.update', $second), $owner + ['email' => 'tres@example.test'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('tres@example.test', $second->refresh()->email);
        $this->post(route('company-emails.featured'), $owner + ['email_id' => $second->id])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($first->refresh()->featured);
        $this->assertTrue($second->refresh()->featured);
        $this->assertTrue($other->refresh()->featured);
        $this->getJson(route('company-emails.get', $this->active))->assertOk()
            ->assertJsonCount(2)->assertJsonMissing(['email' => $other->email]);
        $this->delete(route('company-emails.destroy', $first))->assertRedirect();
        $this->assertModelMissing($first);
        $this->assertModelExists($other);
    }

    public static function owners(): array
    {
        return [['User'], ['Company']];
    }

    #[DataProvider('owners')]
    public function test_phone_lifecycle_and_idempotent_verification(string $type): void
    {
        $owner = $type === 'User' ? $this->contact : $this->active;
        $data = ['phoneable_type' => $type, 'phoneable_id' => $owner->id];
        $store = route('phones.store');
        $this->post($store, $data + ['number' => '123'])->assertSessionHasErrors('number');
        $this->post($store, $data + ['number' => '600 000 001', 'is_primary' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
        $first = Phone::where('e164', '+34600000001')->sole();
        $this->assertTrue((bool) $first->is_primary);
        $this->post($store, $data + ['number' => '600000002'])->assertSessionHasNoErrors()->assertRedirect();
        $second = Phone::where('e164', '+34600000002')->sole();
        if ($type === 'User') {
            $this->withSession(['currentCompany' => $this->other->id]);
        }
        $this->getJson(route('phones.get', [$owner->id, $type]))->assertOk()
            ->assertJsonCount(2)->assertJsonFragment(['e164' => $first->e164]);
        $this->put(route('phones.update', $second), ['number' => '600000003', 'label' => 'Oficina'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('+34600000003', $second->refresh()->e164);
        $this->assertSame('Oficina', $second->label);
        $target = ['phone_id' => $second->id];
        $this->postJson(route('phones.primary'), $target + ['phoneable_type' => $type,
            'phoneable_id' => $type === 'User' ? $this->actor->id : $this->other->id])->assertNotFound();
        $this->postJson(route('phones.primary'), $data + $target)->assertOk();
        $this->assertFalse((bool) $first->refresh()->is_primary);
        $this->assertTrue((bool) $second->refresh()->is_primary);
        $this->postJson(route('phones.verify'), $target)->assertOk();
        $this->assertTrue((bool) $second->refresh()->is_verified);
        $verified = $second->getRawOriginal('verified_at');
        $this->assertNotNull($verified);
        $this->travel(5)->minutes();
        $this->postJson(route('phones.verify'), $target)->assertOk();
        $this->assertSame($verified, $second->refresh()->getRawOriginal('verified_at'));
        $this->delete(route('phones.destroy', $first))->assertRedirect();
        $this->assertSoftDeleted($first);
        $this->assertNotSoftDeleted($second);
        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_crm_contact_phone_with_explicit_return_route(): void
    {
        $crm = CrmContact::create(['company_id' => $this->active->id, 'user_id' => $this->contact->id,
            'contact_type' => 'cli', 'status' => 1]);
        $return = ['redirect_to' => 'crm-contacts.index'];
        $this->post(route('phones.store'), $return + ['phoneable_type' => 'CrmContact',
            'phoneable_id' => $crm->id, 'number' => '600000004'])
            ->assertSessionHasNoErrors()->assertRedirect(route('crm-contacts.index'));
        $phone = Phone::where('e164', '+34600000004')->sole();
        $this->getJson(route('phones.get', [$crm->id, 'CrmContact']))->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.id', $phone->id);
        $this->getJson(route('phones.get', [$this->contact->id, 'User']))->assertExactJson([]);
        $this->delete(route('phones.destroy', $phone), $return)->assertRedirect(route('crm-contacts.index'));
        $this->assertSoftDeleted($phone);
    }

    private function noteData(): array
    {
        return ['contact_id' => $this->contact->id, 'title' => 'Pendiente', 'body' => 'Seguimiento',
            'relevance' => 2, 'remind_at' => now()->addDays(2)->toDateString()];
    }

    public function test_user_note_lifecycle_and_owner_reminders(): void
    {
        $this->post(route('user-notes.store'), $this->noteData() + ['company_id' => $this->other->id])
            ->assertSessionHasNoErrors()->assertRedirect(route('users.edit', [$this->contact->id, $this->active->id]));
        $note = UserNote::where('company_id', $this->active->id)->sole();
        $this->assertEquals($this->actor->id, $note->owner_id);
        $this->assertEquals($this->contact->id, $note->contact_id);
        $this->putJson(route('user-notes.update', $note), ['title' => 'Cambio', 'body' => 'Revisado'])
            ->assertOk();
        $this->assertSame('Cambio', $note->refresh()->title);
        $this->assertSame('Revisado', $note->body);
        $this->putJson(route('user-notes.update-relevance', $note), ['relevance' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('relevance');
        $this->assertSame(2, $note->refresh()->relevance);
        $this->putJson(route('user-notes.update-relevance', $note), ['relevance' => 5])->assertOk();
        $this->assertSame(5, $note->refresh()->relevance);
        $date = now()->addDays(6)->toDateString();
        $this->putJson(route('user-notes.update-reminder', $note), ['remind_at' => $date])->assertOk();
        $this->assertSame($date, $note->refresh()->remind_at->toDateString());
        $list = route('user-notes.show', $this->contact);
        $reminders = route('user-notes.owner-reminders');
        $this->getJson($reminders)->assertOk()->assertJsonPath('data.0.id', $note->id);
        $pin = route('user-notes.toggle-pin', $note);
        $archive = route('user-notes.toggle-archive', $note);
        $this->putJson($pin)->assertOk();
        $this->assertTrue($note->refresh()->is_pinned);
        $this->putJson($archive, ['archive' => true])->assertOk();
        $this->assertTrue($note->refresh()->is_archived);
        $this->assertFalse($note->is_pinned);
        $this->putJson($pin)->assertUnprocessable();
        $this->assertFalse($note->refresh()->is_pinned);
        foreach ([$list, $reminders] as $url) {
            $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
        }
        $this->putJson($archive, ['archive' => false])->assertOk();
        $this->assertFalse($note->refresh()->is_archived);
        $this->deleteJson(route('user-notes.destroy', $note))->assertOk()->assertJsonPath('success', true);
        $this->assertSoftDeleted($note);
    }

    private function assertReadOnly(UserNote $note): void
    {
        $original = $note->refresh()->getAttributes();
        foreach ([
            'update' => ['title' => 'Cambio', 'body' => 'Texto'],
            'update-reminder' => ['remind_at' => null],
            'update-relevance' => ['relevance' => 4],
            'toggle-pin' => [],
            'toggle-archive' => ['archive' => true],
        ] as $action => $data) {
            $this->putJson(route('user-notes.'.$action, $note), $data)->assertForbidden();
        }
        $this->deleteJson(route('user-notes.destroy', $note))->assertForbidden();
        $this->assertSame($original, $note->refresh()->getAttributes());
    }

    public function test_shared_user_notes_and_reminders_follow_the_active_company(): void
    {
        $local = UserNote::create($this->noteData() + ['company_id' => $this->active->id, 'owner_id' => $this->actor->id]);
        $foreign = UserNote::create($this->noteData() + ['company_id' => $this->other->id, 'owner_id' => $this->actor->id]);
        $this->assertReadOnly($foreign);
        $this->actor->assignRole('Super Admin');
        $this->assertReadOnly($foreign);
        foreach ([[$this->active, $local], [$this->other, $foreign]] as [$company, $visible]) {
            $this->withSession(['currentCompany' => $company->id]);
            foreach ([route('user-notes.show', $this->contact), route('user-notes.owner-reminders')] as $url) {
                $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id);
            }
        }
        $this->assertReadOnly($local);
    }

    public function test_user_notes_filter_and_paginate_only_visible_rows_of_the_selected_subject(): void
    {
        $url = route('user-notes.show', $this->contact);

        $create = function (int $day, array $fields = []): UserNote {
            return UserNote::forceCreate($fields + [
                'company_id' => $this->active->id,
                'owner_id' => $this->actor->id,
                'created_at' => sprintf('2026-03-%02d 10:00:00', $day),
            ] + $this->noteData());
        };
        $pinned = $create(1, ['is_pinned' => true, 'title' => 'Clave inicial']);
        $older = $create(2, ['body' => 'Detalle clave']);
        $newer = $create(3, ['tags' => ['clave']]);
        $create(4, ['is_archived' => true]);
        $create(5, ['contact_id' => $this->actor->id]);
        $create(6, ['company_id' => $this->other->id]);
        $create(7)->delete();
        $other = $create(8);

        $this->getJson($url)->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.id', $pinned->id)->assertJsonPath('data.1.id', $other->id);
        $query = $url.'?per_page=2&q=%20clave%20';
        $this->getJson($query)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.last_page', 2)->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $pinned->id)->assertJsonPath('data.1.id', $newer->id);
        $this->getJson($query.'&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)->assertJsonPath('data.0.id', $older->id);
        $this->getJson($url.'?q=ausente')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_historical_notes_without_company_are_visible_but_read_only(): void
    {
        if ((new UserNote())->getConnection()->getDriverName() === 'sqlite') {
            $this->markTestSkipped('La migración de 2026-02-27 permite company_id nulo solo en MySQL.');
        }
        $note = UserNote::create($this->noteData() + ['company_id' => null, 'owner_id' => $this->actor->id]);
        foreach ([$this->active, $this->other] as $company) {
            if ($company->is($this->other)) {
                $this->actor->assignRole('Super Admin');
            }
            $this->withSession(['currentCompany' => $company->id]);
            $this->getJson(route('user-notes.show', $this->contact))->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $note->id);
            $this->assertReadOnly($note);
        }

        $local = UserNote::create($this->noteData() + [
            'company_id' => $this->other->id, 'owner_id' => $this->actor->id, 'is_pinned' => true,
        ]);
        $query = route('user-notes.show', $this->contact).'?q=Pendiente&per_page=1';
        $this->getJson($query)->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $local->id);
        $this->getJson($query.'&page=2')->assertOk()->assertJsonPath('data.0.id', $note->id);
    }
}
