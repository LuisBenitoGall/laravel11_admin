## ADDED Requirements
### Requirement: Exportaciones de los cuatro listados
El servidor SHALL aplicar acceso, empresa, entorno, filtros y orden del índice sin paginación en cuentas contables, categorías, campañas y listas de marketing.

#### Scenario: Segunda descarga
- **WHEN** se repite una consulta tras modificar una fila
- **THEN** devuelve las filas actuales sin incluir otras empresas

#### Scenario: Acceso denegado
- **WHEN** falta el acceso al índice
- **THEN** tampoco se pueden exportar sus datos
