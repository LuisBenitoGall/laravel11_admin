<?php

namespace Tests\Unit;

use App\Http\Middleware\SetCompanyContext;
use App\Support\CompanyContext;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;

class CompanyContextTest extends TestCase
{
    public function test_each_request_replaces_or_clears_the_active_company(): void
    {
        $context = new CompanyContext();
        $middleware = new SetCompanyContext($context);

        foreach (['101' => 101, '202' => 202, 'missing' => null, 0 => null] as $value => $expected) {
            $session = new Store('testing', new ArraySessionHandler(10));
            if ($value !== 'missing') {
                $session->put('currentCompany', (string) $value);
            }

            $request = Request::create('/');
            $request->setLaravelSession($session);
            $actual = $middleware->handle($request, fn () => $context->id());
            self::assertSame($expected, $actual);
        }
    }
}
