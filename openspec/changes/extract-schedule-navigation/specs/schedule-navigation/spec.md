## ADDED Requirements
### Requirement: Cabecera de Agenda
La cabecera SHALL seguir la vista de FullCalendar y el intervalo vigente de modules/schedule.
#### Scenario: Semana y Lista
- **WHEN** la semana visible termina en domingo
- **THEN** el título termina en ese domingo y la consulta conserva como fin exclusivo el lunes siguiente.
#### Scenario: Mes y día
- **WHEN** se navega entre meses y días
- **THEN** se muestra el mes principal con el año o la fecha del día con el formato regional vigente.
#### Scenario: Navegación
- **WHEN** se pulsa anterior, hoy o siguiente en cualquiera de las cuatro vistas
- **THEN** se mantienen la selección y la vista, el botón activo coincide con el calendario y la consulta usa el intervalo visible.
### Requirement: Traducciones de navegación
La Agenda SHALL utilizar las etiquetas existentes del CRM y completar las ausentes o incorrectas con FullCalendar solo en este módulo.
#### Scenario: Idioma de la cabecera
- **WHEN** se abre Agenda en español, catalán o inglés
- **THEN** los cuatro selectores, Hoy y las dos indicaciones de desplazamiento usan el idioma elegido sin cambiar catálogos globales.
