<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CrmContact;
use App\Models\CrmContactMessage;
use App\Models\MarketingList;
use App\Models\MarketingListUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class WpFormController extends Controller
{
    // El destino de estas entradas públicas no depende del remitente ni de la sesión.
    private const COMPANY_ID = 1;

    public function contact(Request $request, string $lang = 'es'): JsonResponse
    {
        $fields = $request->only(['name', 'surname', 'email']);

        return $this->receive($fields, function (CrmContact $contact) use ($request, $lang) {
            $this->saveMessage(
                $contact,
                (string) $request->input('subject'),
                (string) $request->input('message'),
                'Formulario contacto '.$request->input('lang', $lang)
            );
        }, 'otrc');
    }

    public function newsletter(Request $request, string $lang = 'es'): JsonResponse
    {
        $fields = $request->only(['name', 'surname', 'email']);

        return $this->receive($fields, function (CrmContact $contact) use ($request, $lang) {
            $this->saveMessage(
                $contact,
                'Producto + Servicio',
                'Producto: '.$request->input('product').' - Servicio: '.$request->input('service'),
                'Formulario newsletter '.$request->input('lang', $lang)
            );
            $this->subscribe($contact->user_id, 'contactos-newsletter');
        }, 'newl');
    }

    public function felipao(Request $request): JsonResponse
    {
        // Felipao mantiene el alta anónima sin la validación de los demás formularios.
        DB::transaction(function () use ($request) {
            $this->resolveContact($request->input('email'), 'Anónimo', '', 'otrc');
        });

        return response()->json(['success' => true]);
    }

    public function newsletterForm(Request $request, string $lang = 'es'): JsonResponse
    {
        // Los campos field_* prevalecen cuando también llega el formato anterior.
        $fields = $request->only(['name', 'surname', 'email']);
        foreach (['field_nombre' => 'name', 'field_apellidos' => 'surname', 'field_email' => 'email'] as $field => $key) {
            if ($request->has($field)) {
                $fields[$key] = $request->input($field);
            }
        }

        try {
            return $this->receive($fields, function (CrmContact $contact) use ($request, $lang) {
                $this->saveMessage(
                    $contact,
                    'Newsletter form',
                    json_encode([
                        'producto' => (string) $request->input('field_producto', $request->input('product')),
                        'servicio' => (string) $request->input('field_servicio', $request->input('service')),
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'Formulario newsletterForm '.$request->input('lang', $lang)
                );
                $this->subscribe($contact->user_id, 'newsletter-envio');
            }, 'newl');
        } catch (Throwable $e) {
            $this->reportNewsletterFailure($e);

            return response()->json(['success' => false, 'error' => 'An error occurred'], 500);
        }
    }

    private function receive(array $fields, callable $save, string $type): JsonResponse
    {
        $raw = $fields['email'] ?? null;
        $email = is_string($raw) ? trim($raw) : $raw;
        if ($email === null || $email === '') {
            return response()->json(['success' => false, 'error' => 'Missing email'], 400);
        }
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['success' => false, 'error' => 'Invalid email format'], 400);
        }

        DB::transaction(function () use ($email, $fields, $type, $save) {
            $contact = $this->resolveContact(
                $email,
                trim((string) ($fields['name'] ?? '')),
                trim((string) ($fields['surname'] ?? '')),
                $type
            );
            $save($contact);
        });

        return response()->json(['success' => true]);
    }

    private function resolveContact(?string $email, string $name, string $surname, string $type): CrmContact
    {
        $user = User::where('email', trim((string) $email))->first();
        if (!$user) {
            $user = new User();
            $user->name = $name;
            $user->surname = $surname;
            $user->email = $email;
            $user->password = bcrypt(Str::random(8));
            $user->isAdmin = false;
            $user->status = 0;
            $user->save();
        }

        $contact = CrmContact::firstOrNew(['company_id' => self::COMPANY_ID, 'user_id' => $user->id]);
        if (!$contact->exists) {
            $contact->contact_type = $type;
            $contact->status = 1;
            $contact->acceptance = now();
            $contact->save();
        }

        return $contact;
    }

    private function saveMessage(CrmContact $contact, string $title, string $body, string $origin): void
    {
        $message = new CrmContactMessage();
        $message->crm_contact_id = $contact->id;
        $message->title = $title;
        $message->message = $body;
        $message->origin = $origin;
        $message->save();
    }

    private function subscribe(int $userId, string $slug): void
    {
        $list = MarketingList::where('company_id', self::COMPANY_ID)->where('slug', $slug)->first();
        if (!$list) {
            if ($slug === 'newsletter-envio') {
                Log::warning('Marketing list with slug "newsletter-envio" not found');
            }

            return;
        }

        MarketingListUser::firstOrCreate([
            'marketing_list_id' => $list->id,
            'user_id' => $userId,
        ], ['status' => 1]);
    }

    private function reportNewsletterFailure(Throwable $error): void
    {
        // El mensaje de una excepción SQL puede contener los datos del remitente.
        Log::error('WpFormController::newsletterForm failed', [
            'endpoint' => 'wp.newsletter-form',
            'exception' => $error::class,
            'code' => $error->getCode(),
            'source' => basename($error->getFile()).':'.$error->getLine(),
        ]);

        $recipient = config('wp_forms.error_notify_email');
        if (!$recipient) {
            return;
        }

        try {
            Mail::raw(
                "Error en formulario WP newsletter-form.\nFecha: ".now()->toIso8601String()
                    ."\nRevisar el registro de la aplicación para más detalle.",
                fn ($message) => $message->to($recipient)
                    ->subject('['.config('app.name').'] Error en formulario WP newsletter-form')
            );
        } catch (Throwable $mailError) {
            Log::warning('Could not send WP form error notification email', ['exception' => $mailError::class]);
        }
    }
}
