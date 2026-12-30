## ADDED Requirements
### Requirement: Entrega local verificable
La preparación SHALL identificar el commit y permitir verificar los archivos extraídos y el estado de autorización.
#### Scenario: Archivo limpio
- **WHEN** se extrae la entrega en un directorio nuevo
- **THEN** los archivos y bloqueos coinciden con la revisión y las compilaciones verificadas sin incluir configuraciones locales ni dependencias instaladas
#### Scenario: Falta preproducción
- **WHEN** no hay destino ni ventana autorizados
- **THEN** se documentan requisitos pendientes y se excluye cualquier conmutación
