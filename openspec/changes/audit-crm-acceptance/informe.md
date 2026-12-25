# Fase 9.4 · Auditoría de aceptación local

**Dictamen — mantener la candidata en revisión.** La regresión automatizada pasa. Faltan evidencias para aceptar el CRM completo y el panel falla al renderizarse en el servidor. No se autoriza el despliegue.

Rama `refactor_laravel13`, candidata `adea94da` con Laravel 13.49.0 y referencia estabilizada Laravel 11.48.0. PHP 8.4.27 en ambas. Comparación SHA-256 de 1.092 archivos de aplicación, configuración, pruebas y construcción sin diferencias entre la candidata y su copia. Sin cambios en aplicación, esquema, bloqueos ni entornos compartidos durante la auditoría.

## Regresión y contratos

| Control | Resultado |
|---|---|
| PHPUnit 12.5.37 sin instrumentación | SQLite en memoria y MySQL desechable, 255 pruebas y 1.883 aserciones por motor, sin fallos |
| Rutas con y sin caché | 487 en ambos modos, cero diferencias con la candidata, 7 pruebas y 171 aserciones por modo. Caché temporal retirada |
| Vite | Cliente y SSR compilados. El acceso sintético devuelve 200 con HTML |
| Composer | Validación y plataforma sin desarrollo correctas. Sin avisos de vulnerabilidad en los bloqueos. Cinco paquetes abandonados solo en desarrollo, auditoría completa con salida 1 |
| npm | Árbol válido. Un aviso bajo en react-draft-wysiwyg tanto completo como sin desarrollo. Sin avisos moderados, altos o críticos |

Mantener el seguimiento del editor y del suministro de SheetJS indicado en [dependencias](../secure-crm-dependencies/informe.md). Una compilación correcta no valida la ejecución de cada página.

El [inventario](rutas.tsv) compara métodos y URI con la referencia de 486 rutas. Se añade PUT products.update. Se diferencian companies.select-form y user-companies.signature.delete. Revisados los accesos autorizados de products.show y crm-opportunities.show. El detalle de restricciones dentro de los métodos requiere las pruebas de dominio.

Por reflexión quedan **66 acciones sin resolver**, todas heredadas, frente a 67 iniciales. Falta una clase (MarketingController) y 65 métodos públicos. Se recuperó crm-opportunities.show. La existencia de una ruta no demuestra que la interfaz la utilice. Clasificar las filas class y method por uso real antes de decidir su reparación o retirada. Mantener sin habilitar marketing-campaigns.show según lo acordado.

Una segunda ejecución SQLite instrumentada con RequestHandled registró 456 peticiones. Se agruparon por conjunto de métodos registrado y URI de ruta, incluyendo parámetros sin sustituir. [Resumen por controlador](controladores.md).

- 134 de 487 rutas observadas (27,5 %). 73 con algún 2xx, 56 con redirección sin 2xx y cinco solo con errores (categories.edit, categories.move, product-patterns.status, products.edit y verification.verify). Revisar los casos positivos además de las denegaciones.
- 353 sin petición en esa ejecución, incluidas las 66 sin acción y 287 con acción resuelta. No es cobertura de líneas ni una medición de todas las pruebas de navegador. Las excepciones simuladas también cuentan.

## Evidencias por dominio y límites

Cada fila remite al cambio OpenSpec correspondiente. Las decisiones conservadas no se reclasifican como regresiones.

| Área | Evidencia previa | Pendiente o límite |
|---|---|---|
| Acceso y roles | [9.3.1](../verify-crm-access/tasks.md) | Repetir con sesiones reales de ensayo, CSRF y bloqueo de cinco fallos |
| Empresa activa | [9.3.2](../verify-company-sessions/tasks.md) | Extender revisión de acceso directo a los controladores pendientes. La pérdida de acceso exige salir de la sesión |
| Clientes, proveedores y contactos | [9.3.3](../verify-commercial-relations/tasks.md) | Persisten diferencias de permisos en altas de proveedores |
| Productos y categorías | [9.3.4](../verify-product-catalog/tasks.md) | Centro de coste y patrón deshabilitados. Política de catálogo público pendiente de definición |
| Documentos | [9.3.5](../verify-document-gallery/tasks.md) | Verificar enlaces y almacenamiento persistente en ensayo, incluso con Super Admin |
| Marketing | [9.3.6](../verify-marketing-campaigns/tasks.md) | Permisos auxiliares actuales. Brevo no revalida el consentimiento retirado tras el alta. Revisar antes de sincronizar datos reales |
| Agendas | [9.3.7](../verify-schedule-calendar/tasks.md) | Probar con proveedor de ensayo los permisos de edición y el aviso por colisiones de ID |
| WordPress | [9.3.8](../verify-external-forms/tasks.md) | Empresa 1 y vínculos únicos. Felipao conserva validación desigual del correo |
| Leads y oportunidades | [9.3.9](../verify-crm-sales/tasks.md) | Exportación sin el permiso específico del listado. Revisar columnas sin respaldo en el esquema |

## Navegador y renderizado

