<?php

namespace App\Support;

use App\Models;

/** Propiedad empresarial en el panel. Los maestros compartidos no se filtran aquí. */
final class CompanyResource
{
    private const OWNED = [
        Models\AccountingAccount::class,
        Models\BankAccount::class,
        Models\BusinessArea::class,
        Models\Category::class,
        Models\CompanyAccount::class,
        Models\CompanyNote::class,
        Models\CompanySetting::class,
        Models\CostCenter::class,
        Models\CrmAccount::class,
        Models\CrmContact::class,
        Models\CrmOpportunity::class,
        Models\Document::class,
        Models\MarketingCampaign::class,
        Models\MarketingList::class,
        Models\Product::class,
        Models\ProductPattern::class,
        Models\Schedule::class,
        Models\ScheduleEvent::class,
        Models\UserNote::class,
        Models\Workplace::class,
    ];

    public static function filterKey(\Illuminate\Http\Request $request): string
    {
        return implode(':', [
            'filtered',
            $request->route()->getName(),
            $request->session()->get('currentCompany'),
            $request->user()->getAuthIdentifier(),
            md5(json_encode($request->all())),
        ]);
    }

    public static function outside(mixed $resource, ?int $companyId): bool
    {
        if (!is_object($resource)) {
            return false;
        }

        if ($resource instanceof \Spatie\Permission\Models\Role) {
            // Los roles globales no tienen empresa propietaria.
            return $resource->company_id !== null && (int) $resource->company_id !== $companyId;
        }

        if ($resource instanceof Models\CustomerProvider) {
            return !$companyId || !in_array($companyId, [
                (int) $resource->provider_id, (int) $resource->customer_id,
            ], true);
        }

        if ($resource instanceof Models\GoogleCalendarIntegration) {
            // Una integración sin empresa pertenece al usuario.
            return $resource->company_id !== null && (int) $resource->company_id !== $companyId;
        }

        return in_array($resource::class, self::OWNED, true)
            && (!$companyId || (int) $resource->company_id !== $companyId);
    }
}
