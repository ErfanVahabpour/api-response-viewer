<?php

namespace EFive\ApiResponseViewer;

use Illuminate\Support\ServiceProvider;

final class ApiResponseViewerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/api-response-viewer.php', 'api-response-viewer');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'api-response-viewer');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'api-response-viewer');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/api-response-viewer.php' => config_path('api-response-viewer.php'),
            ], 'api-response-viewer-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/api-response-viewer'),
            ], 'api-response-viewer-views');

            $this->publishes([
                __DIR__ . '/../resources/lang' => resource_path('lang/vendor/api-response-viewer'),
            ], 'api-response-viewer-lang');
        }
    }
}
