## Context
Los permisos globales de Super Admin se conceden antes de ejecutar la política de documentos. El usuario de las pruebas antiguas tampoco podía entrar al panel.

## Goals / Non-Goals
Exigir empresa activa sin perder privilegios dentro de ella. No imponer filtros sobre catálogos compartidos ni rediseñar los permisos.

## Decisions
Delegar las operaciones estándar de Document en DocumentPolicy para todos los roles. Conservar la concesión global de permisos nominales. Probar con dos empresas y con y sin rol especial. Usar una instancia MySQL separada en loopback con datos sintéticos.

## Risks / Trade-offs
Un filtro indiscriminado puede ocultar datos compartidos. Revisar cada módulo y sus modelos de propiedad antes de extender los cambios.

## Migration Plan
Ejecutar pruebas aisladas y comparar con la referencia. Ante diferencias en permisos legítimos detener la entrega y revisar el cambio sin eliminar las evidencias.
