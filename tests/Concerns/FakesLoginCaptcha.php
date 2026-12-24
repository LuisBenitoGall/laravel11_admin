<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

trait FakesLoginCaptcha
{
    protected function fakeLoginCaptcha(): void
    {
        config(['security.strict_auth' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'action' => 'login',
                'score' => 1.0,
            ]),
        ]);
    }
}
