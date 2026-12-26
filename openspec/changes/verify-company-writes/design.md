## Context
En 9.5.3 las peticiones de invitados solo probaban el rechazo por autenticación. Se seleccionan escrituras de entidades de empresa con control de acceso en rutas o políticas.
## Goals / Non-Goals
Comprobar persistencia, límites de empresa y permisos vigentes. Sin cambiar esquemas, interfaz ni permisos.
## Decisions
Usar dos empresas vinculadas, actor con permisos ordinarios y Super Admin. Comprobar la base tras las peticiones y simular almacenamiento y servicios externos.
## Risks / Trade-offs
Un éxito de transporte no acredita el resultado persistido. Registrar diferencias y separar las correcciones de comportamiento de la cobertura.
## Migration Plan
Ejecutar en copias desechables y revertir únicamente las pruebas si fuera preciso.
