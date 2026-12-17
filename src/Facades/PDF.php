<?php

declare(strict_types=1);

namespace MidadPDF\Facades;

use Illuminate\Support\Facades\Facade;
use MidadPDF\PdfFactory;

/**
 * @method static \MidadPDF\PendingPdf loadHTML(string $html)
 * @method static \MidadPDF\PendingPdf loadView(string $view, array $data = [])
 */
class PDF extends Facade
{
    protected static function getFacadeAccessor()
    {
        return PdfFactory::class;
    }
}
