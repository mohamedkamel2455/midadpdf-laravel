<?php

declare(strict_types=1);

namespace MidadPDF\Facades;

use Illuminate\Support\Facades\Facade;
use MidadPDF\PdfFactory;

/**
 * @method static \MidadPDF\PendingPdf loadHTML(string $html)
 * @method static array templates()
 * @method static bool hasTemplate(string $name)
 * @method static array templateInfo(string $name)
 * @method static void overrideTemplate(string $name, string $view)
 * @method static void registerTemplate(string $name, string $view, array $metadata = [])
 * @method static \MidadPDF\PendingPdf template(string $name, array $data = [])
 * @method static \MidadPDF\PendingPdf loadView(string $view, array $data = [])
 */
class PDF extends Facade
{
    protected static function getFacadeAccessor()
    {
        return PdfFactory::class;
    }
}
