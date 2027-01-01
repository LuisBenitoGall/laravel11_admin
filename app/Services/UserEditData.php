<?php

namespace App\Services;

use App\Concerns\HasBusinessTypes;
use App\Concerns\HasContactTypes;
use App\Concerns\HasSalutation;
use App\Models\Categorizable;
use App\Models\Category;
use App\Models\Company;
use App\Models\CostCenter;
use App\Models\Country;
use App\Models\User;
use App\Models\UserCompany;
use App\Models\UserCostCenter;
use App\Models\UserImage;
use App\Traits\LocaleTrait;
use Carbon\Carbon;

final class UserEditData
{
    public function __construct(private readonly UserEditAccount $accounts)
    {
    }

    public function build(User $user, int $companyId, bool $profile, mixed $fromAccount): array
    {
        $company = Company::select('id', 'name')->findOrFail($companyId);
        $this->formatDates($user);
        [$contact, $account] = $this->accounts->resolve($user, $companyId, $fromAccount);
        $user->load('addresses.town.province.country');

        return [
            'user' => $user,
            'profile' => $profile,
            'slug' => $contact ? 'crm-contacts' : 'users',
            'crm_contact' => $contact,
            'crm_account' => $account,
            'company' => $company,
            'company_context' => (object) [
                'type' => $contact ? 'contact' : 'company',
                'crm_id' => null,
                'ref_id' => (int) $company->id,
                'name' => $company->name,
                'company_id_real' => (int) $company->id,
            ],
            'user_roles' => $user->roles,
            'images' => UserImage::select('id', 'image', 'featured', 'public')->where('user_id', $user->id)->get(),
            'addresses' => $user->addresses,
            'countries' => Country::where('status', 1)->orderBy('name')->get(),
            'salutations' => HasSalutation::comboOptions(),
            'business_types' => HasBusinessTypes::comboOptions(),
            'contact_types' => $contact ? HasContactTypes::comboOptions() : [],
            'availableLocales' => LocaleTrait::availableLocales(),
        ] + $this->memberships($user, $companyId, $profile)
            + $this->subtypes($user, $companyId)
            + $this->costCenters($user, $companyId);
    }

    private function formatDates(User $user): void
    {
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));
        $format = $locale[4].' H:i:s';
        $user->formatted_created_at = Carbon::parse($user->created_at)->format($format);
        $user->formatted_updated_at = Carbon::parse($user->updated_at)->format($format);
    }

    private function memberships(User $user, int $companyId, bool $profile): array
    {
        $companies = UserCompany::with('company:id,name,tradename')
            ->where('user_id', $user->id)->orderBy('company_id')->get();

        return [
            'user_companies' => $companies,
            'pivot' => UserCompany::where('user_id', $user->id)->where('company_id', $companyId)
                ->first(['id', 'company_id', 'position', 'department']),
            'can_delete_user' => !$profile && !$user->isSuperAdmin()
                && $companies->contains('company_id', $companyId),
        ];
    }

    private function subtypes(User $user, int $companyId): array
    {
        return [
            'contact_subtypes' => Category::where('company_id', $companyId)
                ->where('module', 'users')->where('status', 1)->where('depth', '0')
                ->orderBy('name')->get(),
            'contact_subtype_id' => Categorizable::select('category_id')
                ->where('company_id', $companyId)->where('categorizable_type', User::class)
                ->where('categorizable_id', $user->id)->first(),
        ];
    }

    private function costCenters(User $user, int $companyId): array
    {
        return [
            'cost_centers' => CostCenter::select('id', 'name', 'code')
                ->where('company_id', $companyId)->where('status', 1)->orderBy('name')->get(),
            'user_cost_centers' => UserCostCenter::where('user_id', $user->id)
                ->where('company_id', $companyId)
                ->whereHas('costCenter', fn ($query) => $query->forCompany($companyId))
                ->pluck('cost_center_id')->toArray(),
        ];
    }
}
