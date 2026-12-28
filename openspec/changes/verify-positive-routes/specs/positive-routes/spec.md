## ADDED Requirements

### Requirement: Recorridos locales con permisos
La regresión SHALL cubrir accesos autorizados y denegados en la empresa activa sin modificar registros ajenos.

#### Scenario: Edición y traslado de categoría
- **WHEN** se abre una categoría y se mueve bajo un padre local con el permiso de actualización
- **THEN** se devuelve el formulario de edición y se recalculan posición, ruta y profundidad de la rama sin modificar la homónima externa

#### Scenario: Edición de producto y estado de patrón
- **WHEN** se abre el producto local y se desactiva y reactiva su patrón con permisos ordinarios
- **THEN** la ficha solo ofrece patrones locales activos y cada cambio persiste sin afectar a la otra empresa

### Requirement: Verificación observable de correo
La regresión SHALL registrar el resultado de la verificación y comprobar la caducidad sin comunicaciones reales.

#### Scenario: Enlace válido
- **WHEN** se utiliza el enlace vigente del usuario autenticado
- **THEN** se registra la redirección al panel, se verifica el correo y se emite Verified una vez para el usuario

#### Scenario: Enlace inválido o caducado
- **WHEN** el enlace contiene un hash de correo incorrecto o ha caducado
- **THEN** se devuelve 403 sin verificar la cuenta ni emitir Verified
