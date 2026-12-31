## ADDED Requirements
### Requirement: Errores del panel sin detalles de excepción
El panel SHALL separar el diagnóstico técnico de la respuesta al usuario.
#### Scenario: Consulta de tipos contables fallida
- **WHEN** la consulta AJAX lanza una excepción
- **THEN** se conserva HTTP 500 con error traducido y se registra el origen sin el texto de la excepción
#### Scenario: Archivo de contactos ilegible
- **WHEN** falla la lectura tras superar la validación del archivo
- **THEN** se vuelve al formulario con un error traducido de file sin detalles técnicos ni contactos nuevos

#### Scenario: Excepción al guardar una fila
- **WHEN** la escritura de un contacto lanza una excepción
- **THEN** se revierte esa fila, se devuelve el número y los datos con motivo traducido y se continúa con las siguientes
#### Scenario: Diagnóstico de sincronización
- **WHEN** se serializa una lista con error de Brevo
- **THEN** se conserva el estado y se excluye brevo_sync_error sin alterar el diagnóstico almacenado
#### Scenario: Aviso heredado
- **WHEN** falla el método de exportación obsoleto en una prueba directa
- **THEN** la alerta solo presenta la traducción sin habilitar la ruta
