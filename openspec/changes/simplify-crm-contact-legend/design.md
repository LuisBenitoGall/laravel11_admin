## Decisions
Probar primero el método existente en la copia desechable y contrastar el JSON de Inertia. Inyectar un servicio sin estado en index. Separar cabeceras, texto, rangos, opciones y ubicación. Resolver el centro solo con currentCompany de sesión y reservar la caché compartida para las ubicaciones globales.
## Risks
Las etiquetas se traducen en cada petición. El orden, los tipos de valor, los rangos parciales y el valor alternativo de identificadores afectan a las etiquetas eliminables. No armonizar el listado de Usuarios ni añadir filtros a la leyenda. No cambiar el comportamiento histórico de los rangos vacíos en esta extracción.
