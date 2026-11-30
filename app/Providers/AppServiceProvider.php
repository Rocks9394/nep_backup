<?php

namespace App\Providers;

use App\Helpers\Helper;
use App\Models\TermMaster;
use App\Observers\TermObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // TermMaster::observe(TermObserver::class);
        AliasLoader::getInstance()->alias('Helper', Helper::class);
		Paginator::useBootstrap();
    }
}
