## 1. Referencia y aislamiento
- [x] 1.1 Completar el inventario de crm-regression-baseline con las integraciones y escenarios por módulo. [Matriz de aceptación de 12.1](../define-crm-acceptance/informe.md).
- [x] 1.2 Verificar configuración efectiva de pruebas, SQLite, MySQL desechable, servidor E2E y simulación de efectos externos antes de ejecutar.
- [x] 1.3 Crear datos sintéticos multiempresa y matriz de roles, módulos y accesos directos.
- [x] 1.4 Registrar resultados originales de PHPUnit, compilaciones cliente y SSR, Playwright y análisis PHP. Separar defectos previos.
- [x] 1.5 Capturar referencias visuales y funcionales por flujo, idioma y tamaño de ventana. Registrar huecos de cobertura. [Muestra y límites de 12.5](../verify-visual-performance/informe.md).

## 2. Cambios incrementales
- [x] 2.1 En un cambio independiente, reproducir y corregir el error sintáctico y los tres avisos. Validar Laravel 11 con PHP 8.4.
- [x] 2.2 Preparar y verificar Laravel 12 con pruebas de rutas, formularios, documentos y almacenamiento.
- [x] 2.3 Resolver la compatibilidad de Inertia, revisar las importaciones antiguas y comparar cliente, SSR e historial. [Evidencia de 9.5.5](../prepare-crm-staging/informe.md).
- [x] 2.4 Resolver las dependencias de Laravel 13 y PHPUnit 12. Probar autenticación, CSRF, permisos, caché y trabajos. [Ensayos de 12.4](../verify-integration-resilience/informe.md).
- [x] 2.5 Registrar por etapa el cambio OpenSpec, las versiones, diferencias, pruebas y punto de reversión antes de continuar. [Registro retrospectivo y límites de reversión](../assess-release-readiness/etapas.md).

## 3. Aceptación y entrega
- [ ] 3.1 Comparar todos los flujos inventariados, incluidos contactos, oportunidades, campañas, documentos, calendario y formularios externos.
- [x] 3.2 Verificar aislamiento, integridad en MySQL, reintentos simulados y ausencia de efectos externos reales. [Ensayos de 12.4](../verify-integration-resilience/informe.md).
- [ ] 3.3 Comparar capturas, tiempos y consultas bajo las mismas condiciones. Investigar desviaciones y cerrar regresiones.
- [x] 3.4 Ensayar la reversión aislada y documentar el procedimiento de entrega sin desplegar.
- [ ] 3.5 Revisar evidencias, validar OpenSpec en modo estricto y archivar solo tras completar los cambios asociados.
