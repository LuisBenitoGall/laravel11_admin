# 13.7.1 · Dependencias y revalidación

Candidata local sobre a4d468c4 de refactor_laravel13 más los dos bloqueos propuestos. No se promovió ni se modificaron entornos compartidos. Las instalaciones se realizaron en copias privadas, no en vendor ni node_modules de la raíz.

## Cambios mínimos

| Dependencia transitiva | Requisito existente | Antes | Después |
|---|---|---|---|
| giggsey/locale por giggsey/libphonenumber-for-php | ^2.10 | 2.10.0 | 2.11.0 |
| ua-parser-js por fbjs | ^0.7.18 | 0.7.40 | 0.7.42 |

Se compararon los manifiestos y todos los registros de los bloqueos, incluidas las dependencias de desarrollo. npm tomó el nombre del directorio privado como nombre del proyecto y se repuso el valor original v13 antes de instalar. No cambió ningún otro paquete. Los bloqueos de ambas construcciones y del árbol de trabajo son idénticos.

| Archivo | SHA-256 |
|---|---|
| composer.lock | 072506B980CD60BFE6DF9070E504D3885DD8E28858546BA374AB53B215758297 |
| package-lock.json | A56571A01AEB2F7ED3BFAF92A97406C51A2873679EF2FDCAC45C1CF89D2AB191 |

## Auditorías

Han desaparecido los avisos [GHSA-jqqj-2495-wv6w](https://github.com/giggsey/Locale/security/advisories/GHSA-jqqj-2495-wv6w) y [GHSA-xmcr-vgrj-vxj8](https://github.com/advisories/GHSA-xmcr-vgrj-vxj8). Los códigos de salida no se ignoran.

- Composer sin desarrollo devuelve 0 y no señala vulnerabilidades ni abandonos. La auditoría completa devuelve 1 por cinco paquetes abandonados, sin avisos de seguridad. Son dragon-code/contracts, dragon-code/support, laravel-lang/native-country-names, laravel-lang/native-currency-names y laravel-lang/native-locale-names.
- npm devuelve 1 en ambos perfiles. Persiste exclusivamente el [aviso bajo del editor](https://github.com/advisories/GHSA-fq5x-7292-2p5r) aceptado en 13.3. Se mantiene la exclusión de la función de incrustación. No se aplicó audit fix.

## Evidencias

- PHP 8.4.27, PHPUnit 12.5.37, dos instalaciones limpias con y sin desarrollo. Composer validate, requisitos de plataforma, npm ls --all y compilaciones de cliente y SSR correctos. Las dos copias tienen los 267 recursos esperados y el mismo manifiesto. El bundle SSR conserva el hash de 13.7. Se comprobó el render independiente del panel.
- La prueba de compatibilidad pasó antes y después para países en español e inglés, normalización E.164 y rechazo de texto inválido, Chrome de escritorio y Safari en iOS.
- SQLite en memoria con 475 pruebas correctas y 7971 aserciones. La única omisión es la prueba de notas históricas. MySQL 8.4.3 desechable completó las 476 pruebas con 7991 aserciones, sin omisiones.
- Pasaron descubrimiento de paquetes y cachés de configuración, eventos, rutas y vistas. El inventario antes y después conserva las 492 rutas y el mismo hash de 13.7. route:list sigue fallando por MarketingController ausente. No se modificaron las limitaciones funcionales previas.
- Marketing superó 29 controles y seis comprobaciones de integridad HTML, sin excepciones de página. Los resultados agregados de nueve envíos de formularios y 66 descargas en 33 pantallas son idénticos a los de 13.7. En 18 listados la muestra solo comprueba el caso sin filas.
- En local se verificó la restauración separada de una copia sintética y se repitió el recorrido 385f0553 → candidata → 385f0553. Cambio con comprobaciones en 6262 ms y retorno en 6678 ms, una observación sin umbral. Sesión conservada, acceso local 200, acceso ajeno 403 y CSRF 419 en las tres etapas. Se conservaron las escrituras de 244 bancos y 299 divisas y la huella de las tablas y archivo de control. Sin trabajadores persistentes, tráfico real ni conmutación de infraestructura.

## Reproducción

1. Preparar copias privadas de a4d468c4 en qa171 y candidate171 bajo storage/framework/crm-check-41 según [13.7](../rehearse-release-switch/informe.md). Para repetir la resolución se usaron composer update giggsey/locale:2.11.0 --no-install --no-plugins --no-scripts --no-audit y npm update ua-parser-js --package-lock-only --ignore-scripts --no-audit --no-fund. Para reproducir la candidata usar directamente los bloqueos con los hashes anteriores.
2. Seguir la construcción de 13.7 con npm ci --prefer-offline --ignore-scripts --include=dev --no-audit --no-fund. Ejecutar composer audit --locked y npm audit --package-lock-only en ambos perfiles. Copiar compatibility.php.txt como compatibility.php y compatibility.cjs a cada entrega de comparación. Ejecutar con PHP aislado y node desde cada copia.
3. Repetir las suites, cachés, SSR y navegador de 13.7. En una copia del generador de ensayo adaptar qa137 y candidate137 a qa171 y candidate171, incluido el nombre en verify137.cjs. Mantener previous137 como referencia. Las plantillas se leen desde rehearse-release-switch. No usar la conexión de desarrollo o producción.
4. Para la muestra visual, los HTML de prueba contenían nombres de recursos de la compilación anterior y seis intentos agotaron el tiempo inicialmente. Copiar el manifiesto de candidate137 a before171.json y los 46 HTML sintéticos a candidate171. Ejecutar node remap.cjs en esa copia para resolver las referencias por entrada y grafo de importaciones. Repetir desde cero visual137.cjs de 13.7 con nombres de salida separados. La ronda definitiva completó 92 casos. Los indicadores coinciden con [la matriz de 13.7](../rehearse-release-switch/visual.tsv), incluidos los cuatro errores de consola por captura observados al bloquear recursos externos. No hubo excepciones de página ni desbordamiento de documento. No se compararon píxeles.
5. Desde qa171 con Chrome local y sin entorno heredado ejecutar secure-crm-dependencies/smoke.cjs. Pasaron PDF, XLSX, editor HTML, enlaces, listas, deshacer y la ausencia del control de incrustación. Se verificó el cierre de los puertos de prueba 18764 y 33877.

## Límites

Persiste el aviso de validación por la restricción abierta de plesk/ext-laravel-integration. Se mantienen los riesgos y las exclusiones funcionales de 13.7. Este resultado corresponde a las copias con los bloqueos propuestos, no a una conmutación de preproducción. La fase 13.7.2 requiere destino y autorización independientes.
