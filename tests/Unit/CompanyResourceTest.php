<?php

namespace Tests\Unit;

use App\Models;
use App\Support\CompanyResource;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompanyResourceTest extends TestCase
{
    public static function resources(): iterable
    {
        foreach ([
            Models\AccountingAccount::class,
            Models\BankAccount::class,
            Models\BusinessArea::class,
            Models\Category::class,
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
            Models\CompanyAccount::class,
        ] as $model) {
            yield $model => [$model];
        }
    }

    #[DataProvider('resources')]
    public function test_private_records_require_the_active_owner(string $model): void
    {
        $resource = new $model();
        $resource->company_id = 12;
        self::assertTrue(CompanyResource::outside($resource, null));
        self::assertTrue(CompanyResource::outside($resource, 15));
        self::assertFalse(CompanyResource::outside($resource, 12));
    }

    public function test_relationships_are_visible_only_to_their_two_parties(): void
    {
        $relation = new Models\CustomerProvider();
        $relation->provider_id = 3;
        $relation->customer_id = 4;
        self::assertFalse(CompanyResource::outside($relation, 3));
        self::assertFalse(CompanyResource::outside($relation, 4));
        self::assertTrue(CompanyResource::outside($relation, 5));
    }

    public function test_personal_calendar_and_shared_master_records_are_not_company_records(): void
    {
        $calendar = new Models\GoogleCalendarIntegration();
        self::assertFalse(CompanyResource::outside($calendar, 3));
        $calendar->company_id = 4;
        self::assertTrue(CompanyResource::outside($calendar, 3));
        self::assertFalse(CompanyResource::outside(new Models\Country(), 3));
    }
}
