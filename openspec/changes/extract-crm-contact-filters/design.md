## Decisions
Inyectar el servicio en el controlador. Mantener AdHocFilterApplier y sus cierres con dos argumentos. Compartir la construcción de rangos, filtros de ubicación y condiciones de contacto únicamente cuando coincidan sus semánticas. Mantener claves, reglas, etiquetas, tipos y orden actuales.
## Risks
Las fechas de alta llevan hora y los cumpleaños no. El código postal distingue prefijo y coincidencia exacta. La búsqueda de centros restringe tanto la entidad como el vínculo. Respetar estos contratos y contrastar el SQL y sus parámetros antes y después.
