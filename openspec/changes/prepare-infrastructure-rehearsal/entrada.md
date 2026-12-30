# Entrada al ensayo de infraestructura

**Estado pendiente.** El responsable confirmó que todavía no existe preproducción. El permiso actual cubre solo la preparación local. No publicar, enviar ni activar la entrega.

Antes de cambiar el destino, completar y confirmar estos datos sin incluir secretos.

| Control | Evidencia necesaria |
|---|---|
| Destino | Identificador y URL privada de preproducción de laravel11_admin, responsable y mecanismo de acceso autorizado |
| Autorización | Ventana con zona horaria, autorización de conmutación y vuelta, responsables de ejecución y decisión |
| Retorno | Identidad real de la entrega anterior, método de cambio y retorno, procesos afectados, objetivo de recuperación y umbrales de parada |
| Aislamiento | Comprobación efectiva de base, sesiones, cachés, discos, colas, cookies, OAuth y bloqueo de salidas. No reutilizar configuración de producción |
| Datos | Dos empresas sintéticas, usuarios y permisos distintos, administrador y Super Admin, documentos de prueba, copia y restauración probadas aparte |
| Servicios | PHP web y CLI, extensiones, Node, dependencias SSR, permisos de escritura, consumidores y programación de prueba detenidos, proveedores simulados |
| Conformidad | Comparar el archivo y sus bloqueos con el acta. Verificar compatibilidad del esquema con ambas entregas sin migrar automáticamente |

Seguir la [guía del ensayo](../prepare-crm-staging/preproduccion.md) con el inventario actualizado a 492 rutas y el [acta local](../rehearse-release-switch/informe.md). Los tiempos observados en local no son objetivos operativos. No asumir que 385f0553 es la referencia de la futura plataforma.

Detener el ensayo ante aislamiento dudoso, fuga entre empresas, errores de permisos o sesión, pérdida o duplicación de datos, activos críticos ausentes o efectos externos reales. No restaurar la base ni reintentar trabajos automáticamente. Registrar el destino efectivo, tiempos, integridad y decisiones antes de reanudar.
