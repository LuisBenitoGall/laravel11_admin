<?php

namespace App\Services;

use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\User;

final class UserEditAccount
{
    /** Devuelve el contacto para la vista y la cuenta de retorno sin alterar los vínculos guardados. */
    public function resolve(User $user, int $companyId, mixed $fromAccount): array
    {
        $contacts = CrmContact::where('company_id', $companyId)->where('user_id', $user->id);
        $contact = (clone $contacts)->first();
        if (!$contact) {
            return [null, null];
        }

        $accounts = CrmAccount::where('company_id', $companyId);
        $default = null;
        if ($contact->crm_account_id) {
            $default = (clone $accounts)->find($contact->crm_account_id, ['id', 'name']);
            if (!$default) {
                $contact->crm_account_id = null;
            }
        }

        if ($fromAccount && is_numeric($fromAccount)) {
            $requested = $accounts->find((int) $fromAccount, ['id', 'name', 'company_id']);
            if ($requested && $contacts->where('crm_account_id', $requested->id)->exists()) {
                return [$contact, $requested];
            }
        }

        return [$contact, $default];
    }
}