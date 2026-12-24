## Context
La ficha de productos invocaba una ruta de guardado ausente. La consulta del panel muestra datos internos. La política de lectura externa tiene otro alcance.

## Goals / Non-Goals
Permitir editar los datos de la pestaña sin sobrescribir otras secciones. Mantener el aislamiento de empresa y módulo. Quedan fuera las migraciones, la publicación del catálogo y la implementación de operaciones masivas pendientes.

## Decisions
- PUT products.update exige permiso homónimo y empresa activa. Solo admite nombre, referencia manual, estado y estado de producción. La referencia se valida dentro de la empresa y se excluye el propio registro.
- La vista rápida exige products.index dentro del módulo de productos. ProductPolicy permanece intacta.
- El formulario separa referencia y nombre, conserva el estado y deshabilita centro de coste y patrón hasta definir su almacenamiento.
- Las exportaciones consultan los datos vigentes. Las alternativas del filtro numérico se agrupan bajo la misma empresa.
- Las categorías se comprueban por empresa y entorno. El movimiento rechaza ciclos antes de escribir. Los patrones requieren segmentos con tipo y se conserva el aviso si faltan dígitos.
- La configuración comprueba autorización antes de persistir y actualiza la sesión tras guardar.

## Risks / Trade-offs
Consultar cada exportación puede incrementar la carga. La ordenación NOCASE de SQLite permite probar el árbol, pero difiere de la intercalación española de MySQL.

## Migration Plan
Sin cambios de esquema. Compilar cliente y SSR y regenerar caché de rutas al desplegar. Para revertir esta fase, recuperar el código de f5ed3e3e y repetir compilación y caché. Los datos guardados no se revierten automáticamente.

