<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('components.site-header', static function ($view): void {
            $headerIsAdmin = false;
            $employeeId = session('employee_id');

            if ($employeeId) {
                $headerIsAdmin = DB::table('employees')
                    ->where('Id', $employeeId)
                    ->where('Status', 'Active')
                    ->whereRaw("LOWER(TRIM(Position)) = 'admin'")
                    ->exists();
            }

            $view->with('headerIsAdmin', $headerIsAdmin);
        });
    }
}
