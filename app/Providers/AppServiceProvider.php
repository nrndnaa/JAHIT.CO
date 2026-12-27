<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Sms\SmsSender::class, fn() => match (config('services.sms.driver')) {
            'fonnte' => new \App\Services\Sms\FonnteSender,
            default  => new \App\Services\Sms\LogSender,
        });
    }


    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.finance');
        Paginator::defaultSimpleView('vendor.pagination.finance');
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
