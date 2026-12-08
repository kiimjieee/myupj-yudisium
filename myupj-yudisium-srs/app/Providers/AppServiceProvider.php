<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // No additional container bindings are required.
    }

    public function boot(): void
    {
        // Use compact pagination templates because this project uses custom CSS,
        // not Tailwind's utility classes. The default Tailwind SVG icons otherwise
        // render at their browser default size and stretch the page layout.
        Paginator::defaultView('vendor.pagination.portal');
        Paginator::defaultSimpleView('vendor.pagination.portal-simple');
    }
}
