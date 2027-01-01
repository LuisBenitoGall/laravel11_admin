## Decisions
El hook coordina estado, conexión, desconexión y sincronización. Un componente presenta el modal. Index mantiene la acción en cabecera y el refresco del rango visible.
## Risks
Evitar peticiones duplicadas y no revelar respuestas técnicas. El correo se muestra solo como información. Las rutas se resuelven sin enviar empresa ni usuario. Usar transporte simulado incluso para la redirección OAuth.
El estado de integración pertenece a la combinación empresa y usuario. Invalidar la operación pendiente y sus confirmaciones al cambiar de contexto. Distinguir conexión desconocida de desconectada. Si falla la desconexión o el estado, conservar los datos confirmados y permitir cerrar y reabrir. Un 409 de sincronización admite reintento.
