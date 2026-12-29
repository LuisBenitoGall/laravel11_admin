# 12.4 · Integraciones y resiliencia

Base 565e81f2 de refactor_laravel13. Laravel 13.49.0, PHP 8.4.27, PHPUnit 12.5.37 e Inertia Laravel 2.0.28. Se añaden cinco pruebas a las 454 de 12.3. Sin cambios de aplicación, infraestructura, dependencias o datos compartidos.

## Reproducción

Usar una copia privada sin archivos de entorno ni configuración cacheada. Se compararon 939 archivos antes de añadir las pruebas. Configurar testing, URL local, clave efímera, discos privados, correo y caché en memoria, cola predeterminada síncrona y red exterior bloqueada. Confirmar la conexión efectiva antes de PHPUnit. Ejecutar por separado con SQLite en memoria y MySQL 8.4.3 recién inicializado en loopback, con directorio, puerto, usuario y base exclusivos. Cerrar el proceso propio al finalizar. Nunca ejecutar contra una conexión de trabajo.

Ejecutar php vendor/bin/phpunit --do-not-cache-result y para aislar los cinco casos añadir --filter 'test_variant_job|test_job_reconciles|test_terminal_failure|test_strict_login_denies|test_expired_google_authorization'. Las pruebas ejercitan servicios internos y no otorgan permisos a usuarios reales. No se arrancaron consumidores, cron ni servicios de terceros.

## Evidencia nueva en ambos motores

| Prueba | Entrada y ejecución | Resultado y control |
| --- | --- | --- |
| DocumentGalleryTest::test_variant_job_recovers_after_interruption_without_duplicate_files | Trabajo interno para A en disco simulado. Falta el archivo y después se entrega un JPEG inválido. Con original 800 × 400 se interrumpe la segunda ruta de salida. | Las dos primeras llamadas terminan sin variantes. La primera entrega de la cola privada deja un registro y propaga el error. La prueba libera el trabajo y procesa la segunda entrega. Cola vacía. Tras otra ejecución directa quedan el original intacto y tres archivos decodificables de 200 × 100, 480 × 240 y 800 × 400, con color, ruta, empresa y registro único comprobados. |
| BrevoMarketingListExportTest::test_job_reconciles_members_after_partial_failure_and_replay | Lista de A, un usuario activo y una pertenencia remota obsoleta. Tres ejecuciones directas con estado remoto simulado. Primera retirada con 503. | partial, ok, ok. Nueve GET y cinco POST, tres altas con actualización habilitada y dos intentos de retirada. Un vínculo local y una dirección remota final. La repetición vuelve a enviar el alta. El simulador modela unicidad por correo. |
| BrevoMarketingListExportTest::test_terminal_failure_only_marks_pending_sync_and_preserves_a_later_success | Dos avisos directos a failed sobre una lista de A. | De pending a error. Un fallo tardío conserva ok y el error vacío tras un éxito posterior. Cero llamadas HTTP. |
| AuthenticationTest::test_strict_login_denies_low_score_and_service_unavailability | Visitante con credenciales sintéticas correctas. Dos respuestas simuladas, puntuación 0,1 frente a 0,5 y HTTP 503. | Dos rechazos de validación sin autenticación ni segundo factor pendiente. No cubre una desconexión de transporte. |
| ScheduleCalendarTest::test_expired_google_authorization_recovers_after_outage_and_reuses_renewal | Cuenta del actor y otra de un miembro. Autorización vencida, renovación 503 y segundo intento correcto. | Dos POST simulados. El fallo conserva la autorización previa. La tercera consulta reutiliza la renovación y la otra cuenta permanece igual. |

## Resto de la matriz de 12.1

- Acceso, correo y sesión. AdminAccessTest cubre código erróneo, correcto y caducado. RemainingWriteRoutesTest comprueba el límite de reenvío. EmailVerificationTest, UsersCreateSendPasswordTest y PasswordResetTest prueban enlaces y notificaciones simuladas. Se conserva la [verificación web de 12.2](../verify-access-acceptance/informe.md) para sesión y CSRF. No se repitió Chromium en esta fase ni se ensayó el desafío estricto en navegador.
- Google. ScheduleCalendarTest cubre desconexión, permisos de agenda, 404, fallo de lectura, colisión y retorno OAuth. BrevoMarketingListExportTest cubre seis fallos de lectura, incluida la segunda página tras 500 entradas. MarketingCampaignTest y DocumentGalleryTest comprueban también despacho y acceso por empresa.
- WordPress. WpExternalFormsTest::test_retry_after_a_failed_subscription_keeps_prior_records comprueba que la repetición conserva los registros anteriores. Se mantienen los casos de reversión ante fallo tardío.
- Importación. CrmContactsImportIdentityGateTest y CrmContactsImportAccountDedupeTest ejercitan XLSX sintético, identidad y reutilización de cuenta. Sigue faltando el XLS original. Las comprobaciones de datos filtrados no acreditan reapertura de cada CSV, Excel y PDF generado en el navegador.
- Contenidos. ContentAdministrationTest verifica traducciones, baja y conservación de archivo y base ante fallo de publicación. CompanySessionTest comprueba módulos y ajustes al cambiar de empresa. No se probó publicación concurrente.
- Operación. routes/console.php mantiene auth:clear-resets, session:prune y user:expiration cada minuto. No se ejecutaron. Falta confirmar qué importadores y promociones se usan. Construcción desde bloqueos, editor, SheetJS, SSR y comparaciones visuales quedan para la revisión de construcción y aceptación final. No se instalaron paquetes.

## Riesgos antes de operar

1. SyncMarketingListToBrevo captura excepciones de handle y no las propaga. Un resultado parcial no garantiza reintento automático. La simulación repite el trabajo explícitamente. También sigue pendiente el consentimiento retirado tras el alta. No autorizar sincronizaciones reales.
2. El timeout del trabajo va de 300 a 3600 segundos. config/queue.php usa retry_after de 90 segundos por defecto para base de datos y Redis. Si se usan esos valores una segunda entrega podría solaparse con la primera. Verificar conexión, reserva y límites efectivos del trabajador antes del despliegue. No se consultó producción.
3. Los originales ausentes o ilegibles terminan sin lanzar excepción. La recuperación probada requiere volver a entregar el trabajo una vez disponible el archivo. No acredita reinicio del trabajador, contención simultánea, restauración de infraestructura ni tiempo de recuperación.

## Resultado de la regresión

| Motor | Pruebas aprobadas | Omitidas | Aserciones |
| --- | ---: | ---: | ---: |
| MySQL | 459 | 0 | 7085 |
| SQLite en memoria | 458 | 1 | 7065 |

Respecto a 12.3 se suman cinco pruebas y 59 aserciones por motor. La única omisión es ContactDataTest::test_historical_notes_without_company_are_visible_but_read_only por nulabilidad de la migración en SQLite. Pasó en MySQL. Se verificó el cierre de la instancia desechable y la coincidencia de los cuatro archivos de pruebas con los ejecutados. Sin llamadas reales a proveedores. La aceptación se limita a estas simulaciones.
