<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use ReflectionMethod;
use Tests\TestCase;

class AdminRouteCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_list_can_inspect_the_pending_marketing_index(): void
    {
        $route = app('router')->getRoutes()->getByName('marketing.index');
        $this->assertSame('admin/marketing', $route->uri());
        $this->assertSame(['GET', 'HEAD'], $route->methods());
        $this->assertContains('module_setted:settings', $route->middleware());
        $this->assertContains('permission:marketing', $route->middleware());
        $this->assertTrue(class_exists($route->getControllerClass()));
        $this->assertFalse(method_exists($route->getControllerClass(), 'index'));

        $this->artisan('route:list', ['--json' => true])->assertSuccessful();
    }

    public function test_controller_gaps_match_the_reviewed_inventory(): void
    {
        $expected = require __DIR__.'/../Fixtures/unresolvedRoutes.php';
        $actual = [];
        foreach (app('router')->getRoutes() as $route) {
            $class = $route->getControllerClass();
            if (!$class) {
                continue;
            }
            $method = str_contains($route->getActionName(), '@') ? $route->getActionMethod() : '__invoke';
            if (!class_exists($class) || !method_exists($class, $method)
                || !(new ReflectionMethod($class, $method))->isPublic()) {
                $actual[$route->getName() ?? $route->uri()] = $route->getActionName();
            }
        }
        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual);
    }

    public function test_protected_admin_routes_reject_guest_json_requests(): void
    {
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        $names = require __DIR__.'/../Fixtures/guestRoutes.php';
        $this->assertNotEmpty($names);
        $this->assertSame($names, array_unique($names));
        foreach ($names as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertContains('auth', $route->middleware(), $name);
            $parameters = array_fill_keys($route->parameterNames(), 1);
            if (isset($parameters['environment'])) {
                $parameters['environment'] = 'crm';
            }
            $response = $this->json($route->methods()[0], route($name, $parameters));
            $this->assertSame($name, request()->route()?->getName(), $name);
            $this->assertSame(401, $response->status(), $name);
        }
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }
}
