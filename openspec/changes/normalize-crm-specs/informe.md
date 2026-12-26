# 9.5.4 · Validación documental

La revisión comenzó en cae039f3 con los 13 archivos de 9.5.3 preparados en el índice. Se dejaron intactos. El diagnóstico inicial fue de 24 cambios válidos y 25 especificaciones con incidencias. Se conserva el [informe histórico](../audit-crm-acceptance/validacion.txt) como evidencia de 9.4.

## Alcance

- Se sustituyeron 17 propósitos provisionales y se añadieron los cinco ausentes en navegación, tablas, Dynamics, productos y agendas.
- La especificación de Dynamics pasa de encabezado de delta a requisitos canónicos. El patrón de tablas incorpora un requisito verificable de persistencia de columnas.
- Se normalizaron once encabezados de requisitos en productos y agendas. Se añadieron pasos de escenario en navegación y se separaron los detalles extensos de las reglas generales en importación, normalización, listados, sincronización y eliminación contextual.
- Los encabezados reconocibles como Requirement pasaron de 83 a 95 y los de Scenario de 167 a 198. Se comprobó que los 167 títulos originales permanecen en sus respectivos archivos. Las cifras incluyen la conversión de texto previo al formato estándar.

## Verificación

En la raíz del proyecto, con la propuesta de esta fase ya incorporada, se ejecutaron los siguientes controles.

| Comando | Resultado |
|---|---|
| `openspec validate normalize-crm-specs --strict` | Válido |
| `openspec validate --specs --strict` | 25 de 25 |
| `openspec validate --changes --strict` | 25 de 25 |
| `openspec validate --all --strict` | 50 de 50 |
| `git diff --check` | Sin incidencias |

La comprobación cubre estructura y redacción. No certifica que la aplicación cumpla todos los contratos. Siguen abiertas las divergencias de catálogo externo y permisos documentadas durante la migración y la revisión funcional de rutas de 9.5.3. No se modificaron código, pruebas ni dependencias. No se ejecutaron PHPUnit ni compilaciones para esta fase documental. No se archivaron cambios ni se autorizó el despliegue.
