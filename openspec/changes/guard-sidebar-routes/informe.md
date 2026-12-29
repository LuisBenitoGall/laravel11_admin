# 13.6.A · Menú dinámico

Referencia 3cd061f4. La prueba de [13.6](../classify-release-limitations/informe.md) dejaba el panel sin contenido con el menú completo y con cada uno de los 13 destinos inexistentes. Sidebar comprueba ahora route().has para el mismo nombre que utiliza el enlace. El filtro anterior de grupos vacíos se mantiene. Sin cambios en la respuesta del servidor, accesos, módulos contratados, datos ni rutas.

## Reproducción

En la copia sintética de 13.6, sin .env ni caché de configuración, conservar menu136.json con la respuesta completa y expanded136.json con los 61 caminos desplegados en orden en el ensayo anterior. Usar las filas sin cabecera de menu-sin-ruta.tsv como missing136.tsv. Recompilar con npm run build y regenerar page1205-es-panel.html y page1205-en-panel.html con la muestra de aceptación aislada de 13.5 y SQLite desechable. Copiar [check.cjs](check.cjs) a la raíz de la copia, indicar el ejecutable de Chrome en CHROME y ejecutar node check.cjs. El navegador intercepta las solicitudes y no necesita servidor.

## Resultado

- Cliente y SSR compilados. Persisten avisos de obsolescencia de Sass y recursos de banderas sin resolver en compilación. La generación de las vistas superó 22 pruebas y 44 aserciones.
- Chrome 159 superó siete escenarios sin excepciones de página. En español e inglés, a 1440 y 390 px, el menú completo mantuvo los mismos 61 destinos en el mismo orden. En escritorio se desplegaron los grupos y se comprobó la visibilidad. En móvil se verificó el DOM.
- Con solo los 13 nombres ausentes y con respuesta vacía, cero enlaces dinámicos y panel con contenido. En el ensayo que retiró orders.index solo del catálogo Ziggy del navegador quedaron exactamente los otros 60 enlaces y se ocultó el grupo vacío.
- Siguen presentes 40 enlaces a acciones ausentes y nueve a listados 501. No se invocaron sus destinos. Las 74 limitaciones siguen fuera del cómputo funcional. El ensayo no sustituye la regresión integral de 13.6.1.
