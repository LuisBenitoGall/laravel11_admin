# Operación de la cola Brevo

La exportación de listas requiere un consumidor nuevo. La conexión Laravel y la cola se llaman brevo. Se usa el controlador database en la conexión predeterminada de la aplicación y su tabla jobs existente. Las demás conexiones conservan sus reservas. No se requieren cambios de esquema en la copia verificada.

## Antes de habilitar exportaciones

1. Confirmar que listas y jobs usan la misma conexión de base de datos transaccional, que existe jobs con los índices de Laravel y que el consumidor tiene los permisos necesarios. El despacho ocurre dentro de la transacción para revertir el estado si falla la inserción. No usar una conexión de cola distinta para esta tabla.
2. Reservar el nombre brevo exclusivamente para este consumidor. Ningún trabajador genérico que lea la misma tabla debe consumir brevo con otra reserva. Si se usaba ya este nombre, separar los flujos antes de activar la entrega.
3. Pausar nuevas exportaciones. Inventariar trabajos anteriores y estados pendientes, incluidos los que estuvieran en la cola general. No ejecutar cargas antiguas con código anterior que ignore el consentimiento. Conciliar cada caso antes de reanudar, sin reenviar en bloque.
4. Regenerar configuración para la nueva entrega y revisar el valor efectivo de queue.connections.brevo.retry_after, 3900 segundos. Configurar un proceso supervisado independiente, con tiempo de parada superior al máximo del trabajo y soporte de señales para los límites de tiempo de Laravel. Comprobar el tiempo efectivo en la plataforma de destino. El comando previsto en un entorno autorizado es el siguiente.

    php artisan queue:work brevo --queue=brevo --tries=1 --timeout=3600 --sleep=3

5. Verificar el consumidor con una lista sintética y transporte simulado en ambiente privado antes de habilitar el acceso. Registrar arranque, recuento de pendientes, éxito y error sin copiar datos de contacto. No basta con comprobar que el proceso existe.

## Fallos, reintento y vuelta

El trabajo solicita de 300 a 3600 segundos según el tamaño de la lista. Su reserva supera el máximo en 300 segundos. No interpretar la reserva como un programador de reintentos. La salida por error controlado puede consumir el trabajo y dejar error o partial en la lista, sin entrada en failed_jobs. Supervisar también el estado de las listas.

Ante error o resultado parcial, revisar el motivo, corregirlo y repetir la exportación desde el CRM en la empresa correcta. Se vuelve a leer la lista remota completa y a comprobar el consentimiento. Si la lista sigue pendiente, confirmar el estado del consumidor y las reservas antes de intervenir. No duplicar trabajos ni forzar un cambio de estado sin conciliar.

Para volver a la entrega anterior, mantener las exportaciones deshabilitadas, detener el consumidor dedicado de forma controlada y conciliar trabajos y miembros pendientes. No redirigirlos al consumidor antiguo. El retorno de código no deshace altas ni retiradas remotas. Reabrir solo con una versión que respete el consentimiento y con autorización del responsable.
