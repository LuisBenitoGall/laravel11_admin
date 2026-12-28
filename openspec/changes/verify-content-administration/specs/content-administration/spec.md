## ADDED Requirements
### Requirement: Administración de contenidos
El CRM SHALL conservar el catálogo global, sus permisos y la ayuda por idioma.
#### Scenario: Acceso
- **WHEN** se consulta el panel o se modifican contenidos
- **THEN** se exige el módulo settings y el permiso específico, sin cambios ante denegación.
#### Scenario: Ciclo de vida
- **WHEN** un usuario autorizado crea, edita, activa o elimina contenido
- **THEN** se respetan el código normalizado, los autores, las traducciones, la baja lógica y la invalidación de caché.
#### Scenario: Ayuda
- **WHEN** una sesión autenticada solicita ayuda por código
- **THEN** se devuelven título y extracto del idioma de sesión con respaldo en el primer valor disponible.
#### Scenario: Ayuda global
- **WHEN** se consulta la ayuda autenticada
- **THEN** se usan solo contenidos activos sin filtrar fechas, con 404 ante ausencia de archivo, catálogo vacío o código ausente y 500 para JSON dañado.
#### Scenario: Traducciones
- **WHEN** se edita un contenido existente
- **THEN** se leen mapas nativos y cadenas PHP históricas, se guardan mapas JSON con reemplazo completo y se desactiva si se omite estado, sin migración masiva.
#### Scenario: Validación
- **WHEN** el nombre genera un código o slug ya reservado incluso tras baja, el tipo no está en 0 a 255 o las fechas son inválidas
- **THEN** se rechaza la petición sin alterar datos ni archivos.
#### Scenario: Exportación
- **WHEN** se solicita contents.filtered-data
- **THEN** se respetan el permiso contents.index, settings y los filtros del listado sin caché obsoleta.
#### Scenario: Fallo al publicar
- **WHEN** no se puede sustituir el archivo
- **THEN** se revierte la escritura SQL y se conserva el catálogo anterior.
