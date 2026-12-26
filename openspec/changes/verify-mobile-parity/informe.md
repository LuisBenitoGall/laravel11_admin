# 9.5.2 · Paridad móvil

**Resultado favorable en la muestra.** Las 22 combinaciones de pantalla e idioma son idénticas entre Laravel 11.48 y 13.49 en las dos rondas. Cada versión se reprodujo sin diferencias entre rondas. Se revisaron 88 capturas de 390 × 844 sin máscaras ni tolerancia. Cero excepciones de página y cero fallos detectados en scripts y estilos locales de build en la serie final.

Base local 6de7893b con los ocho archivos de 9.5.1 preparados en el índice. El objeto Git de Sidebar.jsx en el índice y en la copia de Laravel 13 coincide (97a7b69f46c60fd10017a5f853b7f9b13da7e8b0).

## Alcance e interpretación

La [auditoría anterior](../audit-crm-acceptance/informe.md) redimensionaba una página ya montada. Al iniciar Chrome directamente en móvil, con contextos independientes y fuentes y animaciones estabilizadas, no se reprodujeron las diferencias. El cambio de método no identifica una causa única ni acredita las transiciones de escritorio a móvil.

[Resultados](resultados.tsv). Las cuatro columnas de comparación cuentan píxeles distintos. Las restantes indican el ancho del documento en píxeles CSS y el número de enlaces y botones que cruzan el borde derecho dentro de la ventana inicial. Este indicador no detecta todo recorte dentro de contenedores.

| Pantallas | Ancho español | Ancho inglés |
|---|---:|---:|
| Acceso, panel y galería | 390 | 390 |
| Contactos, usuarios, productos y leads | 619 | 631 |
| Listas, oportunidades y campañas | 523 | 495 |
| Agenda | 417 | 407 |

En ambas versiones ocho pantallas superan los 390 px en los dos idiomas. En [contactos](contactos.png) se corta la fila de acciones. La igualdad visual conserva también los problemas de traducción ya descritos en 9.4. Revisar la usabilidad por separado antes de cambiar el diseño.

## Reproducción en las copias aisladas

1. Usar las respuestas sintéticas page94-*.html y metrics94.tsv de 9.4, sin entorno real ni configuración cacheada. La referencia contiene la subcarpeta v13 con la compilación de 9.5.1 y manifest951.json anterior a esa compilación. Estos insumos locales no se versionan.
2. Copiar mobile.cjs a cada raíz, definir CHROME con la ruta del ejecutable y ejecutar `node mobile.cjs` en cada copia con Playwright. Se usó Chrome 159.0.8154.113, escala 1, modo táctil y reloj fijo. Cada ejecución debe indicar OK 44. Las solicitudes se interceptan y se simulan las consultas auxiliares.
3. La primera pasada detectó precargas de fragmentos antiguos. La serie definitiva remapea entradas con el manifiesto vigente y retira únicamente las etiquetas modulepreload de los HTML en memoria en ambas versiones. Los módulos cargan sus dependencias directamente. No se evalúa el rendimiento de las precargas.
4. Copiar compare.php a la raíz de la referencia y ejecutar `php compare.php` con PHP 8.4 y GD. Verificar las 22 filas, ausencia de avisos y ceros en las cuatro columnas de diferencias.

Se probó el primer encuadre del cliente con datos sintéticos, sin dispositivo físico, SSR móvil, formularios interactivos ni servicios reales. No se modificó la aplicación ni se repitió PHPUnit. El dictamen de despliegue sigue abierto.
