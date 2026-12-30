## Context
Los únicos cambios fuera de OpenSpec afectan al diccionario inglés, Sidebar, agenda y SCSS. El ejecutor CGI de navegación no sirve como referencia de latencia.
## Decisions
Usar un mismo kernel verificado, con compilaciones y diccionarios de ambas revisiones, datos idénticos y orden contrabalanceado. Descartar calentamiento por escenario. Comparar mediana, dispersión y resultados. Sin umbral de aceptación acordado.
## Risks
Distinguir diferencias reproducibles de deriva local. No extrapolar a concurrencia ni infraestructura real.
