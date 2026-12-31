<?php

namespace Core\Users\Middleware;

use Closure;
use Core\Users\Models\User;
use Illuminate\Http\Request;

class CheckPermissions
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            abort(403, 'access denied...  you Are frodiiden from this action');
        }

        if ($user->hasRole('super_admin') || $user->hasRole('admin') || $user->hasRole('it')) {
            return $next($request);
        }

        $routeName = $request->route()->getName();
        if (!$routeName) {
            return $next($request);
        }

        $cleanRoute = str_replace('dashboard.', '', $routeName);
        $spaceRoute = str_replace('.', ' ', $cleanRoute);

        $possiblePermissions = [
            $routeName,
            $cleanRoute,
            $spaceRoute,
        ];

        // Preserve the media permission already assigned to existing staff.
        if (in_array($routeName, [
            'dashboard.media-center.list',
            'dashboard.media-center.add-new',
            'dashboard.media-center.delete',
        ], true)) {
            $possiblePermissions[] = 'dashboard.mediacenter.mymedia';
        }

        if (str_ends_with($routeName, '.update-password')) {
            $possiblePermissions[] = str_replace('.update-password', '.edit', $routeName);
            $possiblePermissions[] = str_replace('dashboard.', '', str_replace('.update-password', '.edit', $routeName));
            $possiblePermissions[] = str_replace('.', ' ', str_replace('dashboard.', '', str_replace('.update-password', '.edit', $routeName)));
        }

        if (str_ends_with($routeName, '.profile.edit')) {
            $possiblePermissions[] = str_replace('.profile.edit', '.edit', $routeName);
            $possiblePermissions[] = str_replace('dashboard.', '', str_replace('.profile.edit', '.edit', $routeName));
        }

        if (preg_match('/^(categories|products|category-date-times)\.nano(?:\.(edit|create))?$/', $cleanRoute, $matches)) {
            $base = $matches[1].'.'.($matches[2] ?? 'index');
            array_push($possiblePermissions, 'dashboard.'.$base, $base, str_replace('.', ' ', $base));
        }

        // Sales-specific URLs share the existing products/categories permissions.
        if ($routeName === 'dashboard.products.sales.create') {
            $possiblePermissions[] = 'dashboard.products.create';
            $possiblePermissions[] = 'products.create';
            $possiblePermissions[] = 'products create';
        }
        if ($routeName === 'dashboard.products.sales.edit') {
            $possiblePermissions[] = 'dashboard.products.edit';
            $possiblePermissions[] = 'products.edit';
            $possiblePermissions[] = 'products edit';
        }
        if ($routeName === 'dashboard.categories.sales.create') {
            $possiblePermissions[] = 'dashboard.categories.create';
            $possiblePermissions[] = 'categories.create';
            $possiblePermissions[] = 'categories create';
        }
        if ($routeName === 'dashboard.coupons.search-users') {
            foreach (['dashboard.coupons.create', 'coupons.create', 'coupons create', 'dashboard.coupons.edit', 'coupons.edit', 'coupons edit'] as $permission) {
                $possiblePermissions[] = $permission;
            }
        }

        // Notification dashboard route aliases mapped to existing permissions
        if ($routeName === 'dashboard.notifications.previewAudience') {
            $possiblePermissions[] = 'dashboard.notifications.create';
            $possiblePermissions[] = 'notifications.create';
            $possiblePermissions[] = 'notifications create';
        }
        if ($routeName === 'dashboard.notifications.queueMonitor') {
            $possiblePermissions[] = 'dashboard.notifications.index';
            $possiblePermissions[] = 'notifications.index';
            $possiblePermissions[] = 'notifications index';
        }
        if ($routeName === 'dashboard.notifications.exportDetails') {
            $possiblePermissions = [
                'dashboard.notifications.export',
                'notifications.export',
                'notifications export',
            ];
        }
        if ($routeName === 'dashboard.notifications.retryTransient') {
            $possiblePermissions[] = 'dashboard.notifications.edit';
            $possiblePermissions[] = 'notifications.edit';
            $possiblePermissions[] = 'notifications edit';
            $possiblePermissions[] = 'dashboard.notifications.resendPending';
        }
        if (in_array($routeName, ['dashboard.notifications.getEligibilityUsers', 'dashboard.notifications.getDeviceResults'], true)) {
            $possiblePermissions[] = 'dashboard.notifications.show';
            $possiblePermissions[] = 'notifications.show';
            $possiblePermissions[] = 'notifications show';
        }

        // Nested order item actions mapped to order edit/delete and order-items permissions
        if (in_array($routeName, ['dashboard.orders.item.destroy', 'orders.item.destroy'], true)) {
            $possiblePermissions[] = 'dashboard.orders.edit';
            $possiblePermissions[] = 'orders.edit';
            $possiblePermissions[] = 'orders edit';
            $possiblePermissions[] = 'dashboard.orders.delete';
            $possiblePermissions[] = 'orders.delete';
            $possiblePermissions[] = 'orders delete';
            $possiblePermissions[] = 'dashboard.order-items.delete';
            $possiblePermissions[] = 'order-items.delete';
            $possiblePermissions[] = 'order-items delete';
        }

        if (in_array($routeName, ['dashboard.orders.item.edit', 'orders.item.edit'], true)) {
            $possiblePermissions[] = 'dashboard.orders.edit';
            $possiblePermissions[] = 'orders.edit';
            $possiblePermissions[] = 'orders edit';
            $possiblePermissions[] = 'dashboard.order-items.edit';
            $possiblePermissions[] = 'order-items.edit';
            $possiblePermissions[] = 'order-items edit';
        }

        foreach ($possiblePermissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        abort(403, 'access denied...  you Are frodiiden from this action');
    }
}

