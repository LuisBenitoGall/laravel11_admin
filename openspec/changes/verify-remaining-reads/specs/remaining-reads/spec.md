## ADDED Requirements
### Requirement: Lecturas pendientes
El CRM SHALL conservar los permisos, el contexto activo y los contratos de las rutas de lectura.
#### Scenario: Panel y catálogos
- **WHEN** se consultan listados, altas y exportaciones con y sin los permisos requeridos
- **THEN** se comprueban las respuestas autorizadas y las denegaciones sin mezclar registros de otras empresas.
#### Scenario: CRM y archivos
- **WHEN** se consultan contactos nuevos, importación, plantilla, muestra o imágenes de producto
- **THEN** se verifica la empresa aplicable, los requisitos de acceso y la respuesta con almacenamiento aislado.
#### Scenario: Navegación
- **WHEN** el usuario consulta el menú secundario o la página de acceso denegado
- **THEN** se comprueban módulos, permisos y aviso de sesión.
#### Scenario: Funciones incompletas
- **WHEN** faltan clases o la autorización está deshabilitada
- **THEN** se documentan los obstáculos sin activar las funciones ni contar el fallo como disponibilidad.
#### Scenario: Imágenes de producto
- **WHEN** se consulta la galería de un producto local
- **THEN** se exige el módulo products activo y vinculado, module_products y products.show para usuarios ordinarios. Se conserva Super Admin solo dentro de la empresa activa. La respuesta incluye imágenes del producto y devuelve 304 para un ETag vigente.
#### Scenario: Alta de imagen en el mismo segundo
- **WHEN** la galería vacía y la primera imagen comparten marca temporal
- **THEN** el ETag anterior deja de ser válido y se entrega 200 con la nueva imagen antes de admitir 304.
