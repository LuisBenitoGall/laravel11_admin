<?php

namespace App\Support;

use Throwable;

final class ExceptionContext
{
    /** No incluir el mensaje, la ruta completa ni argumentos de la petición. */
    public static function from(Throwable $error): array
    {
        return [
            'exception' => $error::class,
            'file' => basename($error->getFile()),
            'line' => $error->getLine(),
        ];
    }
}
