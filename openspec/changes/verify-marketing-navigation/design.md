## Context
Se observaron ECONNRESET y TypeError al iniciar Inertia. El ensayo comprimido pasó con un reinicio de conexión.
## Decisions
Comparar bytes y SHA-256 sin mostrar contenido. Repetir acceso, recarga, historial y cambio entre empresas. Mantener el código de aplicación si solo falla el servidor de ensayo.
## Risks
Un resultado local no valida el servidor de entrega. Una respuesta truncada invalida el recorrido.
