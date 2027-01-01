## Why
14.1.I.4 de refactor-laravel13-php84. importStore mezcla la lectura de Excel con la persistencia por fila.
## What Changes
Separar lectura y correspondencia de columnas, identidad y escritura. Caracterizar errores y duplicados.
## Impact
Contactos CRM. Sin cambios de rutas, permisos, plantillas, esquema ni interfaz.