# 12.5 · Comparación visual y rendimiento

Revisión 85661d35 en refactor_laravel13. Se verificaron 1037 archivos frente a la copia aislada de Laravel 13.49.0 y se recompilaron cliente y SSR con las dependencias disponibles. Referencia Laravel 11.48.0 del mismo CRM. Sin cambios de aplicación ni autorización de despliegue.

## Imagen y navegación

[Resultados de las 92 combinaciones](visual.tsv). La matriz de 12.1 tiene 44 referencias. Coinciden exactamente 42, incluidas todas las móviles. Las dos diferencias están explicadas. Las 48 combinaciones adicionales carecen de referencia original. Las 184 capturas finales coinciden entre rondas, sin máscaras ni tolerancia. La estabilidad no acredita usabilidad.

- Usuarios en escritorio difiere en 12009 píxeles en español y 13828 en inglés. La fila sintética corresponde al propio Super Admin. La protección de 11.1 oculta su acción de baja. Al simular solo can_delete_user=true en el HTML local sin servidor ni clic se reprodujeron ambos PNG históricos byte por byte.
- El primer ensayo de login carecía del nombre de aplicación. Se repitieron sus ocho tomas con APP_NAME y APP_FULL_NAME iguales al valor sintético CRM de la referencia. Desaparecieron todas las diferencias. Los tiempos se midieron aparte con la misma configuración en ambos motores de aplicación.
- Persisten los 16 desbordamientos históricos de 390 píxeles, con idénticos anchos en contactos, usuarios, productos, listas, leads, oportunidades, campañas y agenda en ambos idiomas. En Usuarios español un botón cruza el borde dentro de un contenedor desplazable, igual que en 9.5.2.
- Muestra ampliada en base independiente con stocks y accounting asociados a la empresa. Se obtuvieron seis respuestas 200 para edición de usuario, edición de cuenta CRM y alta de movimiento, y 18 respuestas 501 para los nueve índices en los dos idiomas. Los 501 siguen siendo limitaciones. Antes de asociar los módulos faltantes se obtuvieron 404 en movimientos, efectos y facturas.
- **Ficha de cuenta CRM, 390 × 844**. Aunque el documento mide 390, la barra no ofrece desplazamiento horizontal propio. En [español](cuenta-es.png) Eliminar empieza en x=385 y termina en 457. En [inglés](cuenta-en.png) el alta de contacto queda parcialmente visible y las acciones de nota y eliminación comienzan en 463 y 564. También se ven claves sin traducir y un texto de validación en la acción de correo. Sin referencia equivalente no puede fecharse el origen. Pendiente de decisión, sin modificar la interfaz.
- En la tabla controles_borde solo cuenta elementos que atraviesan el borde derecho, no los totalmente externos. Las columnas consola cuentan cuatro errores por toma. En los controles instrumentados de acceso correspondieron a tres recursos de estilos externos y reCAPTCHA bloqueados. En las muestras adicionales de usuarios, cuentas, pedidos y movimientos solo se observaron fallos de recurso externo bloqueado. Cero excepciones de página o activos de build ausentes.
- SSR local en loopback devolvió 200 para acceso y panel en español. Se conservó el primer nodo al hidratar, se verificaron formulario, apertura del menú e historial Contactos → Panel → atrás → adelante sin recarga ni errores de hidratación detectados. No se extendió SSR a las 92 combinaciones.

## Rendimiento del kernel

[Medianas por ronda](rendimiento.tsv) y [308 respuestas 200](muestras.tsv). Los deltas son milisegundos de 13 menos 11. El acceso no consulta la base. Las diez pantallas autenticadas añaden una consulta. La traza del panel añade companies antes de las preferencias del usuario, coherente con la revalidación de la empresa activa. Se conserva ese control.

Diez de once pantallas tardaron más en ambas rondas. En productos el incremento fue de 22,66 y 13,67 ms. El panel varió entre +4,61 y +35,87 ms. Agenda cambió de signo. Hay variabilidad y no se ha acordado un umbral de aceptación.

[Diagnóstico adicional](diagnostico.tsv). En cinco pantallas se repitieron por separado HTML y X-Inertia con su versión de activos. Se descartó la prueba inicial sin versión porque devolvía 409. Las 124 respuestas finales fueron 200. En productos sin filas la mediana HTML subió de 33,05 a 48,73 ms, mientras la de Inertia pasó de 32,23 a 29,91 ms. El tiempo SQL HTML creció menos de 1 ms. La consulta adicional no explica por sí sola el incremento. No se atribuye una causa única.

### Carga por fila en productos

| Versión | Consultas con 1 producto | Con 10 | Tablas con lecturas repetidas para 10 |
| --- | ---: | ---: | --- |
| 11 | 15 | 69 | users 20, phones 20, user_images 21 |
| 13 | 16 | 70 | users 20, phones 20, user_images 21 |

El crecimiento observado es de seis consultas por producto adicional en ambas versiones. Son dos puntos de carga, sin extrapolación a producción. Revisar la carga de relaciones en un cambio independiente. Las otras pantallas se midieron con la densidad de datos de 9.4.

## Cómo repetir

1. Seguir la [referencia de 9.4](../audit-crm-acceptance/informe.md) con PHP 8.4 y copias nuevas de la misma SQLite sintética, cuyos archivos base coincidieron en SHA-256. Super Admin, una empresa, seis módulos, reloj fijo 15 de diciembre de 2026 a mediodía, correo y colas simulados, caché y sesión en memoria, red externa bloqueada y SSR desactivado para el kernel. Repetir las URL y filtros de Acceptance94Test en orden 13a, 11a, 11b, 13b. Iteración 0 de cada idioma para calentar y capturar, mediana de 1 a 5 en español. Contar QueryExecuted y medir con hrtime alrededor del GET. Para el diagnóstico usar X-Inertia-Version de cada aplicación y crear uno y diez productos locales en bases privadas distintas de la muestra principal.
2. Reproducir el HTML inicial con Chrome 159.0.8154.113 y Playwright, activos locales y peticiones auxiliares simuladas. Contextos nuevos por idioma y tamaño, reloj fijo UTC, escala 1, escritorio 1440 × 900 y móvil táctil 390 × 844. Esperar fuentes y animaciones finitas. Comparar canales de cada píxel con escritorio de 9.4 y móvil de 9.5.2 usado en 9.5.5. Repetir cada toma. Los HTML y datos de sesión permanecen fuera del repositorio.
3. Separar las pruebas SSR, navegación y coste del kernel. Las mediciones no incluyen proveedores, latencia real, concurrencia ni tiempos de infraestructura. Se mantienen los riesgos anteriores para el dictamen de 12.6.
