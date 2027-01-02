# Reevaluación de los doce hallazgos de 14.1

Comparación de 2e8531f8 con 8e553500 mediante el [inventario original](../audit-crm-technical-debt/informe.md) y el [análisis actual](summary.json). Se mantuvieron criterios y umbrales del analizador. Los indicadores estáticos requieren revisión de uso antes de eliminar código.

| ID | Estado | Evidencia y decisión |
|---|---|---|
| 01 | Corregido | Las 20 discrepancias de mayúsculas de ShowRegister pasan a cero. Cliente y SSR compilan en Windows. No se repitió la prueba en Linux. |
| 02 | Corregido | Desaparece la referencia stock_movements.index. La prueba de paginación de movimientos pasó nueve clics con orden, filtros y tamaño. |
| 03 | Corregido | Normalización de SWIFT y LEI de 36798783. Pasan formularios y suite de servidor con omisión, vaciado y duplicados. Importación fuera del cambio. |
| 04 | Corregido | TableExporter pasó 82 casos con datos, 82 vacíos y 60 de error. Se conserva el bloqueo de descarga en vacío y fallo. |
| 05 | Corregido | La exportación de bancos dejó de reutilizar resultados en 47d14531. Suite de servidor completa en ambos motores. |
| 06 | Conservado, P2 | Las cinco vistas rápidas mantienen JSON. El acceso directo o por Inertia sigue apuntando a páginas ausentes o vacías en empresas, cuentas CRM, listas de marketing, productos y usuarios. Véase 14.1.F. |
| 07 | Corregido en los flujos revisados | 62e090e7 limita detalles técnicos en errores de selección, importación y Brevo. Se mantiene el diagnóstico interno. No equivale a certificar todos los mensajes del CRM. |
| 08 | Corregido en la muestra | De 45 console.log a cero. Se mantienen 52 console.error y seis console.warn. Pruebas de ModalFunctionalityCreate, Role/Edit y ShowRegister correctas. |
| 09 | Parcial, P3 | Extracciones en contactos, usuarios, agenda y notas. Métodos PHP de 100 líneas o más de 45 a 40. Archivos de 500 líneas o más en app de 15 a 14 y cliente de 12 a 9. UserController sigue en 1913 líneas. |
| 10 | Pendiente, P3 | Persisten 16 grupos y 49 métodos candidatos. Priorizar comparaciones de imágenes en DocumentController y ProcessDocumentVariants y fechas en los dos comandos de marketing. Mantener permisos, ciclo de cola y transacciones separados. |
| 11 | Pendiente, P3 | contactsDataQuery_DEPRECATED sigue en UserController, línea 1403. DatePicker.jsx y constants/layout.ts siguen sin importador estático. Verificar entradas dinámicas antes de retirar nada. |
| 12 | Pendiente, P3 | openspec/project.md y CLAUDE.md siguen describiendo Laravel 11. Diferenciar origen histórico y plataforma actual antes de incorporar a otros desarrolladores. |

## Lectura del resultado

Siete correcciones dentro del alcance, una decisión de conservación, una mejora parcial y tres pendientes. Las referencias señaladas bajan de 46 a 25. Quedan seis usos de nombres de ruta en archivos heredados y 19 referencias Inertia, 14 ausentes y cinco vacías. No se deben sumar a las 74 limitaciones de rutas, porque son inventarios de unidades distintas. Las llamadas dinámicas a route pasan de 32 a 40. El análisis literal por sí solo no prueba las rutas configurables. Las pruebas de notas comprueban los nombres resueltos para ambas entidades.

## Prioridad propuesta

1. Corregir el desfase documental del punto 12, conservando el contexto histórico y las reglas de aislamiento.
2. Caracterizar el punto 10 con imágenes y fechas sintéticas antes de unificar algoritmos. Revisar el punto 11 por separado.
3. Continuar el punto 09 por bloques de UserController y comandos largos, con pruebas antes de extraer. El mayor método detectado es myLogica en PromoteCrmMarketingListMembers, con 341 líneas.
4. Mantener 06 y las 74 limitaciones como decisiones funcionales independientes. Ninguna se reclasifica por la regresión.
