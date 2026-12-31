# 14.1.A · Importaciones de vista rápida

Base 030df1c8 de refactor_laravel13. El único cambio de aplicación sustituye Components/ShowRegister/ por Components/showRegister/ en las importaciones de ShowRegister y ShowRegisterButton. Se mantienen los nombres de los componentes y los controladores de apertura. Los diez consumidores se identifican en [la auditoría](../audit-crm-technical-debt/references.tsv).

## Verificación

Desde la raíz, ejecutar `node openspec/changes/fix-show-register-import-case/check.cjs`. El control compara el contenido completo de cada consumidor con la sustitución esperada sobre Git, normalizando CRLF. Comprueba los dos destinos por comparación sensible a mayúsculas y busca referencias antiguas en las fuentes JS y TS. Resultado de diez consumidores y veinte imports correctos. Se comprobó también la copia de compilación pasando su directorio como argumento.

Se utilizó una copia aislada de resources, public, lang, package.json, package-lock.json y configuraciones de Vite, PostCSS, Tailwind y jsconfig de Git con los diez consumidores modificados. Se reutilizaron node_modules y Ziggy de qa173 tras contrastar package.json, package-lock.json y composer.lock. Se ejecutó npm run build sin conexión en Windows. Las primeras copias parciales se descartaron para la comparación final al identificar la ausencia de public y de lang.

El aviso de resolución en ejecución de /img/logo/logo-rft-landscape.jpg ya consta en [la verificación anterior](../resolve-release-references/informe.md). El archivo de public coincide por SHA-256. Persisten avisos de obsolescencia de Sass y tamaño de paquetes. No se ejecutó Linux nativo, el navegador ni PHPUnit. No se regeneró la entrega.

La compilación final terminó correctamente en cliente y SSR. Se localizaron los 267 recursos del manifiesto. El manifiesto de cliente y la entrada ssr.js coinciden por SHA-256 con qa173.
