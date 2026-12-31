## ADDED Requirements
### Requirement: Entrega posterior a las correcciones
El paquete SHALL contener los archivos de 3d83d01b y los activos verificados en 13.7.2.B.
#### Scenario: Archivo extraído
- **WHEN** se verifica la entrega limpia
- **THEN** coinciden fuentes y activos, se excluyen dependencias instaladas y configuraciones locales y no reaparecen las seis referencias
#### Scenario: Instalación aislada
- **WHEN** se instalan los bloqueos en la extracción
- **THEN** se renderiza el panel por SSR y Artisan enumera 492 rutas con y sin caché
