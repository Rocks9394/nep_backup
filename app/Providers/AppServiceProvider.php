<?php

namespace App\Providers;

use App\Helpers\Helper;
use App\Models\TermMaster;
use App\Observers\TermObserver;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\Paginator;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\UploadedFile;
use League\Flysystem\Filesystem;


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

        Validator::extend('no_jfif', function ($attribute, $value, $parameters, $validator) {
            if (!$value instanceof \Illuminate\Http\UploadedFile) {
                return true;
            }
            return strtolower($value->getClientOriginalExtension()) !== 'jfif';
        }, 'The :attribute must not be a JFIF image.');

		Paginator::useBootstrap();
    }
}
