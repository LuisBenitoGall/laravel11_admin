## Context
Se contrastan routes/api.php, wp-newsletter-form y los contratos anteriores de contacto, newsletter y Felipao. El usuario se comparte entre empresas y el contacto pertenece a una empresa.

## Goals / Non-Goals
Aislar la persistencia, evitar vínculos repetidos y preservar cada mensaje. No cambiar el consentimiento, las reglas de Felipao ni la activación del usuario. No llamar a Brevo o WordPress.

## Decisions
El servidor conserva la empresa 1. Ningún campo del cliente decide el destino. Los slugs son contactos-newsletter y newsletter-envio. Las listas ausentes no impiden guardar. Un fallo de escritura revierte el envío completo. El aviso al administrador de newsletter-form se realiza tras revertir si hay destinatario configurado, sin incluir datos enviados ni texto de la excepción.

## Risks / Trade-offs
Un reintento válido registra otro mensaje. Felipao mantiene su comportamiento irregular con el correo por decisión expresa. La transacción no corrige datos anteriores.

## Migration Plan
Sin cambio de esquema. Para revertir recuperar el código de 7303cb8e.
