## Decisions
Sustituir Cache::remember por dataQuery(...)->get(). Mantener BankFilterRequest, BankResource y la clave heredada banks de este listado sin table.* según la compatibilidad de 14.1.D. Conservar settings y banks.index. El listado sigue siendo el único que inicializa el catálogo vacío.
## Risks
Cada descarga ejecutará la consulta completa. Probar resultados vacíos, filtros, orden, cambios de estado y bajas sin vaciar la caché ni avanzar el reloj entre lecturas.
