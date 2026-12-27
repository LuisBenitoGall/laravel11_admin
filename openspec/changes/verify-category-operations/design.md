## Context
El árbol pertenece a una empresa y módulo. La ficha de empresa y cliente usa sectors y la de usuario usa users. El componente envía type, id y category_ids. También hay parámetros largos y lotes.
## Decisions
Probar consultas y escrituras con dos empresas sintéticas y comprobar el estado de tablas tras los rechazos. Distinguir cobertura HTTP de las funciones no implementadas.
## Risks
Las rutas de productos y proyectos reutilizan sectores. El controlador de lotes solo autoriza y responde 204. No se debe deducir de la respuesta que se modificaron datos.
Filtrar tanto la fila de categorizables como la categoría unida por empresa. No reparar datos históricos.
Mantener los permisos y destinos actuales del asignador, la aplicación parcial de lotes y el tratamiento de inactivas. Conservar los listados y el 204 de bulk. Serializar solo las escrituras explícitas de traducciones para evitar reinterpretar texto histórico.
