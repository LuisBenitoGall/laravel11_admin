## ADDED Requirements

### Requirement: Evidencia reproducible
Cada medición SHALL identificar la referencia, el entorno y su resultado.

#### Scenario: Prueba bloqueada
- **WHEN** falta un requisito de ejecución
- **THEN** se identifica el bloqueo sin atribuir un fallo al flujo ni marcarlo como aprobado

### Requirement: Contexto por petición
El middleware SHALL reflejar la empresa de la sesión actual.

#### Scenario: Cambio y cierre de sesión
- **WHEN** se procesan sesiones de empresa A, empresa B y una sin empresa
- **THEN** el contexto observado es A, B y finalmente nulo

### Requirement: Aislamiento de documentos sin excepción por rol
La línea base SHALL evaluar la restricción de empresa activa de document-gallery-multi-company también para Super Admin, según decisión del responsable del CRM.

#### Scenario: Documento de la segunda empresa
- **WHEN** un Super Admin de A y B intenta acceder desde A a un documento de B
- **THEN** el sistema debe denegar el acceso con 403 o 404, sin mostrar datos ni realizar cambios, hasta que el usuario seleccione B

#### Scenario: Acceso tras seleccionar la empresa titular
- **WHEN** el usuario autorizado selecciona B y vuelve a solicitar el documento de B
- **THEN** el sistema permite la consulta conforme a sus permisos
