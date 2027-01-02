# 14.1.K.1 — Estabilización de Funcionalidades

Base ec9c758e de refactor_laravel13. Reproducción de [K-01](../regress-branch-8e553500/informe.md) con la compilación anterior y el protocolo de 14.1.K. Hubo 28 peticiones al listado, seis al abrir, siete en la ventana de Excel, cinco en la de PDF y diez en los intervalos posteriores sin interacción. Los intervalos incluyen las lecturas automáticas. Estos números dependen de la duración del ensayo.

## Cambio

La lectura solo actualiza los datos locales. Se elimina el aviso de baja que se disparaba en cada lectura. La clave de la pestaña distingue módulo y contador de alta. Tras crear, el modal conserva el único aviso de éxito que renueva el contenido. No se cambia el hook general de tablas ni el contrato de exportación.

## Ensayo independiente

En Chrome y PHP-CGI con el primer cambio aplicado, se registró una petición al abrir, dos acumuladas tras Excel, tres tras PDF y cuatro tras el alta. Las cuatro llevaron el identificador de módulo correcto. Se esperó inactividad de red y 1,5 segundos adicionales tras cada acción. Los dos formatos vacíos avisaron sin descargar. Tras guardar apareció la fila creada. Antes de ajustar el selector de prueba, el modal existente con aria-hidden no era localizable por rol. Se usó el botón visible sin modificar el modal. Las dos ayudas sin contenido de la base sintética respondieron 404. La comprobación no cubre su contenido.

## Reproducción

Usar una copia privada nueva bajo storage/framework/crm-check-41 con dependencias bloqueadas, cliente compilado y sin entorno heredado, public/hot o cachés. Ejecutar desde esa copia los siguientes comandos, donde $dir señala la ruta absoluta de este cambio.

~~~powershell
node "$dir/preparar.cjs"
./runK1.ps1
~~~

El preparador reutiliza el acceso y el servidor de [13.6.4](../accept-forms-exports/run.ps1). El recorrido exige puerto 18764 libre, ejecuta Laravel en testing con AUTH_STRICT desactivado, datos sintéticos, SQLite propio, servicios externos bloqueados y comprueba el cierre. Los archivos auxiliares se escriben solo en la copia. La verificación adicional de baja tiene su propio expediente.
