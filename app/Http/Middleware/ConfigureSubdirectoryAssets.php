<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ConfigureSubdirectoryAssets
{
    public function handle(Request $request, Closure $next): Response
    {
        $isHttps = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https'
            || str_contains((string) $request->header('CF-Visitor'), '"https"');

        $basePath = rtrim((string) $request->getBasePath(), '/');
        $scheme = $isHttps ? 'https' : $request->getScheme();
        $host = $request->getHttpHost();

        if ($isHttps) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        if ($host !== '') {
            config(['app.url' => "{$scheme}://{$host}{$basePath}"]);
        }

        if ($basePath !== '') {
            $scriptFile = config('app.debug') ? 'livewire.js' : 'livewire.min.js';
            config(['livewire.asset_url' => "{$basePath}/livewire/{$scriptFile}"]);
        } else {
            config(['livewire.asset_url' => null]);
        }

        return $next($request);
    }
}
