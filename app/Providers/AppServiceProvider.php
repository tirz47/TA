<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $domains = env('REPLIT_DOMAINS', '');
        if (!empty($domains)) {
            $domainList = explode(',', $domains);
            $primaryDomain = trim($domainList[0]);
            if (!empty($primaryDomain)) {
                config(['app.url' => 'https://' . $primaryDomain]);
                URL::forceRootUrl('https://' . $primaryDomain);
                URL::forceScheme('https');
            }
        }
    }
}
