## ADDED Requirements
### Requirement: Enlaces de navegación dinámica
El menú lateral SHALL omitir únicamente los destinos dinámicos ausentes de Ziggy entre los enlaces previamente elegibles.
#### Scenario: Grupo mixto
- **WHEN** la empresa y los permisos ofrecen destinos registrados y ausentes
- **THEN** el panel se renderiza y conserva en orden todos los registrados, incluidos los avisos 501
#### Scenario: Grupo sin destinos
- **WHEN** ninguna función elegible tiene ruta
- **THEN** el grupo vacío queda oculto sin afectar a los demás módulos ni conceder accesos
