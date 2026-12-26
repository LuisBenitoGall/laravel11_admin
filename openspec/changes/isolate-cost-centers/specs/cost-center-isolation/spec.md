## ADDED Requirements
### Requirement: Centros de la empresa activa
El panel SHALL limitar los centros de coste a la empresa activa, también para Super Admin.
#### Scenario: Consulta y exportación
- **WHEN** se listan o exportan centros y se cambia de empresa activa
- **THEN** cada respuesta y su caché contienen solo centros de la empresa seleccionada.
#### Scenario: Acceso directo
- **WHEN** se intenta abrir, modificar, cambiar el estado o borrar un centro ajeno
- **THEN** se deniega el acceso sin modificar el centro y se exige cambiar de empresa para acceder.
#### Scenario: Alta
- **WHEN** se solicita el formulario de otra empresa o se altera la empresa en el envío
- **THEN** no se exponen datos ni se crean centros en otra empresa.
#### Scenario: Asignación en formularios
- **WHEN** se vincula un centro ajeno o eliminado desde un usuario o una cuenta CRM
- **THEN** se rechaza la petición antes de guardar y se conservan los vínculos anteriores.
#### Scenario: Asignación local
- **WHEN** el usuario autorizado guarda un centro existente de la empresa activa
- **THEN** se conserva la asignación y no se alteran los vínculos de otras empresas.
#### Scenario: Rutas sin identificador
- **WHEN** se abre el alta o se exporta sin empresa explícita
- **THEN** la ruta de listado no intercepta esas peticiones y se utiliza la empresa activa.
#### Scenario: Filtros de contactos
- **WHEN** se recibe una referencia ajena en el filtro de centros de coste
- **THEN** no se expone el nombre del centro ni se resuelven vínculos inconsistentes con otra empresa.
