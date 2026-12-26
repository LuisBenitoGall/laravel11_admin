# cost-center-edit Specification

## Purpose
Garantizar que el formulario de edición de un centro de coste ejecute el callback de Inertia después de un guardado correcto.
## Requirements
### Requirement: Callback de éxito al guardar

El cliente MUST usar la opción estándar de Inertia `onSuccess` al enviar el formulario de edición de centro de coste, de modo que el callback se ejecute tras un guardado correcto.

#### Scenario: Guardado exitoso

- **WHEN** el usuario envía el formulario (PUT) y el servidor responde con éxito
- **THEN** Inertia ejecuta el callback asociado a `onSuccess`
- **AND** no se usa la propiedad incorrecta `nSuccess` (que Inertia ignora)

