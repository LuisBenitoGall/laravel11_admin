## Decisions
El controlador conserva sesión, validación y respuestas. Un lector entrega filas con numeración original. El importador normaliza, verifica identidad y persiste por fila. Conserva la búsqueda global de usuario y la cuenta y contacto locales.
## Risks
Evitar reordenar búsquedas, sobrescribir cuentas existentes o extender la transacción a todo el libro. Comparar ambos motores antes y después y revertir servicios y controlador juntos si hay divergencias.