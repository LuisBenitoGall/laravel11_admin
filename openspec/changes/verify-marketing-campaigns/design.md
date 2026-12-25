## Context
El enlace de modelos del panel aplica CompanyResource a campañas y listas. Los identificadores enviados en formularios y las asociaciones históricas precisan comprobaciones adicionales.

## Goals / Non-Goals
Verificar el ciclo de vida de campañas y listas, participantes, permisos y exportación. No enviar campañas ni sincronizar con cuentas externas.

## Decisions
Probar con dos empresas y usuarios sintéticos. Validar responsables y centros según los selectores de la empresa activa. Comprobar asociaciones, bajas lógicas y reactivación. Usar HTTP, correo y colas simulados.

## Risks / Trade-offs
Las respuestas de prueba no acreditan el estado de cuentas de terceros.

## Migration Plan
Sin cambios de esquema. Reversión al código da102aff y regeneración de caché de rutas si procede.
