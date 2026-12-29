## ADDED Requirements

### Requirement: Control de dependencias
La fase SHALL contrastar el conjunto bloqueado con la instalación de entrega y documentar las excepciones.

#### Scenario: Instalación limpia
- **WHEN** se reconstruye la candidata desde los bloqueos
- **THEN** se verifican integridad, plataforma, compilación y capacidades de exportación y edición

#### Scenario: Riesgo residual
- **WHEN** queda un aviso o una comprobación bloqueada
- **THEN** se identifica su alcance y se registra la decisión necesaria antes de promover

#### Scenario: Barra del editor
- **WHEN** se monta Textarea en Chromium con datos sintéticos
- **THEN** se comprueban los controles permitidos, ausencia de incrustación, enlace, lista, formato y deshacer sin tráfico externo

#### Scenario: Actualización acotada de Composer
- **WHEN** la auditoría señala cinco paquetes de producción y la resolución requiere doctrine/lexer
- **THEN** solo se modifican esos seis paquetes dentro de los rangos existentes, se revisan los dos perfiles y se repite PHPUnit en ambos motores