Once pantallas, español e inglés, Chrome local a 1440 × 900 y 390 × 844. Se reprodujeron respuestas HTML del kernel con activos locales, reloj fijo y peticiones auxiliares simuladas. El móvil es una ventana redimensionada. Se bloquearon recursos externos. No se ensayaron proveedores reales. Tras una interrupción del servidor se descartó la serie HTTP. También se descartaron capturas con Ziggy sin inicializar y se reinició BladeRouteGenerator::$generated en cada caso de PHPUnit para reproducir solicitudes independientes.

- **Escritorio**. Las 22 parejas coinciden píxel a píxel. Esta muestra reducida no cierra las diferencias históricas de panel, contactos y usuarios de [la revisión anterior](../verify-crm-release/informe.md).
- **Móvil**. En cada pasada difieren 14 de 22 parejas, dentro de los primeros 114 píxeles verticales. Se esperaron 300 y 1.500 ms tras redimensionar. En cada versión 15 de 22 PNG cambiaron de hash entre pasadas. No se puede atribuir toda la variación a Laravel. [Detalle](visual.tsv) con prefijo de idioma y serie 94 inicial o 95 repetida. Límites inclusivos. En [contactos 11](contactos-11.png) y [contactos 13](contactos-13.png) se ven claves sin traducir, texto recortado y un mensaje de validación como cabecera en inglés. Repetir cargando directamente en móvil y con datos representativos.
- **Historial**. En ambas versiones, enlace visible de contactos al panel, atrás a contactos y adelante al panel, sin recargar el documento ni errores de página. Respuestas Inertia reproducidas a partir de las propiedades capturadas.
- **SSR**. El acceso reutilizó el primer nodo al hidratar en ambas versiones. En el panel, /render respondió 200 sin JSON válido en las dos. En Laravel 11 falta @inertiajs/inertia. En Laravel 13 bootstrap.bundle.min.js accede a document en Node. Revisar la importación de resources/js/Pages/Admin/Partials/Sidebar.jsx y probar el panel con contenido SSR, hidratación e interacción antes de aceptar. El éxito del cliente por sí solo no cubre este caso.

## Tiempos y consultas

[Mediciones](mediciones.tsv) del kernel, sin red ni SSR. Misma SQLite sintética, Super Admin, una empresa activa y seis módulos en sesión. Fecha fija 15 de diciembre de 2026. Correo y cola simulados. Cada versión devolvió 77 respuestas 200. Iteración 0 de cada idioma para captura y calentamiento. Mediana de cinco solicitudes posteriores en español, desde la llamada GET hasta recibir la respuesta, sin preparar el usuario dentro del intervalo.

Pantalla | SQL 11 | ms 11 | SQL 13 | ms 13
---|---:|---:|---:|---:
login | 0 | 12.99 | 0 | 22.65
panel | 5 | 30.38 | 6 | 30.7
contacts | 11 | 45.19 | 12 | 49.25
users | 12 | 52.2 | 13 | 45.35
products | 8 | 50.06 | 9 | 41.07
gallery | 6 | 36.39 | 7 | 40.72
lists | 8 | 42.83 | 9 | 50.35
leads | 10 | 42.74 | 11 | 56.62
sales | 8 | 39.92 | 9 | 39.5
campaigns | 7 | 39.45 | 8 | 36.75
agenda | 7 | 43.69 | 8 | 46.87

En las diez pantallas autenticadas se observa una consulta adicional. En el panel la traza añade companies antes de preferencias, imágenes y permisos, coherente con la revalidación de la empresa activa. Conservar ese control. El mayor incremento absoluto en esta serie corresponde a leads (+13,88 ms). Repetir con datos de volumen comparable en MySQL y mediciones alternadas de mediana y percentil 95 antes de concluir sobre rendimiento. Cinco muestras locales no establecen capacidad de producción.

## Orden de cierre

1. Resolver el panel SSR en un cambio independiente y repetir las pruebas de renderizado e hidratación. Estabilizar la comparación móvil y revisar las diferencias históricas con las mismas fichas, idiomas y permisos.
2. Priorizar en el inventario escrituras, exportaciones y accesos entre empresas. Contrastar las acciones ausentes con los flujos utilizados. Completar pruebas positivas, negativas, CSRF, trabajos y reintentos controlados. Documentar la aceptación explícita de los riesgos restantes.
3. En preproducción autorizada, aplicar el [procedimiento de entrega y reversión](../verify-crm-release/informe.md) en un directorio nuevo. Verificar PHP web y CLI, extensiones, instalación desde ambos bloqueos, compilación cliente y SSR, cachés, trabajadores y almacenamiento. Git no incluye vendor, public/build ni bootstrap/ssr.
4. Ensayar el cambio atómico y la vuelta a la entrega anterior con copia restaurable. Ante fallo de acceso, aislamiento, escritura o activos, detener la prueba, restaurar la entrega y reiniciar procesos, verificando integridad. El arranque local previo de Laravel 11 no acredita esta maniobra en infraestructura. Mantener abierta la especificación principal hasta cerrar la aceptación.

## Estado de OpenSpec

Los 21 cambios pasan `openspec validate --changes --strict`. Al ejecutar `openspec validate --all --strict` fallan 25 especificaciones preexistentes. El [diagnóstico](validacion.txt) incluye propósitos provisionales y requisitos insuficientemente definidos. Corregirlos contra las reglas de negocio y repetir la validación global antes de archivar. Esta auditoría conserva los contratos originales.
