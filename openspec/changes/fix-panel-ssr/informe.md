# Verificación 9.5.1

Base 6de7893b. La [auditoría](../audit-crm-acceptance/informe.md) reprodujo un 200 sin JSON al evaluar Bootstrap en Node. La importación dinámica se ejecuta en useEffect y se descarta la inicialización si el efecto ya terminó. Se conserva la petición independiente del menú y se reutilizan las instancias Collapse.

## Panel autenticado

1. En la copia desechable de 9.4 sin .env ni caché de configuración, conservar page94-es-panel.html (respuesta sintética de GET /admin en español, SSR desactivado, empresa activa, Super Admin). Nunca usar una sesión real. Copiar Sidebar.jsx actualizado en su ruta y check-panel.cjs en la raíz de la copia.
2. Ejecutar `node node_modules/vite/bin/vite.js build --ssr` y `node node_modules/vite/bin/vite.js build`. Ambos terminaron con código 0.
3. Definir APP_ENV=testing y CHROME con la ruta del ejecutable. Ejecutar `node check-panel.cjs`. Resultado OK SSR panel. Requiere la captura local no versionada. Chrome analiza el HTML sin JavaScript y con tráfico interceptado. El servidor temporal escucha solo en bucle local. Se exige JSON con la barra lateral en el HTML.
4. En Chrome con JavaScript, reproducir las capturas locales de acceso y panel con las referencias del manifiesto actualizado. Reemplazar el contenedor vacío por el cuerpo SSR y guardar su primer nodo antes de iniciar React. En ambos casos hubo HTTP 200 y se conservó el nodo sin errores de página.

## Navegación en cliente

Con peticiones interceptadas y respuestas auxiliares simuladas, activar el control de #menuMyAccount. El submenú pasó de cerrado a abierto. Desde contactos, seguir el enlace al panel, volver y avanzar. Se observaron /admin, /admin/crm-contacts y /admin manteniendo la misma instancia de ventana y sin errores de página.

Alcance de escritorio con datos sintéticos. No se repitió PHPUnit ni se probaron servicios reales, roles adicionales, portada pública o paridad móvil. El ensayo no modifica el dictamen global de 9.4.
