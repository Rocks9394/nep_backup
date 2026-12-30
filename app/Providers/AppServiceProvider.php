<?php

namespace App\Providers;

use App\Helpers\Helper;
use App\Models\User;
use App\Models\TermMaster;
use App\Observers\TermObserver;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\Paginator;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\UploadedFile;
use League\Flysystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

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

        Gate::define('view-analytics-dashboard', function (User $user): bool {
            if ((int) $user->role_id === 4) {
                return true;
            }

            if ((int) $user->role_id === 3) {
                return DB::table('school_trainers')
                    ->where('trainer_id', $user->id)
                    ->where('status', 1)
                    ->exists();
            }

            if ((int) $user->role_id === 8) {
                $allowedModules = json_decode($user->usermeta->module_access ?? '[]', true) ?: [];

                return in_array('filldart.analytic-dashboard.preview', $allowedModules, true);
            }

            return false;
        });
    }
}
