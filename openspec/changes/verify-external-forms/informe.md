# Fase 9.3.8 · Entradas de WordPress

Referencia 7303cb8e en refactor_laravel13. Laravel 13.49, PHP 8.4.27 y PHPUnit 12.5.37. El alcance es la recepción HTTP en el CRM. No se conectó WordPress, Brevo, SMTP ni otro servicio real.

## Contratos comprobados

| POST bajo /api/wp | Comportamiento |
| --- | --- |
| contact-es y contact-en | Reutiliza usuario, crea o reutiliza el contacto de empresa 1 y guarda asunto, mensaje y origen localizado. |
| newsletter-es y newsletter-en | Mensaje de producto y servicio en texto y un solo vínculo a contactos-newsletter de empresa 1. |
| newsletter-form | Prioridad de field_* sobre los nombres anteriores, producto y servicio en JSON y un solo vínculo a newsletter-envio de empresa 1. |
| felipao | Alta anónima para nuevos usuarios y contacto sin mensaje. Se conserva la ausencia de validación explícita de formato. |

## Evidencia

- WpExternalFormsTest añade 14 casos contando los conjuntos de datos. Junto con WpNewsletterFormTest se verificaron 20 casos y 166 aserciones en SQLite. El primer ensayo reprodujo ocho fallos relacionados con listas ajenas, reenvíos y persistencia parcial.
- Se probaron POST de formulario y JSON, errores 400 sin escrituras ni correo, contactos previos, usuarios compartidos y campos de empresa o privilegios que el remitente no puede imponer. Se simuló primero la lista ajena y después la propia. Cada reenvío válido conserva su mensaje sin duplicar la afiliación ni reactivar vínculos inactivos. La falta de lista local conserva el éxito.
- Se provocaron errores al crear el contacto y al insertar el vínculo después del mensaje. Se comprobó la reversión de datos nuevos y un reintento con registros anteriores. El fallo de newsletter-form devuelve JSON 500. Con destinatario configurado, el buzón en memoria recibió un único aviso. El correo sintético del remitente no apareció en el aviso ni en el contexto de error. Sin destinatario no se envió aviso.
- La regresión completa pasó en SQLite en memoria y MySQL aislado con 249 pruebas y 1.728 aserciones en cada motor. El servidor de pruebas se cerró.
- Para repetir en la copia de pruebas sin configuración compartida, ejecutar vendor/bin/phpunit --filter Wp y después la suite completa en cada motor, con correo en memoria y red externa bloqueada. Los archivos PHP probados coinciden por hash con los de la rama. No se modificaron rutas, interfaz, compilaciones, esquema ni dependencias.

## Límites

Felipao sigue aceptando un correo mal formado y puede fallar si falta. Se preservó por decisión expresa. El registro en listas desde WordPress mantiene la lógica previa de consentimiento y no activa usuarios ni modifica accept_emails. No se probó la entrega a un proveedor de correo ni la concurrencia de envíos simultáneos. No se corrigieron vínculos o registros parciales históricos.
