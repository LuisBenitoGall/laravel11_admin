## Context
La pertenencia a varias empresas no cambia el contexto activo. owner_id y created_by son independientes.

## Decisions
Una política común para PUT, DELETE y sus controles usa el titular persistido. Mantener edit para abrir, consultar contactos y cambiar estado. El GET autorizado sigue creando o restaurando la empresa vinculada. La conversión mantiene su control de identidad y empresa sin añadir permisos por destino.

## Risks
Un titular con update.own sin edit no accede al formulario. La conversión mantiene la diferencia entre interfaz y servidor. Verificar ambos límites y denegaciones sin escrituras.

## Excepción de la ficha compartida
Por decisión expresa, companies.update mantiene sus propias comprobaciones de permiso, empresa y vínculo, sin exigir update ni update.own de CRM. Al recibir crm_account_id puede sincronizar nombre, nombre comercial, correo, centro de coste y tipo de negocio aun sin ser titular. La política de esta fase cubre las acciones propias de cuentas CRM.
