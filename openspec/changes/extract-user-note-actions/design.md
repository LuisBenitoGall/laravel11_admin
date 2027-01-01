## Decisions
Una instancia del hook por panel, con la clave de empresa activa, contacto y actor. Mantener el autor de usuario y las traducciones específicas. Compartir solo la prueba de navegador antes de 14.1.J.
## Risks
UserNoteResource no identifica las notas sin empresa. Conservar los controles actuales y verificar la protección de escritura en MySQL y el tratamiento del rechazo en React.
