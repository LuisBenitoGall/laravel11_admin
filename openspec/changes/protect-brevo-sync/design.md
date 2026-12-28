## Context
El servicio compara los correos de la lista local con las páginas remotas antes de escribir contactos. Una lectura parcial no permite determinar todas las bajas.

## Decisions
Distinguir una colección vacía válida de una lectura fallida. Ante fallo HTTP, excepción o colección ilegible devolver null al llamador, registrar error sin datos personales y terminar antes de las escrituras. Conservar la fecha de la sincronización previa. La preparación de la lista remota es anterior y queda fuera de esta garantía.

## Risks
El alta local comprueba canReceiveMarketingEmails. La sincronización sigue usando estado y correo, sin revisar accept_emails, por decisión expresa. La retirada posterior puede mantener o volver a enviar el contacto. No se corrige esta diferencia ni se ejecutan sincronizaciones reales.
