# Fase 11.5 — Sincronización de miembros con Brevo

Base 4b88f2e0 de refactor_laravel13. Sin cambios en maestro global, permisos de miembros, imágenes o exportación, interfaz ni esquema.

## Decisiones y límites

El alta local comprueba canReceiveMarketingEmails. Por decisión expresa se conserva la exportación de miembros y usuarios activos con correo aunque accept_emails se haya retirado después. El contacto puede permanecer en la lista remota o volver a incorporarse. Esta fase no resuelve la retirada del consentimiento. La prueba de caracterización no acredita que el contacto pueda recibir comunicaciones. No se conectó con Brevo ni se enviaron correos.

Ante un fallo de transporte, respuesta HTTP no exitosa, ausencia de colección válida o estructura de contacto ilegible, el servicio descarta las páginas acumuladas y guarda error con etapa fetch sin copia del cuerpo remoto. Mantiene brevo_synced_at y los vínculos locales. La lista remota puede haberse preparado antes de esta lectura. La garantía cubre las escrituras de miembros después del fallo. Una colección vacía válida sigue permitiendo altas. Los contactos sin correo se siguen omitiendo. No se modifica la gestión de errores posteriores durante altas o retiradas.

## Evidencia

Copia aislada de laravel11_admin con PHP 8.4, configuración de pruebas verificada, datos sintéticos, red externa bloqueada y HTTP simulado. Para reproducir la selección en ese entorno ejecutar vendor/bin/phpunit --do-not-cache-result --filter "BrevoMarketingListExportTest|MarketingCampaignTest|MarketingListsIndexCreatedAtTest".

- BrevoMarketingListExportTest::test_failed_read_stops_all_member_writes reproduce seis fallos. Antes del cambio se registraron POST simulados en los seis, incluidos dos después de fallar la segunda página. Ahora solo hay GET, la lista registra error y se conservan fecha y vínculo.
- test_current_sync_still_includes_a_member_after_consent_is_withdrawn comprueba la retirada tras el alta. MarketingCampaignTest cubre el veto de admisión. Las pruebas previas de altas y bajas comprueban lecturas correctas. Se ajustó la simulación de lista vacía para admitir parámetros de paginación.
- SQLite en memoria, selección de marketing con 33 pruebas y 277 aserciones. Suite completa con 445 superadas de 446 y 6407 aserciones. Omisión conocida de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Sintaxis PHP, coincidencia de los dos archivos con la copia ensayada y git diff --check correctos. OpenSpec estricto con 73 elementos válidos. Sin compilación ni prueba de navegador.
- MySQL 8.4 desechable, selección de marketing con 33 pruebas y 277 aserciones correctas, cierre verificado. Inventario de 488 rutas idéntico a 11.4.
