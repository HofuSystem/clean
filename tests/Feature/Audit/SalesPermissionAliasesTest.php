<?php

namespace Tests\Feature\Audit;

use Core\Users\Middleware\CheckPermissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\IsolatedAuditTestCase;

class SalesPermissionAliasesTest extends IsolatedAuditTestCase
{
    public function test_sales_routes_accept_existing_permissions_and_reject_unrelated_ones(): void
    {
        foreach ([
            ['dashboard.products.sales.create', 'products create'],
            ['dashboard.products.sales.edit', 'products edit'],
            ['dashboard.categories.sales.create', 'categories create'],
        ] as [$routeName, $permission]) {
            $this->assertSame('allowed', $this->runFor($routeName, $permission));
            try {
                $this->runFor($routeName, 'unrelated permission');
                $this->fail('An unrelated permission must not grant access.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }

    private function runFor(string $routeName, string $permission): string
    {
        $user = new class($permission) {
            public function __construct(private string $permission) {}
            public function hasRole(string $role): bool { return false; }
            public function can(string $permission): bool { return $permission === $this->permission; }
        };
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);
        $route = new Route('GET', '/', []);
        $route->name($routeName);
        $request->setRouteResolver(fn () => $route);

        return (new CheckPermissions())->handle($request, fn () => 'allowed');
    }
}
