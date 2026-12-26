## Context
EnsureCurrentCompany y CompanyResource protegen parámetros de ruta. Las referencias en el cuerpo de los formularios requieren comprobación propia. El contrato de cost-center-edit conserva onSuccess.
## Goals / Non-Goals
Respetar empresa activa incluso para Super Admin. Sin cambiar la empresa por parámetros, corregir datos históricos o ampliar permisos.
## Decisions
Probar primero los controles comunes. Validar identificadores contra la empresa de sesión y excluir bajas lógicas. Mantener el contrato de guardado de las fichas compartidas y los formatos de FormData.
## Risks / Trade-offs
Un centro histórico ajeno no debe volver a vincularse. Los enlaces de terceros no autorizan consultar otra empresa.
## Migration Plan
Sin migraciones. Revertir el cambio de código de forma aislada y conservar el inventario de riesgos si se detecta regresión.
