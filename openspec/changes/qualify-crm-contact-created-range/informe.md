# 14.1.I.2 · Corrección independiente de Alta

El listado real antes de la extracción devolvió HTTP 500 al usar adhoc.created_between. SQLite confirmó que created_at era ambiguo en la unión de users y crm_contacts. El filtro normal y la columna presentada ya usaban la fecha de la persona. Tras comprobar la [extracción equivalente](../extract-crm-contact-filters/informe.md) se calificó únicamente users.created_at.

[CrmContactsIndexCreatedAtTest](../../../tests/Feature/CrmContactsIndexCreatedAtTest.php) usa filas en 00:00:00 y 23:59:59 y otras un segundo fuera de ambos límites. Los vínculos tienen fechas deliberadamente opuestas. Se compararon los IDs ordenados con los esperados en contactos y leads, listado y exportación, para un día completo y cada extremo abierto.

El grupo de seis archivos descrito en la extracción pasó con 31 pruebas y 856 aserciones incluida la sonda temporal. En el JSON comparado solo cambió el calificador users de created_at. Se mantuvieron controles, parámetros y los otros once filtros. La ejecución final sin sondas pasó con 30 pruebas y 855 aserciones. Se contrastaron por SHA-256 los cinco archivos PHP con la copia ensayada. No se ejecutaron MySQL, navegador ni la rama completa. Sin migraciones ni cambios en cliente o datos históricos.
