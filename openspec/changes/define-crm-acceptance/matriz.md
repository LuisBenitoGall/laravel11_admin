# Escenarios y criterios de aceptación

Cada número corresponde al área de [rutas.tsv](rutas.tsv) y [escenarios.tsv](escenarios.tsv). Los casos de [limitaciones.tsv](limitaciones.tsv) se mantienen aparte. Ninguna fila constituye una aprobación por sí sola.

## Protocolo común

En una copia privada y desechable preparar empresas A y B con nombres de registros coincidentes e identificadores distintos. Usar usuario ordinario con y sin permiso, miembro compartido, usuario sin vínculo, Super Admin y visitante. Para cada flujo aplicable comprobar entrada desde el panel y URL directa, falta de módulo, consulta vacía y con filas, filtros, ordenación, paginación, exportación y vuelta atrás. Comprobar formulario válido, inválido y repetido, redirección, mensajes, datos y ausencia de escrituras parciales.

Cambiar de A a B sin conservar filas, archivos ni permisos exclusivos de A. Repetir con identificador ajeno en URL y cuerpo. Se exige denegación sin filtración ni cambios incluso para Super Admin. En catálogos globales comprobar expresamente los datos que sí deben compartirse. Para cada decisión previa contrastar el contrato aprobado, registrar riesgos y no corregir divergencias de negocio sin revisarlas.

| Área | Flujo y comprobación exigida | Evidencia inicial o límite |
| --- | --- | --- |
| 01 | Acceso, registro, contraseña, verificación y salida. Cinco fallos por correo e IP bloquean un minuto. Comprobar desbloqueo, expiración, reenvío, sesión y CSRF con middleware real. | AuthenticationTest, EmailVerificationTest, RemainingWriteRoutesTest. La cookie por sí sola no acredita CSRF. |
| 02 | Panel, idioma, menú y preferencias. Confirmar navegación Inertia, recarga, atrás y adelante, permisos, columnas por usuario e hidratación SSR sin errores. | AdminAccessTest, AuxiliaryRouteCoverageTest y referencia 9.5.5. Repetir en navegador. |
| 03 | Empresa, cuentas, módulos y planes. Verificar alta atómica, precio, cancelación única, empresa activa, pérdida de vínculo y cierre sin selección automática. | CompanyAdministrationTest y CompanySessionTest. El permiso de listado también permite cambiar módulos ocultos. |
| 04 | Roles, permisos, módulos y funcionalidades. Impedir cambios de roles ajenos y universales sin autoridad. Verificar duplicados y recuperación administrativa. | AccessAdministrationTest. Renombrar módulo conserva el permiso anterior. |
| 05 | Usuarios, imágenes, notas, datos de contacto y favoritos. Proteger baja propia, Super Admin y otras empresas. Comprobar desvinculación local, maestro compartido, historial y archivos separados. | SharedUserDeletionTest, UserOperationsTest y ContactDataTest. Notas sin empresa en MySQL. |
| 06 | Clientes, proveedores y cuentas CRM. Revisar ficha maestra, pertenencia, titularidad, conversión, direcciones y permisos según operación. | CommercialRelationsTest y CrmAccountOperationsTest. Registrar las excepciones de companies.update y conversión. |
| 07 | Contactos, importación, identidad, oportunidades y leads. Comprobar deduplicación, vínculos locales, cuenta opcional, vista rápida y exportación filtrada. | CrmContactTest, CrmContactsImportIdentityGateTest, CrmContactsImportAccountDedupeTest, CustodyIntakeIdentityTest y CrmSalesTest. Falta plantilla XLS original. |
| 08 | Campañas, listas y miembros. Verificar permisos de lectura y edición, cuenta activa, altas parciales, recuento y exportación simulada. | MarketingCampaignTest y BrevoMarketingListExportTest. Sigue pendiente el consentimiento posterior al alta. |
| 09 | Seis formularios WordPress. Comprobar validaciones por origen, empresa 1, lista ausente, reenvío, unicidad de vínculo, mensaje por envío y reversión. | WpExternalFormsTest y WpNewsletterFormTest. Mantener la excepción de Felipao separada. |
| 10 | Agendas y eventos. Contrastar propietario, editor y lector, fechas, permisos y colisiones externas sin sobrescribir eventos ajenos. | ScheduleCalendarTest y ScheduleEventValidationTest. Simular Google. |
| 11 | Galería y documentos de producto. Verificar carga, rechazo de lote, metadatos, miniaturas, descarga, baja y caché 200/304 sin acceso cruzado. | DocumentGalleryTest, DocumentCompanyContextTest y RemainingReadRoutesTest. Comprobar reintentos y archivos residuales. |
| 12 | Categorías, productos, patrones y movimientos. Verificar árbol, ciclos, traducciones, referencia manual, estado, signo no editable y exportación actual. | CategoryOperationsTest, ProductCatalogTest y StockMovementTest. Destinos libres, operaciones masivas vacías y devolución interna deshabilitada. |
| 13 | Cuentas contables y bancarias, centros de coste, impuestos y divisas. Verificar titularidad local, campos omitidos, duplicados, estado y catálogos globales. | AccountingOperationsTest, BankAccountUpdateTest, CostCenterCoverageTest y FinancialCatalogTest. La baja de tipos contables sigue pendiente. |
| 14 | Geografía, unidades, contenidos y ayuda. Contrastar duplicados por padre, datos exportados, símbolos vacíos, publicación JSON, formatos históricos y recuperación ante fallo. | GeographyUnitTest, ApiTownTest y ContentAdministrationTest. Revisar concurrencia y fallo de confirmación tras publicar. |
| 15 | Nueve índices sin listado. Conservar autorización, módulo y aviso 501. | RemainingReadRoutesTest verifica el aviso. No acredita una consulta de negocio. |
| 16 | Áreas de negocio y centros de trabajo. Verificar alta, edición, estado, exportación, logotipo y baja según contexto. | Ver métodos concretos en escenarios.tsv. Separar test1.index. |
| 17 | Otras rutas heredadas sin controlador operativo. | Conservar el inventario por nombre. Exigir implementación y pruebas antes de reclasificar una ruta. |
