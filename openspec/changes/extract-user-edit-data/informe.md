# 14.1.I.5 — Preparación de Admin/User/Edit

Tras scope-user-edit-account, UserEditData prepara fechas, usuario, pertenencias globales, datos de empresa, contacto y cuenta CRM, subtipos y centros de coste. El controlador conserva la identidad autenticada, los permisos, roleOptions y la presentación de Inertia. No se modifican escrituras, correo, rutas ni React.

Se compararon las 27 claves de primer nivel con a39122de sin diferencias. UserOperationsTest.test_edit_uses_authenticated_profile_and_preserves_global_memberships_and_local_data verifica denegación, perfil propio, parámetro forzado, usuario del maestro global y contexto CRM por empresa. SharedUserDeletionTest y CostCenterCoverageTest complementan las comprobaciones.

## Reproducción

Repetir el comando y aislamiento de ../scope-user-edit-account/informe.md con la misma batería antes y después de extraer.

| Motor | Tras corrección | Tras extracción |
| --- | --- | --- |
| SQLite | 54 correctas, 834 aserciones | 54 correctas, 834 aserciones |
| MySQL 8.4.3 | 55 correctas, 854 aserciones | 55 correctas, 854 aserciones |

La nota histórica sin empresa se omite en SQLite y pasa en MySQL. Instancia privada cerrada. Coinciden los hashes de los cuatro PHP. Sintaxis, diff y 121 elementos OpenSpec validados. Regresión focalizada sin navegador ni suite integral.