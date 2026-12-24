## 1. Aislamiento
- [x] 1.1 Aplicar la decisión de empresa activa en la galería.
- [x] 1.2 Probar usuarios ordinarios y Super Admin con SQLite.
- [x] 1.3 Crear laravel11_admin_testing en MySQL aislado y verificar las pruebas.
- [ ] 1.4 Revisar el resto de módulos por dominio, separando datos empresariales y compartidos.
- [x] 1.5 Comprobar la gestión interna de productos y conservar el catálogo público.

## Evidencia de la primera entrega

DocumentGalleryTest, DocumentCompanyContextTest y CompanyContextTest con PHP 8.4.27 y PHPUnit 11.5.52. En SQLite en memoria y MySQL 8.4.3 se superaron las mismas 10 pruebas con 49 aserciones y 8 avisos de obsolescencia de PHPUnit por ejecución. Se usaron dos empresas sintéticas y los identificadores reales de sus creadores. La referencia original permanece en crm-regression-baseline.

La comprobación incluyó consulta, edición, borrado, descarga, vista previa, miniatura y herramientas de imagen para Super Admin, así como lectura después de cambiar de empresa. Las pruebas ordinarias verifican además que las operaciones denegadas no alteran el registro.

Para repetir MySQL, usar una copia independiente sin configuración heredada y una instancia exclusiva en 127.0.0.1, puerto 33847, con datos en storage/framework/crm-mysql-testing. Se apagó tras las pruebas. Configurar credenciales efímeras al arrancar, restringir el usuario de pruebas a laravel11_admin_testing y comprobar el directorio efectivo y la conexión antes de usar RefreshDatabase. Nunca apuntar al servidor habitual.

Revisar a continuación ProductPolicy, que también contiene una excepción de Super Admin. Evaluar las demás políticas y consultas directas por separado. La detección de company_id en 34 archivos de modelos no demuestra que todos representen la empresa activa.
