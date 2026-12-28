## ADDED Requirements

### Requirement: Equivalencia de signos
El catálogo SHALL almacenar s como +, r como - y x como T sin reescribir históricos.

#### Scenario: Alta y lectura
- **WHEN** se envía un código admitido por el formulario
- **THEN** se guarda su signo y se muestra la etiqueta traducida en listado, exportación y edición

#### Scenario: Devolución interna
- **WHEN** se abre el formulario o se fuerza el valor y
- **THEN** la opción permanece visible e inhabilitada y el servidor rechaza la petición sin guardar

#### Scenario: Edición
- **WHEN** se intenta cambiar el signo de un tipo existente
- **THEN** se conserva el signo original

### Requirement: Consulta coherente
El listado y la exportación SHALL compartir filtros y mostrar datos actuales.

#### Scenario: Filtro de signo
- **WHEN** se consulta por signo, código o parte de la etiqueta traducida
- **THEN** ambas consultas devuelven las mismas coincidencias

#### Scenario: Escritura entre consultas
- **WHEN** se repite una exportación tras alta, modificación o baja
- **THEN** el resultado refleja la escritura sin esperar cinco minutos
