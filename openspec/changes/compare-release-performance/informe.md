# 13.6.3 · Comparación de rendimiento

## Dictamen

La mediana conjunta de las once pantallas españolas subió de 39,28 a 42,69 ms (+8,7 %) en el ensayo alternado. El tiempo SQL mediano pasó de 1,70 a 1,92 ms. No se reprodujo una penalización uniforme atribuible a los cambios de código. La variabilidad local y las diferencias entre copias impiden descartar un coste menor. Se mantiene la candidata sin ajustes especulativos de caché, traducciones o permisos.

La propia revisión histórica también resultó más lenta que en su medición original. Por ejemplo, con 50 productos tardó 90,70 ms frente a los 54,68 ms registrados en 13.4. Comparar solo mediciones de fechas distintas exageraría el coste atribuible a la rama actual.

## Referencias

- A corresponde a 2ab82c4425a850b248e92656020945adc517ce94, reconstruida desde git archive, Composer sin scripts ni plugins y npm ci sin scripts desde caché. Se ejecutaron package:discover y npm run build.
- B corresponde a 1d4db70e58439bc1f7c7131e2991b9249024a89a. Se reutilizó la compilación privada de 13.6.1. Los cambios posteriores hasta esta revisión eran de OpenSpec.
- Los dos manifiestos de dependencias y sus bloqueos coinciden por SHA-256. Se cotejaron 1.114 archivos normalizando finales de línea. Las cuatro diferencias coinciden con git diff fuera de OpenSpec, en lang/en.json, Sidebar.jsx, Schedule/Index.jsx y app.scss. PHP de aplicación, configuración y rutas idénticos.
- PHP 8.4 y Laravel 13 en copias sin entorno heredado, SQLite sintético (SHA-256 171DBD645BB0CE77F07821515CFC032779D5BCBF5EFC4F88A05A99C14F293131), red bloqueada, sesión y caché array, correo y cola simulados. Sin CGI, SSR, proveedores externos ni concurrencia de usuarios.

## Servidor

[Mediciones](kernel.tsv) y [resumen](servidor.tsv). Repetir [Kernel163Test](Kernel163Test.php.txt) como archivo PHP en la raíz de cada copia privada, con la base sintética de aceptación en database/perf163.sqlite, testing y APP_URL de loopback indicada en el test. Restaurar los mismos datos al inicio de cada ronda. Ejecutar vendor/bin/phpunit --do-not-cache-result Kernel163Test.php en orden A B B A B A A B con ROUND163 de 1 a 8. Consolidar metrics163.tsv con la versión en la segunda columna. El tiempo recoge la petición de prueba completa, con la creación de registros fuera del cronómetro. SQL es la suma de tiempos notificados por Laravel.

Pasaron 960 casos y 2.208 aserciones. Se excluyó la primera de seis peticiones de cada escenario por ronda. Cada mediana individual usa 20 medidas por revisión. La conjunta española usa 220 por revisión. El recuento SQL por escenario y los hashes del JSON de filas del catálogo coincidieron en todas las rondas. Para 50 productos se conservaron 16 consultas en pantalla y 11 en exportación. Las medianas de B fueron 77,67 y 48,05 ms frente a 90,70 y 50,88 ms de A.

En las 11 pantallas españolas hubo pares de rondas en ambas direcciones. Agenda en español tuvo la mayor diferencia conjunta (+36,14 %), pero los cuatro pares oscilaron entre −19,37 y +45,41 %. Campañas en inglés fue más lenta en los cuatro pares (+19,66 % conjunto). Se investigaron ambas señales en el control siguiente.

## Control en la misma copia

[Factor163Test](Factor163Test.php.txt), [datos](factor163.tsv) y [resultados](factores.tsv). Solo en la copia privada base1363 se cruzaron los diccionarios ingleses lang-A.json y lang-B.json con los manifiestos de Vite en public/caseA y public/caseB. A y B usan los dos elementos de su revisión. C usa manifiesto nuevo y diccionario antiguo. D usa manifiesto antiguo y diccionario nuevo. Se restauró el diccionario histórico y se verificó su SHA-256. Las variantes son de servidor y no se utilizaron para navegar.

Pasaron 480 casos y 1.440 aserciones. Se descartó el primer bloque y se compararon 16 cuartetos por escenario en orden equilibrado. Cada efecto es la mediana de la diferencia entre las medias de dos variantes con cada nivel del factor dentro de cada cuarteto. El español sirve de control negativo del diccionario inglés.

- En Campañas inglesa el HTML creció 6.629 bytes. En la misma copia, A dio 53,62 ms y B 53,08 ms. El efecto mediano del diccionario fue −2,49 ms y el del manifiesto +2,18 ms. No se confirmó la subida observada entre directorios.
- En Agenda española A dio 42,39 ms y B 40,34 ms. El diccionario inglés llegó a mostrar +4,09 ms en el panel español, donde no se utiliza. Se aprecia ruido incluso en el control negativo. No se interpretan los descensos como ganancias garantizadas.

## Navegador

[Ensayo](browser163.cjs), [datos](browser163.tsv) y [resumen](navegador.tsv). Ejecutar node browser163.cjs desde B con Chrome local, PLAYWRIGHT_BASE_URL de loopback y las muestras HTML de ambas copias. Tras un intento fallido con reloj simulado se utilizó el reloj nativo de rendimiento. Se descartaron dos rondas iniciales, una por versión. Se midieron 48 cargas en contextos nuevos con Playwright, activos locales y peticiones auxiliares simuladas, sin excepciones. El tiempo de contenido incluye load, texto montado, fuentes listas y dos cuadros. No equivale al tiempo de red real ni a una métrica de interacción.

Las medianas de contenido variaron entre −9,14 % y +2,54 %. Campañas española pasó de 332,5 a 338,5 ms y Agenda de 521,5 a 503,5 ms. Mismo número de recursos compilados, con 470 a 772 bytes adicionales según pantalla. La muestra es de escritorio y no evalúa todos los recorridos. Para regenerar los tres resúmenes ejecutar node resumen.cjs en este directorio.

## Alcance pendiente

Sin umbral acordado, estas mediciones no certifican capacidad ni latencia de entrega. En preproducción autorizada, repetir Campañas, Agenda y catálogo con datos representativos, caché y concurrencia controladas, registrando percentiles y errores. La aceptación de formularios y exportaciones sigue pendiente en 13.6.4.
