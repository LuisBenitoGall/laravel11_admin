## Decisions
Inspeccionar llamadas con Babel para distinguir comentarios y código activo. Retirar los callbacks que solo registran éxito o fin y el manejador sin uso que solo registra la selección. Conservar en su lugar cada error y aviso con texto fijo y permitir el estado HTTP numérico de fetch en StatusButton.
## Risks
Las trazas conviven con cambios de estado y callbacks de validación. Comparar los árboles de sintaxis con la referencia omitiendo solo las trazas y comprobar que el resto se conserva. Verificar los dos paquetes en una copia privada y repetir las pruebas de cliente relevantes.
