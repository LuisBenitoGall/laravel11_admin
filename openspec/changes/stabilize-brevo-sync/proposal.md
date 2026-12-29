## Why
La fase 13.1 de stabilize-crm-release y refactor-laravel13-php84 sustituye la decisión de consentimiento de protect-brevo-sync. La preparación fallida puede quedar oculta por una sincronización posterior.

## What Changes
Aplicar el consentimiento al exportar. Conservar vínculo local y reintento manual. Aislar el trabajo en una cola con reserva propia.

## Impact
Cambio autorizado de pertenencia a la lista remota. Requiere consumidor dedicado antes de habilitar exportaciones. Sin migraciones, cambios de permisos ni envíos reales.
