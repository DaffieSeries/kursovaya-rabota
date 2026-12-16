<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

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
        App::setLocale(config('app.locale'));

        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');

        // Русская плюрализация в Blade: @plural($n, ['вид', 'вида', 'видов']).
        // В отличие от trans_choice, корректно обрабатывает числа 11–14.
        Blade::directive('plural', function (string $expression): string {
            return "<?php echo e(\App\Support\RuPlural::form({$expression})); ?>";
        });
    }
}
