<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CrmContact;
use App\Models\CrmContactMessage;
use App\Models\MarketingList;
use App\Models\MarketingListUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WpExternalFormsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        config(['mail.default' => 'array', 'wp_forms.error_notify_email' => 'admin@example.test']);
        $this->owner = User::factory()->create();
        foreach ([1, 2] as $id) {
            Company::factory()->create([
                'id' => $id, 'status' => 1,
                'created_by' => $this->owner->id, 'updated_by' => $this->owner->id,
            ]);
        }
    }

    private function makeList(int $company, string $slug): MarketingList
    {
        return MarketingList::factory()->create([
            'company_id' => $company, 'owner_id' => $this->owner->id,
            'created_by' => $this->owner->id, 'updated_by' => $this->owner->id,
            'slug' => $slug, 'status' => 1, 'members_count' => 0,
        ]);
    }

    public static function newsletters(): array
    {
        return [
            ['newsletter-es', 'contactos-newsletter', 'Formulario newsletter es'],
            ['newsletter-en', 'contactos-newsletter', 'Formulario newsletter en'],
            ['newsletter-form', 'newsletter-envio', 'Formulario newsletterForm es'],
        ];
    }

    public function test_contact_routes_preserve_language_and_ignore_company_and_privilege_fields(): void
    {
        foreach (['es', 'en'] as $lang) {
            $this->post("/api/wp/contact-$lang", [
                'name' => 'Ana', 'surname' => 'Prueba', 'email' => 'ana@example.test',
                'subject' => 'Consulta', 'message' => 'Información', 'company_id' => 2, 'isAdmin' => true, 'status' => 1,
            ])->assertOk()->assertExactJson(['success' => true]);
            $this->assertDatabaseHas('crm_contact_messages', [
                'origin' => "Formulario contacto $lang", 'title' => 'Consulta', 'message' => 'Información',
            ]);
        }
        $user = User::where('email', 'ana@example.test')->sole();
        $this->assertFalse((bool) $user->isAdmin);
        $this->assertEquals(0, $user->status);
        $contact = CrmContact::sole();
        $this->assertEquals(1, $contact->company_id);
        $this->assertSame('otrc', $contact->contact_type);
        $this->assertNotNull($contact->acceptance);
        $this->assertDatabaseCount('crm_contact_messages', 2);
        $this->assertDatabaseCount('marketing_list_users', 0);
    }

    public function test_validation_rejects_bad_email_before_any_write_or_notification(): void
    {
        foreach (['contact-es', 'contact-en', 'newsletter-es', 'newsletter-en', 'newsletter-form'] as $path) {
            $this->postJson("/api/wp/$path", [])->assertStatus(400)->assertJsonPath('error', 'Missing email');
            $this->postJson("/api/wp/$path", ['email' => 'invalid'])->assertStatus(400)->assertJsonPath('error', 'Invalid email format');
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('crm_contacts', 0);
        $this->assertDatabaseCount('crm_contact_messages', 0);
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }

    #[DataProvider('newsletters')]
    public function test_resubmission_uses_one_local_link_and_keeps_each_message(string $path, string $slug, string $origin): void
    {
        $other = $this->makeList(2, $slug);
        $list = $this->makeList(1, $slug);
        $user = User::factory()->create(['name' => 'Original', 'accept_emails' => false]);
        $foreign = CrmContact::create(['user_id' => $user->id, 'company_id' => 2, 'contact_type' => 'otrc', 'status' => 1]);
        foreach (['Uno', 'Dos'] as $product) {
            $this->postJson("/api/wp/$path", [
                'email' => $user->email, 'name' => 'Cambio', 'product' => $product,
                'service' => 'Diseño', 'company_id' => 2, 'marketing_list_id' => $other->id,
            ])->assertOk()->assertExactJson(['success' => true]);
        }
        $this->assertSame('Original', $user->refresh()->name);
        $this->assertFalse((bool) $user->accept_emails);
        $this->assertSame('otrc', $foreign->refresh()->contact_type);
        $contact = CrmContact::where('company_id', 1)->sole();
        $this->assertEquals($user->id, $contact->user_id);
        $this->assertSame('newl', $contact->contact_type);
        $this->assertDatabaseCount('crm_contact_messages', 2);
        $messages = CrmContactMessage::where('crm_contact_id', $contact->id)->orderBy('id')->get();
        $this->assertSame([$origin, $origin], $messages->pluck('origin')->all());
        foreach (['Uno', 'Dos'] as $i => $product) {
            if ($path === 'newsletter-form') {
                $this->assertSame(['producto' => $product, 'servicio' => 'Diseño'], json_decode($messages[$i]->message, true));
            } else {
                $this->assertSame("Producto: $product - Servicio: Diseño", $messages[$i]->message);
            }
        }
        $this->assertDatabaseCount('marketing_list_users', 1);
        $this->assertDatabaseHas('marketing_list_users', ['marketing_list_id' => $list->id, 'user_id' => $user->id]);
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    #[DataProvider('newsletters')]
    public function test_missing_local_list_is_not_an_error(string $path, string $slug, string $origin): void
    {
        $this->makeList(2, $slug);
        $this->postJson("/api/wp/$path", ['email' => 'example@example.test'])->assertOk();
        $this->assertDatabaseHas('crm_contact_messages', ['origin' => $origin]);
        $this->assertDatabaseCount('marketing_list_users', 0);
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }

    public function test_new_fields_take_precedence_and_existing_contact_is_preserved(): void
    {
        $user = User::factory()->create();
        $contact = CrmContact::create(['user_id' => $user->id, 'company_id' => 1, 'contact_type' => 'otrc', 'status' => 1]);
        $this->postJson('/api/wp/newsletter-form', [
            'field_email' => $user->email, 'email' => 'invalid', 'field_producto' => 'Lana', 'product' => 'Otro',
            'field_servicio' => 'Diseño', 'lang' => 'en',
        ])->assertOk();
        $this->assertSame('otrc', $contact->refresh()->contact_type);
        $message = CrmContactMessage::sole();
        $this->assertEquals($contact->id, $message->crm_contact_id);
        $this->assertSame('Formulario newsletterForm en', $message->origin);
        $this->assertSame('Lana', json_decode($message->message, true)['producto']);
    }

    public function test_felipao_keeps_anonymous_signup_and_existing_email_behaviour(): void
    {
        foreach (['visitor@example.test', 'invalid', 'visitor@example.test'] as $email) {
            $this->postJson('/api/wp/felipao', ['email' => $email, 'company_id' => 2])->assertOk();
        }
        $this->assertDatabaseHas('users', ['email' => 'invalid', 'name' => 'Anónimo', 'status' => 0]);
        $this->assertSame(2, CrmContact::where('company_id', 1)->where('contact_type', 'otrc')->count());
        $this->assertDatabaseCount('crm_contact_messages', 0);
    }

    public function test_late_list_failure_rolls_back_and_notifies_without_disclosing_form_data(): void
    {
        $this->makeList(1, 'newsletter-envio');
        Log::spy();
        MarketingListUser::creating(static function () {
            throw new \RuntimeException('private@example.test');
        });
        $this->postJson('/api/wp/newsletter-form', ['field_email' => 'private@example.test'])
            ->assertStatus(500)->assertExactJson(['success' => false, 'error' => 'An error occurred']);
        $this->assertDatabaseMissing('users', ['email' => 'private@example.test']);
        $this->assertDatabaseCount('crm_contacts', 0);
        $this->assertDatabaseCount('crm_contact_messages', 0);
        $this->assertDatabaseCount('marketing_list_users', 0);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('admin@example.test', $email->getTo()[0]->getAddress());
        $this->assertStringNotContainsString('private@example.test', $email->getTextBody());
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message, $context) =>
            !str_contains(json_encode([$message, $context]), 'private@example.test'));
    }

    public function test_legacy_forms_roll_back_when_contact_creation_fails(): void
    {
        CrmContact::creating(static function () {
            throw new \RuntimeException('synthetic');
        });
        foreach (['contact-es', 'newsletter-en', 'felipao'] as $path) {
            $this->postJson("/api/wp/$path", ['email' => "$path@example.test"])->assertStatus(500);
            $this->assertDatabaseMissing('users', ['email' => "$path@example.test"]);
        }
    }

    public function test_an_existing_inactive_membership_is_not_reactivated(): void
    {
        foreach (['newsletter-es' => 'contactos-newsletter', 'newsletter-form' => 'newsletter-envio'] as $path => $slug) {
            $list = $this->makeList(1, $slug);
            $link = MarketingListUser::create([
                'marketing_list_id' => $list->id, 'user_id' => $this->owner->id, 'status' => 0,
            ]);
            $this->postJson("/api/wp/$path", ['email' => $this->owner->email])->assertOk();
            $this->assertFalse($link->refresh()->status);
        }
        $this->assertDatabaseCount('marketing_list_users', 2);
        $this->assertDatabaseCount('crm_contact_messages', 2);
    }

    public function test_retry_after_a_failed_subscription_keeps_prior_records(): void
    {
        config(['wp_forms.error_notify_email' => null]);
        $this->makeList(1, 'newsletter-envio');
        $payload = ['email' => $this->owner->email];
        $this->postJson('/api/wp/contact-es', $payload + ['subject' => 'Anterior'])->assertOk();
        $contact = CrmContact::sole();
        $fail = true;
        MarketingListUser::creating(static function () use (&$fail) {
            if ($fail) {
                $fail = false;
                throw new \RuntimeException('synthetic');
            }
        });
        $this->postJson('/api/wp/newsletter-form', $payload)->assertStatus(500);
        $this->assertSame('Anterior', CrmContactMessage::sole()->title);
        $this->assertDatabaseCount('marketing_list_users', 0);
        $this->postJson('/api/wp/newsletter-form', $payload)->assertOk();
        $this->assertTrue(CrmContact::sole()->is($contact));
        $this->assertDatabaseCount('crm_contact_messages', 2);
        $this->assertDatabaseCount('marketing_list_users', 1);
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
    }
}
