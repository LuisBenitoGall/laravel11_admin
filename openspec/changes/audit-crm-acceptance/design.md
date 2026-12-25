## Context
Se revisan la especificación principal, crm-regression-baseline, verify-crm-release, secure-crm-dependencies y las verificaciones por dominio. El resultado de la auditoría no autoriza la publicación.

## Goals / Non-Goals
Contrastar la candidata y la referencia con datos sintéticos, sin reemplazar capturas históricas ni atribuir a rendimiento las diferencias de conjuntos de pruebas.

## Decisions
Usar copia sin entorno real, motores desechables, salida HTTP controlada y Chrome local. Contabilizar rutas y acciones, distinguir referencias de rutas en pruebas de cobertura efectiva y separar mediciones locales de una prueba de carga. Revisar requisitos de entrega y reversión.

## Risks / Trade-offs
Una muestra no acredita todas las combinaciones de dispositivos, permisos e idiomas. Registrar las desviaciones sin cerrar la especificación principal si falta evidencia.

## Migration Plan
Sin migraciones, fusión o despliegue. Los ensayos se limitan a copias aisladas.
