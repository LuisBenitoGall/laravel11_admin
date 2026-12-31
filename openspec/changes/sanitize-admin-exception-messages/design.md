## Decisions
Registrar operación, clase de excepción, nombre de archivo sin ruta y línea. Evitar el mensaje bruto, las trazas con argumentos y los datos aportados al formulario. Conservar los canales JSON y de sesión.
## Risks
Distinguir excepciones imprevistas de errores de negocio conocidos. Verificar los resultados con fallos sintéticos y una base desechable.

Se conserva el atributo interno de MarketingList y su persistencia. Se mantiene la reversión por fila con el número y los datos de corrección. La validación de identidad se procesa antes de la transacción y conserva su mensaje.
