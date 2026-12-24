<?php

namespace Tests\Feature;

use Tests\TestCase;

class RouteContractsTest extends TestCase
{
    public function test_route_names_are_unique_and_preserve_the_ui_contract(): void
    {
        $routes = app('router')->getRoutes();
        $names = [];
        foreach ($routes as $route) {
            if ($route->getName() !== null) {
                $names[] = $route->getName();
            }
        }
        $this->assertSame($names, array_unique($names));

        foreach ([
            'products.update' => ['PUT', 'admin/products/{product}'],
            'companies.select' => ['POST', 'admin/companies/select'],
            'companies.select-form' => ['GET', 'admin/companies/select'],
            'users.signature.delete' => ['DELETE', 'admin/users/{user}/signature'],
            'user-companies.signature.delete' => ['DELETE', 'admin/user-companies/{user}/signature'],
        ] as $name => [$method, $uri]) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertSame($uri, $route->uri());
            $this->assertContains($method, $route->methods());
        }
    }
}
