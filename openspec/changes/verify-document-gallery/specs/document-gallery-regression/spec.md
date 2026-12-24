## ADDED Requirements

### Requirement: Galería privada del panel
La galería SHALL preservar la empresa activa, los permisos y el contenido de archivos en Laravel 13.

#### Scenario: Consulta y permisos
- **WHEN** se filtra, ordena y pagina el listado
- **THEN** solo aparecen coincidencias de la empresa activa y se deniegan operaciones sin permiso.

#### Scenario: Subida y variantes
- **WHEN** se envían archivos válidos o entradas inválidas
- **THEN** la empresa procede de sesión, solo las imágenes generan variantes y los lotes rechazados no escriben datos.

#### Scenario: Entrega de archivos
- **WHEN** se consulta la vista previa, miniatura o descarga
- **THEN** se respeta el tipo de entrega y se impide obtener archivos ausentes o ajenos.

#### Scenario: Edición y baja
- **WHEN** se modifican metadatos o imágenes o se elimina un documento
- **THEN** se validan los cambios, se regeneran las variantes de la imagen editada y la baja lógica impide nuevas descargas.

#### Scenario: Consistencia de la ficha
- **WHEN** se consulta la ficha o se recorta o redimensiona la imagen
- **THEN** el enlace de vista previa contiene un único origen y se mantienen las dimensiones y bytes reales del original editado.
