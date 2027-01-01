## Decisions
Comprobar empresa de cuenta y contacto tanto al resolver from_account como al usar la cuenta por defecto. Ocultar el ID incoherente en la respuesta sin modificar la base.
## Risks
Evitar mezclar datos de empresas y permisos. Contrastar la respuesta HTTP con datos sintéticos en SQLite y MySQL aislados.
