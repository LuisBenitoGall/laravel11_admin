## ADDED Requirements
### Requirement: Resolución de la vista rápida
El cliente y SSR SHALL importar los componentes de vista rápida con la capitalización registrada en Git.
#### Scenario: Resolución de ambos componentes
- **WHEN** se resuelven los imports de los diez consumidores de la vista rápida
- **THEN** los veinte destinos coinciden exactamente con Git y ambas compilaciones finalizan sin modificar la lógica de los consumidores
