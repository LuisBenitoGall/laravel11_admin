## Why
La fase 10.10 (verify-stock-movements) reprodujo errores 500 en altas y lecturas del catálogo por diferencias entre el formulario y chk_sm_sign. Fase 11.6 de refactor-laravel13-php84.

## What Changes
Traducir códigos al guardar y signos al leer, mantener devolución interna visible e inhabilitada, filtrar por códigos, signos y etiquetas, y consultar exportaciones sin caché.

## Impact
Catálogo global de tipos. Sin migraciones, cambios históricos, cambios de permisos ni operaciones sobre existencias.
