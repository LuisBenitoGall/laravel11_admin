## Why
La fase 13.2 de stabilize-crm-release y refactor-laravel13-php84 revisa cambios de sesión, autorización de la ficha compartida y vínculos de categorías.

## What Changes
Impedir la selección por GET, aplicar la política de actualización CRM y comprobar destinos de categorías antes de escribir.

## Impact
Se sustituyen las excepciones documentadas en protect-company-selection, protect-crm-account-ownership y protect-category-targets según las decisiones de 13.2. Se conservan las URL, el POST protegido y la conversión sin permisos adicionales por destino.
