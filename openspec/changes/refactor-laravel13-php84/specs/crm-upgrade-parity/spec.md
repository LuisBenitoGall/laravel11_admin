## ADDED Requirements

### Requirement: Entorno de comparación aislado
El proceso de verificación SHALL usar exclusivamente datos sintéticos, almacenamiento desechable y destinos controlados.

#### Scenario: Configuración no verificada
- **WHEN** la conexión efectiva, la URL E2E o un servicio con efectos externos no pueden confirmarse como aislados
- **THEN** se bloquean las operaciones afectadas y se registra qué falta comprobar

### Requirement: Aislamiento y autorización
El CRM SHALL conservar el alcance de empresa, permisos, políticas y disponibilidad de módulos en cada petición.

#### Scenario: Cambio de empresa
- **WHEN** un usuario autorizado cambia de A a B
- **THEN** el menú, listados, descargas y acciones reflejan B sin exponer registros exclusivos de A

#### Scenario: Acceso directo restringido
- **WHEN** un usuario sin permiso, sin módulo o sin acceso a la empresa solicita directamente una ruta protegida
- **THEN** se mantiene la denegación prevista sin revelar datos ni producir escrituras

### Requirement: Paridad de navegación y presentación
El CRM SHALL mantener la presentación, traducciones y comportamiento de cada flujo inventariado tanto en la carga inicial como en navegación Inertia.

#### Scenario: Formulario con errores y retorno al listado
- **WHEN** el usuario filtra un listado, abre un formulario, envía datos inválidos, corrige y vuelve al listado
- **THEN** errores, mensajes, valores, filtros, paginación e historial coinciden con la referencia en el mismo idioma y tamaño de ventana

#### Scenario: Carga inicial y navegación interna
- **WHEN** se abre la misma página por URL y desde el menú con el mismo contexto
- **THEN** la vista, el menú y las propiedades compartidas coinciden con sus referencias respectivas sin errores de hidratación ni diferencias visuales inexplicadas

### Requirement: Paridad de datos e integraciones
El CRM SHALL preservar las reglas de identidad, validación, persistencia y efectos de los procesos de negocio.

#### Scenario: Importación repetida
- **WHEN** se importa dos veces el mismo conjunto de contactos con duplicados y conflictos de identidad
- **THEN** los registros creados, actualizados y rechazados y sus asociaciones por empresa coinciden con la referencia tras cada ejecución

#### Scenario: Integración simulada
- **WHEN** se reproduce un envío a Brevo o una sincronización de calendario con éxito y con fallo simulado
- **THEN** las solicitudes, trabajos, reintentos y estados locales coinciden con la referencia sin contactar servicios reales

### Requirement: Verificación antes de avanzar
El equipo SHALL vincular los flujos a evidencias reproducibles y conservar un punto de reversión por etapa.

#### Scenario: Diferencia pendiente o prueba omitida
- **WHEN** se detecta una regresión, falta evidencia de un flujo o no se puede reproducir un resultado
- **THEN** la etapa queda pendiente, se documenta el motivo y no se sustituye la referencia para ocultar la diferencia

#### Scenario: Ensayo de reversión
- **WHEN** se reconstruye el último punto aceptado con sus dependencias y datos sintéticos
- **THEN** las comprobaciones de acceso, aislamiento y flujos críticos reproducen los resultados registrados
