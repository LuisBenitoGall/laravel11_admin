## Context
stock_movements describe tipos globales, sin company_id, producto ni cantidad. La configuración stock_management pertenece a productos de cada empresa. StockController no implementa operaciones de inventario.
## Decisions
Probar con dos empresas sintéticas. Mantener el requisito de módulo stocks y los permisos por acción. Comparar los atributos de productos antes y después. No introducir movimientos físicos, saldos ni recálculos.
## Risks
Las explicaciones se almacenan serializadas. El modelo y las opciones de la interfaz representan el signo de forma distinta. El tratamiento de duplicados puede variar entre motores.
Conservar por decisión expresa los signos incompatibles del formulario y del modelo. Probar consultas vacías y documentar el fallo de las lecturas con datos, ya que chk_sm_sign impide insertar los signos esperados por la vista y separar la comprobación de persistencia del alta de la validación del formulario. No introducir traducción de signos ni migraciones.
