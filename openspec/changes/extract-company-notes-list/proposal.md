## Why
14.1.I.7.1 de refactor-laravel13-php84. CompanyNotes mezcla lecturas paginadas y orden con la edición y la representación de cada nota.
## What Changes
Separar lectura, búsqueda y orden en un hook local. Caracterizar primero los resultados de la empresa activa sobre la ficha seleccionada.
## Impact
CompanyNotes y pruebas. Mantener el contrato de company-notes.show, permisos, acciones, recordatorios y estilos.