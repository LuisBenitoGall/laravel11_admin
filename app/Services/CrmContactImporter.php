<?php

namespace App\Services;

use App\Concerns\HasContactTypes;
use App\Models\Category;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\Phone;
use App\Models\User;
use App\Support\DataStandards\SlugNormalizer;
use App\Support\ExceptionContext;
use App\Support\ImportContactRowNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use libphonenumber\PhoneNumberUtil;

final class CrmContactImporter
{
    /** @param iterable<int, array> $records Filas originales por número de Excel. */
    public function import(iterable $records, int $currentCompanyId, int $actorId): array
    {
        $totalProcessed = 0;
        $failedRows = [];

        foreach ($records as $excelRowNum => $assoc) {
            $row = ImportContactRowNormalizer::normalizeRow($assoc);
            if (!$this->hasIdentity($row)) {
                $failedRows[] = ['row' => $excelRowNum, 'reason' => __('import_sin_identidad'), 'data' => $assoc];
                continue;
            }

            try {
                DB::transaction(function () use ($row, $currentCompanyId, $actorId) {
                    $user = $this->resolveUser($row);
                    $account = $this->resolveAccount($row, $currentCompanyId, $actorId, $user);
                    $this->saveContact($row, $currentCompanyId, $user, $account);
                });
                $totalProcessed++;
            } catch (\Throwable $e) {
                Log::error('crm-contacts.import.row', ['row' => $excelRowNum] + ExceptionContext::from($e));
                $failedRows[] = ['row' => $excelRowNum, 'reason' => __('import_error_fila'), 'data' => $assoc];
            }
        }

        return [
            'success' => $failedRows === [],
            'total_processed' => $totalProcessed,
            'total_failed' => count($failedRows),
            'failed_rows' => $failedRows,
        ];
    }

    private function hasIdentity(array $row): bool
    {
        return ($row['name'] ?? '') !== ''
            || ($row['user_email'] ?? '') !== ''
            || $this->rowHasAtLeastOneValidPhoneNumber(
                (string) ($row['user_phone1'] ?? ''),
                (string) ($row['user_phone2'] ?? '')
            );
    }

    private function resolveUser(array $row): User
    {
        $name = $row['name'] ?? '';
        $email = $row['user_email'] ?? '';
        $user = null;
        $nif = $row['user_nif'] ?? '';
        if ($email !== '') {
            $user = User::where('email', $email)->first();
        }
        if ($user === null && $nif !== '') {
            $user = User::where('nif', $nif)->first();
        }
        if ($user === null) {
            $user = new User();
            // name de fila vacío → literal Anónimo solo en create; no pisar User existente
            $user->name = $name !== '' ? $name : 'Anónimo';
            $user->surname = $row['surname'] ?? '';
            $user->email = $email ?: null;
            $user->nif = $nif ?: null;
            $user->isAdmin = false;
            $user->status = true;
            $user->save();
        }

        return $user;
    }

    private function resolveAccount(array $row, int $currentCompanyId, int $actorId, User $user): ?CrmAccount
    {
        // La columna account (Q) permanece desactivada.
        $crmAccount = null;
        $companyName = $row['company'] ?? '';
        $taxId = $row['company_nif'] ?? '';
        if ($companyName !== '' || $taxId !== '') {
            // 1) Prioridad NIF (tax_id) dentro de la empresa de sesión
            if ($taxId !== '') {
                $crmAccount = CrmAccount::where('company_id', $currentCompanyId)->where('tax_id', $taxId)->first();
            }
            // 2) Si no hay match por NIF, reutilizar por normalized_name (SlugNormalizer)
            if ($crmAccount === null && $companyName !== '') {
                $normalizedName = SlugNormalizer::normalize($companyName);
                if ($normalizedName !== '') {
                    $crmAccount = CrmAccount::where('company_id', $currentCompanyId)
                        ->where('normalized_name', $normalizedName)
                        ->first();
                }
            }
            // 3) Solo crear si no hubo match por NIF ni por nombre (sin mutar cuentas reutilizadas)
            if ($crmAccount === null && $companyName !== '') {
                $crmAccount = new CrmAccount();
                $crmAccount->company_id = $currentCompanyId;
                $crmAccount->name = $companyName;
                if (($crmAccount->normalized_name ?? '') === '') {
                    $crmAccount->normalized_name = 'cuenta-'.$user->id;
                }
                $crmAccount->tax_id = $taxId ?: null;
                $crmAccount->billing_city = $row['company_city'] ?? null;
                $crmAccount->billing_postal_code = $row['company_postal_code'] ?? null;
                $crmAccount->billing_street = $row['company_street'] ?? null;
                $crmAccount->main_phone = (($row['company_phone'] ?? '') !== '') ? $row['company_phone'] : null;
                $crmAccount->main_email = (($row['company_email'] ?? '') !== '') ? $row['company_email'] : null;
                $crmAccount->owner_id = $actorId;
                $crmAccount->created_by = $actorId;
                $crmAccount->updated_by = $actorId;
                $crmAccount->status = 1;
                $crmAccount->save();
            }
        }

        return $crmAccount;
    }

