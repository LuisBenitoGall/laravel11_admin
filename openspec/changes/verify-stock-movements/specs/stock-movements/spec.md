## ADDED Requirements
### Requirement: Catálogo global de movimientos
El CRM SHALL conservar los tipos compartidos y su control de acceso sin modificar los productos.
#### Scenario: Acceso denegado
- **WHEN** falta el módulo stocks o el permiso de una ruta
- **THEN** se deniega el acceso sin modificar el catálogo.
#### Scenario: Consulta compartida
- **WHEN** se cambia de empresa con acceso al módulo
- **THEN** el listado y los filtros muestran el mismo catálogo.
#### Scenario: Estado y baja
- **WHEN** se cambia el estado y se elimina un tipo autorizado
- **THEN** se conserva la baja lógica sin modificar productos de ninguna empresa.
### Requirement: Edición y persistencia del tipo
El CRM SHALL generar el slug desde el nombre en altas y al renombrar, guardar el estado del alta y mantener el signo no editable.
#### Scenario: Alta
- **WHEN** se prepara un tipo nuevo
- **THEN** se omite basic, se deriva el slug del nombre y se respeta el estado sin modificar consumo interno ni límite.
#### Scenario: Reemplazo completo
- **WHEN** se edita un tipo y se omiten estado o explicaciones
- **THEN** se desactiva el tipo y se reemplazan las explicaciones, conservando el signo y campos ajenos al formulario.
#### Scenario: Siglas
- **WHEN** se comprueban siglas normalizadas en mayúsculas
- **THEN** se rechazan duplicados, el alta incluye las bajas y la edición excluye las bajas y el propio registro.
