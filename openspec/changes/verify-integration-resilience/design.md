## Context
El despacho de un trabajo no demuestra su recuperación.

## Decisions
Usar disco y HTTP simulados, una cola de base de datos privada para probar la entrega y los dos motores desechables. Observar cambios persistentes y llamadas. Separar errores capturados de excepciones propagadas.

## Risks
Las simulaciones no acreditan el proveedor real, la concurrencia ni la recuperación de infraestructura.
