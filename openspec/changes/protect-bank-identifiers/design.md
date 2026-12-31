## Decisions
Compartir la preparación y las reglas de los dos FormRequest. Quitar espacios y guiones ASCII y convertir letras ASCII a mayúsculas. Expandir SWIFT de ocho caracteres antes de validar unicidad. Aplicar los índices globales incluyendo bajas y excluir únicamente el modelo enlazado por la ruta. Actualizar solo claves validadas presentes. Retirar los límites de longitud bruta de ambos campos React para no cortar valores pegados.
## Risks
Un texto formado solo por guiones no equivale a una orden de borrado. Rechazarlo al igual que otros formatos inválidos. Conservar los mutadores para no cambiar importaciones. El control de formato no verifica registros externos ni dígitos de control.
