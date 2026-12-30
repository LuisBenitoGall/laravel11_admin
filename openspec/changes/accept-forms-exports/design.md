## Context
El contrato histórico menciona CSV. El componente genera XLSX y PDF. La plantilla XLS de importación sigue fuera de este cambio.
## Decisions
Probar envíos con Laravel y datos sintéticos. Separar alcance de ruta, respuesta, descarga y contenido de fichero. Distinguir resultados vacíos de verificaciones con datos.
## Risks
Las pruebas por API no acreditan el botón. Los formatos generados no prueban autorización. No invocar servicios de negocio reales.
