## Context
Se contrastan modules/schedule, schedule-calendar-rules y schedule-google-calendar. La columna google_event_id tiene unicidad global, incluso para bajas lógicas.

## Goals / Non-Goals
Preservar fechas, permisos, interfaz y rutas. No conectar cuentas reales, modificar esquemas ni ejecutar tareas programadas.

## Decisions
Usar schedule-events.* para coincidir con las rutas y el seeder. Solo propietarios y editores sincronizan agendas vinculadas. Comprobar empresa, agenda y calendario antes de escribir. Omitir coincidencias ajenas, avisar sin exponer identificadores y conservar la última sincronización completa. Simular Google por HTTP.

## Risks / Trade-offs
Un índice global impide importar dos veces un identificador compartido. Una sincronización parcial puede haber aplicado cambios válidos en otras agendas. No se garantiza atomicidad entre sistemas.

## Migration Plan
Sin migraciones. Para revertir recuperar 3d04f710 y recompilar cliente y SSR. Esto no revierte datos externos.
