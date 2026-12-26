## ADDED Requirements
### Requirement: Maestros de geografía y unidades
El CRM SHALL conservar los catálogos globales y sus permisos actuales.
#### Scenario: Flujo autorizado
- **WHEN** se crea y edita una entrada válida
- **THEN** el registro aparece en listado y exportación tras cambiar de empresa y conserva sus datos y vínculos.
#### Scenario: Acceso denegado
- **WHEN** falta el permiso o un módulo requerido
- **THEN** no se persisten cambios.
#### Scenario: Estado y baja
- **WHEN** se alterna el estado y se elimina el registro
- **THEN** se aplica baja lógica y el cambio posterior de estado devuelve 404.
#### Scenario: Validación
- **WHEN** falta un nombre obligatorio o el símbolo supera cuatro caracteres
- **THEN** se comunica el error y se conservan los datos.
#### Scenario: Caché por padre
- **WHEN** se exportan provincias de dos países o localidades de dos provincias con iguales filtros
- **THEN** cada respuesta refleja solo su padre y filtros.
#### Scenario: Padre válido
- **WHEN** se crea una provincia o localidad
- **THEN** se admite un padre inactivo existente y se rechaza un padre ausente o eliminado.
#### Scenario: Nombres duplicados
- **WHEN** el slug de un nombre coincide con otro al crear o editar
- **THEN** se devuelve error en name dentro del mismo ámbito, admitiendo el propio registro y homónimos de otros padres.
#### Scenario: Símbolo opcional
- **WHEN** se omite o vacía el símbolo de unidad
- **THEN** se guarda cadena vacía salvo en edición con campo omitido, que mantiene el valor anterior.