    private function saveContact(array $row, int $currentCompanyId, User $user, ?CrmAccount $crmAccount): void
    {
        $contact = CrmContact::where('company_id', $currentCompanyId)->where('user_id', $user->id)->first();
        if ($contact === null) {
            $contact = new CrmContact();
            $contact->company_id = $currentCompanyId;
            $contact->user_id = $user->id;
            $contact->crm_account_id = $crmAccount?->id;
        }

        // Siempre actualizar desde la fila importada (incluye reimportaciones)
        $contact->position = (($row['position'] ?? '') !== '') ? $row['position'] : null;
        $contact->department = (($row['department'] ?? '') !== '') ? $row['department'] : null;
        $contact->observations = (($row['observations'] ?? '') !== '') ? $row['observations'] : null;

        // Teléfonos del usuario (polimórfico phones → User)
        $phone1 = (string) ($row['user_phone1'] ?? '');
        $phone2 = (string) ($row['user_phone2'] ?? '');
        $this->syncImportPhonesForUser($user, $phone1, $phone2);
        $this->applyContactType($contact, $row);
        $this->attachSubtype($user, $currentCompanyId, $row);
        $contact->save();
    }

    private function applyContactType(CrmContact $contact, array $row): void
    {
        // contact_type: valor en Excel es la etiqueta (ej. "clientes", "cliente potencial"); cotejar con el valor de typesMap y guardar el índice (slug)
        $contactTypeLabel = trim((string) ($row['contact_type'] ?? ''));
        if ($contactTypeLabel !== '') {
            $typesMap = HasContactTypes::typesMap();
            $labelNormalized = mb_strtolower($contactTypeLabel, 'UTF-8');
            foreach ($typesMap as $slug => $label) {
                if (mb_strtolower(trim((string) $label), 'UTF-8') === $labelNormalized) {
                    $contact->contact_type = $slug;
                    break;
                }
            }
        }
    }

    private function attachSubtype(User $user, int $currentCompanyId, array $row): void
    {
        // contact_subtype: valor en Excel es slug; resolver contra categories (module=users) y asociar al User
        $contactSubtypeSlug = trim((string) ($row['contact_subtype'] ?? ''));
        if ($contactSubtypeSlug !== '') {
            $subtypeCategory = Category::where('company_id', $currentCompanyId)
                ->where('module', 'users')
                ->where('status', 1)
                ->where('depth', '0')
                ->where('slug', $contactSubtypeSlug)
                ->first();
            if ($subtypeCategory !== null) {
                $user->categories()->syncWithoutDetaching([
                    $subtypeCategory->id => ['company_id' => $currentCompanyId],
                ]);
            }
        }
    }

    /**
     * Sincroniza user_phone1 / user_phone2 con phones (morph User). Si ambas columnas
     * vienen vacías no se tocan los teléfonos existentes. Si hay texto pero ningún
     * número es válido para E.164, tampoco se llama a sync (evita borrar todo al fallar el parseo).
     */
    private function syncImportPhonesForUser(User $user, string $p1, string $p2): void
    {
        $p1 = $this->normalizeImportPhoneString($p1);
        $p2 = $this->normalizeImportPhoneString($p2);

        if ($p1 === '' && $p2 === '') {
            return;
        }

        if (! $this->rowHasAtLeastOneValidPhoneNumber($p1, $p2)) {
            return;
        }

        $items = [];
        if ($p1 !== '') {
            $items[] = [
                'number'     => $p1,
                'type'       => 'mobile',
                'is_primary' => true,
            ];
        }
        if ($p2 !== '') {
            $items[] = [
                'number'     => $p2,
                'type'       => 'mobile',
                'is_primary' => $p1 === '',
            ];
        }

        if ($items === []) {
            return;
        }

        Phone::syncFor($user, $items, ['default_region' => 'ES']);
    }

    /** Misma lógica de espacios que Phone::trimAllWhitespace para coherencia con normalizeItems. */
    private function normalizeImportPhoneString(string $raw): string
    {
        $value = preg_replace('/\s+/u', '', $raw);

        return trim($value);
    }

    private function rowHasAtLeastOneValidPhoneNumber(string $p1, string $p2): bool
    {
        $util = PhoneNumberUtil::getInstance();
        $region = 'ES';

        foreach ([$p1, $p2] as $raw) {
            $raw = $this->normalizeImportPhoneString($raw);
            if ($raw === '') {
                continue;
            }
            try {
                $parsed = $util->parse($raw, $region);
                if ($util->isValidNumber($parsed)) {
                    return true;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return false;
    }
}
