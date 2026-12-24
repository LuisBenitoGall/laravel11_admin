## Context
Los usuarios de pruebas sin acceso al panel se redirigen antes de ejecutar el controlador. MySQL conserva los contadores entre transacciones.

## Goals / Non-Goals
Usar relaciones reales y usuarios explícitos. Evitar permisos globales por defecto. No omitir middleware ni relajar aserciones.

## Decisions
Comparar con crm-regression-baseline en un entorno desechable y mantener los fallos funcionales visibles. Usar dashboard.index para los destinos del panel.

## Risks / Trade-offs
Un actor con privilegios excesivos puede ocultar un fallo. Mantener pruebas separadas para actores sin acceso y restringir los cambios a los escenarios pertinentes.

## Migration Plan
Verificar en SQLite y MySQL aislados. Si falla un flujo válido, detener la actualización y revisar su contrato.
