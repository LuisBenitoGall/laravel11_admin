## Context
Los cuatro catálogos no tienen empresa propietaria. El acceso sigue sujeto a empresa activa, módulo y permisos de ruta.
## Decisions
Probar con dos empresas sintéticas y un administrador ordinario. Verificar efectos en persistencia y respuestas HTTP de lectura y escritura. Mantener el selector AJAX y documentar el borrado contable sin método.
## Risks
Las exportaciones usan caché y los motores pueden validar tipos de manera distinta. Aislar caché y bases de datos. No ejecutar importaciones ni exportaciones de traducciones.
Usar las claves de AccountingAccountTypeTrait::modes para las altas. En lectura, reutilizar la representación del modo vacío. Eliminar la clonación de depuración previa a la comprobación de existencia de divisa.
