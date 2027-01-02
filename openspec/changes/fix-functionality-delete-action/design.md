## Decisions
Exponer el permiso en la edición de módulo y usar handleDelete con refresco local en éxito. No alterar otros módulos ni conceder permisos. Depende de stop-functionality-refresh-loop.
## Risks
Comprobar el número de lecturas con HTTP real de Laravel y datos sintéticos. Conservar los permisos de servidor.
