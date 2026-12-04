<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\Wishlist;
use App\Policies\OrderPolicy;
use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);

        View::composer('*', function ($view): void {
            if (str_starts_with($view->name(), 'errors::')) {
                return;
            }

            try {
                $settings = Schema::hasTable('store_settings')
                    ? StoreSetting::allMap()
                    : [];

                $cartCount = Schema::hasTable('cart_items')
                    ? app(CartService::class)->getTotalQuantity()
                    : 0;

                $wishlistIds = (Auth::check() && Schema::hasTable('wishlists'))
                    ? Wishlist::query()->where('user_id', Auth::id())->pluck('product_id')->all()
                    : [];
            } catch (Throwable) {
                $settings = [];
                $cartCount = 0;
                $wishlistIds = [];
            }

            $view->with([
                'storeSettings' => $settings,
                'globalCartCount' => $cartCount,
                'globalWishlistIds' => $wishlistIds,
            ]);
        });
    }
}
