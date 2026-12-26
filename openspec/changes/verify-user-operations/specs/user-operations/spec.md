## ADDED Requirements
### Requirement: Consultas y preferencias de usuario
El CRM SHALL distinguir el maestro global de los datos personales y de empresa.
#### Scenario: Consultas
- **WHEN** se consulta el listado o exportación de usuarios
- **THEN** se aplica la empresa activa y se conserva la búsqueda global para vinculación CRM.
#### Scenario: Contactos y categorías
- **WHEN** se consultan contactos comerciales o categorías
- **THEN** se respeta el ámbito de la empresa activa.
#### Scenario: Preferencias
- **WHEN** se guardan columnas o favoritos
- **THEN** se usa el usuario autenticado y los favoritos pertenecen a la empresa activa.
#### Scenario: Firma
- **WHEN** se intenta borrar una firma con users.edit
- **THEN** solo el titular puede eliminar su archivo y su referencia.
### Requirement: Operaciones personales
El CRM SHALL conservar los permisos actuales y aplicar las restricciones personales y locales acordadas.
#### Scenario: Contraseña
- **WHEN** se envía una contraseña confirmada con users.edit
- **THEN** solo el titular puede modificarla y se conserva la validación de longitud.
#### Scenario: Estado
- **WHEN** se alterna el estado con users.edit
- **THEN** se exige pertenencia vigente a la empresa activa incluso para Super Admin.
#### Scenario: Favoritos
- **WHEN** se solicita la baja por GET
- **THEN** se exige propietario autenticado y empresa activa.
#### Scenario: Galería
- **WHEN** se sube, destaca o borra una imagen de usuario
- **THEN** se conserva el maestro global y el destacado se limita al usuario de la imagen.
#### Scenario: Baja
- **WHEN** se da de baja un usuario local no compartido con users.destroy
- **THEN** se conserva la baja lógica del usuario y sus contactos asociados.
#### Scenario: Vista rápida
- **WHEN** se envía otra empresa en la consulta
- **THEN** el contacto CRM y las categorías se resuelven en la empresa activa y se conservan las empresas vinculadas globales.
#### Scenario: Imágenes homónimas
- **WHEN** se suben dos imágenes con el mismo nombre
- **THEN** tienen nombres únicos y se puede eliminar una sin afectar a la otra.
