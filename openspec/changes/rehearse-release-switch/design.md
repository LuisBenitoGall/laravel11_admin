## Decisions
Construir desde los bloqueos en una copia limpia, sin configuración heredada. Separar las pruebas con desarrollo de las entregas. Comprobar datos, sesiones, colas, discos y conexiones antes de arrancar la aplicación. Mantener proveedores bloqueados.
## Risks
Distinguir las pruebas locales de la conmutación real y medir sin asumir un objetivo de recuperación. Detener la promoción si hay pérdidas, accesos cruzados o faltan evidencias.

Por decisión del responsable, usar exclusivamente un destino local y una referencia anterior 385f0553 de Laravel 13. Usar un selector de entrega por petición sin tocar el servidor de Laragon. Medir la vuelta sin umbral y dejar pendiente el ensayo de infraestructura. Verificar una copia restaurada aparte. No consumir trabajos ni contactar proveedores reales.
