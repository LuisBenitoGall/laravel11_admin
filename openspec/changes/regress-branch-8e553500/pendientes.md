# Trabajo restante para completar la migración

Sobre 8e553500 quedan diez casillas abiertas fuera de este cambio en seis expedientes activos. Se solapan y parte de la evidencia ya existe. No representan diez desarrollos nuevos.

| Expediente | Casillas | Trabajo que requiere cierre |
|---|---|---|
| crm-regression-baseline | 1.5 y 1.7 | Completar correspondencia entre flujos, pruebas de navegador, referencias visuales y fallos. |
| enforce-active-company | 1.4 | Revisar por dominio datos locales y compartidos, y justificar las excepciones. |
| stabilize-laravel11-tests | 1.5 | Documentar montaje con y sin HTML inicial y vistas de referencia. |
| verify-crm-release | 1.3 | Consolidar pruebas de módulos, integraciones, rendimiento y decisiones de seguridad. |
| refactor-laravel13-php84 | 3.1, 3.3 y 3.5 | Comparar flujos, capturas, tiempos y SQL en condiciones equivalentes. Revisar evidencias y archivar al completar los cambios asociados. |
| stabilize-crm-release | 13.7.2 y 13.8 | Ensayar conmutación y vuelta en preproducción y revalidar la entrega definitiva. |

## Secuencia propuesta

1. **Estabilización local.** Resolver K-01 y probar carga, alta, baja y exportación. Clasificar las diferencias restantes de la [auditoría](deuda.md) y actualizar la documentación de plataforma. La reducción adicional de duplicación no es un requisito de despliegue por sí misma.
2. **Cierre de cobertura.** Cruzar evidencias de las fases anteriores con las diez casillas, cubrir huecos reales de permisos, módulos, SSR, formularios, integraciones y comparación visual. Acordar la aceptación de las 74 limitaciones y de los riesgos residuales con sus responsables. Mantener sin implementar las rutas pendientes salvo decisión expresa.
3. **Entrega local.** Congelar la revisión elegida, repetir la regresión tras correcciones, regenerar el paquete y verificar recursos, dependencias, cachés, consumidor Brevo, copias, restauración y reversión. La entrega 3d83d01b es anterior a cambios en 98 archivos de app, resources, routes, config y database. No representa 8e553500.
4. **Preproducción y decisión.** Pendiente de entorno, responsable, ventana, entrega anterior y mecanismo autorizados según [requisitos de entrada](../prepare-infrastructure-rehearsal/entrada.md). Ensayar ida y vuelta, medir recuperación, contrastar integraciones y emitir dictamen final. La fusión y el despliegue requieren autorización expresa.

El alcance acordado conserva funciones existentes. Convertir las 65 rutas sin implementación directa y los nueve listados 501 en funciones completas exigiría especificaciones y estimación independientes.
