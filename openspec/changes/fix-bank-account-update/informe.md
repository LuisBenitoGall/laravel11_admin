# Corrección bancaria de 10.2

El controlador guardaba los datos dentro de una transacción y después consultaba $request sin capturarlo en la clausura. La prueba de edición sin enviar featured reprodujo HTTP 500. La selección positiva ya se procesaba mediante markAsFeatured.

Se comprueba la presencia de la clave en el array validado, disponible en la transacción. Si se omite se conserva la selección. Al enviar falso se desmarca y al enviar verdadero se mantiene el procedimiento existente. No se modifica la generación de IBAN, el control de permisos ni la empresa activa.

BankAccountUpdateTest usa cuentas sintéticas de dos empresas y un administrador ordinario. Comprueba redirección, persistencia de los dígitos editados, selección, omisión y desactivación, además de la conservación de la cuenta principal ajena. Repetir con `php vendor/bin/phpunit --do-not-cache-result --filter BankAccountUpdateTest` únicamente en la copia de pruebas aislada.

La regresión completa conjunta pasó en SQLite en memoria y MySQL desechable con 279 pruebas y 3.449 aserciones por motor. Se verificó el cierre del puerto de pruebas.
