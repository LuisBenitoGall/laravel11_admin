## ADDED Requirements
### Requirement: Contratos de rutas
El inventario SHALL identificar destinos no disponibles y distinguir cobertura de autenticación y cobertura funcional.
#### Scenario: Inventario de controladores
- **WHEN** se registra una nueva acción no disponible
- **THEN** la prueba identifica la ruta sin invocar el controlador.
#### Scenario: Administración sin sesión
- **WHEN** un invitado solicita una ruta administrativa protegida de la muestra
- **THEN** la petición se rechaza antes de ejecutar la operación.
#### Scenario: Edición de centros de coste
- **WHEN** un administrador de la empresa activa consulta y actualiza un centro propio
- **THEN** el permiso correspondiente permite guardar y los datos inválidos o la falta de permiso impiden cambios.
#### Scenario: Servicios auxiliares
- **WHEN** se solicitan ubicaciones, idioma, verificación pendiente, salud y cookies o servicios protegidos sin sesión
- **THEN** se respetan los filtros, el estado de sesión y los contratos de acceso según cada ruta.
