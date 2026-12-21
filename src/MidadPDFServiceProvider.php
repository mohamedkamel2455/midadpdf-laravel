<?php

declare(strict_types=1);

namespace MidadPDF;

use Illuminate\Support\ServiceProvider;
use MidadPDF\Services\NodeRenderer;

class MidadPDFServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/midadpdf.php',
            'midadpdf'
        );

        $this->app->singleton(
            NodeRenderer::class,
            fn ($app) => new NodeRenderer(
                $app['config']->get('midadpdf')
            )
        );

        $this->app->singleton(
            PdfFactory::class,
            fn ($app) => new PdfFactory(
                $app->make(NodeRenderer::class),
                $app['view'],
                $app['config']->get(
                    'midadpdf.defaults',
                    []
                ),
                null,
                $app['config']->get(
                    'midadpdf.branding',
                    []
                )
            )
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(
            __DIR__ . '/../resources/views',
            'midadpdf'
        );

        if ($this->app->runningInConsole()) {

            $this->publishes([
                __DIR__ . '/../resources/viewer' =>
                    public_path('vendor/midadpdf/viewer'),
            ], 'midadpdf-viewer');



            $this->publishes([
                __DIR__ . '/../config/midadpdf.php' =>
                    config_path('midadpdf.php'),
            ], 'midadpdf-config');

            $this->publishes([
                __DIR__ . '/../resources/views' =>
                    resource_path('views/vendor/midadpdf'),
            ], 'midadpdf-templates');
        }
    }
}
