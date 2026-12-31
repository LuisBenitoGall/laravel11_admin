## Why
La prueba aislada anterior a extract-crm-contact-filters en 14.1.I.2 de refactor-laravel13-php84 reprodujo HTTP 500 por created_at ambiguo en el listado.
## What Changes
Tras comprobar la extracción equivalente, usar users.created_at para el filtro avanzado Alta, igual que el filtro normal y la fecha presentada. Decisión expresa del responsable.
## Impact
Solo el rango created_between de los contactos y leads. Conservar límites horarios inclusivos, opciones de interfaz, exportación, empresa activa y permisos.
