# Documento de Requerimientos Funcionales

## Sistema de Gestión de Transporte y Encomiendas — v3

**Origen:** análisis exhaustivo del sistema `system_brayan_v1` (Laravel 11 + Livewire + MaryUI).
**Destino:** reimplementación en `system_brayan_v3` (Laravel 13 + Inertia.js + React + TypeScript + shadcn/ui).
**Fecha:** 2026-09-02

---

## 1. Introducción y alcance

Este documento describe los requerimientos funcionales del sistema de gestión para una empresa de transporte de carga/encomiendas que opera con múltiples sucursales (agencias). El sistema abarca todo el ciclo de vida de un envío (registro, despacho, recepción, entrega, retorno), la operación de caja por usuario, la facturación electrónica ante SUNAT (Perú), reportes gerenciales/contables, y un frontend público institucional con rastreo de envíos.

El documento se basa en el análisis funcional completo de la versión v1 (ya en producción) y sirve como base para la reimplementación en v3, sobre una arquitectura nueva (Inertia + React) manteniendo el mismo backend en Laravel.

### 1.1 Módulos cubiertos

| #   | Módulo                                                                        | Prioridad de implementación          |
| --- | ----------------------------------------------------------------------------- | ------------------------------------ |
| 1   | Autenticación y perfil de usuario                                             | Ya existe en v3 (Fortify) — ajustar  |
| 2   | Usuarios, roles y permisos                                                    | Alta (fundacional)                   |
| 3   | Configuración general (Empresa, Sucursales, Rutas, Vehículos, Transportistas) | Alta (fundacional)                   |
| 4   | Clientes                                                                      | Alta (fundacional)                   |
| 5   | Encomiendas / Paquetería (núcleo)                                             | Alta (core de negocio)               |
| 6   | Caja                                                                          | Alta (requisito para operar)         |
| 7   | Facturación electrónica SUNAT                                                 | Media-Alta                           |
| 8   | Reportes                                                                      | Media                                |
| 9   | Dashboard / Home                                                              | Media                                |
| 10  | Frontend público + tracking                                                   | Media-Baja                           |
| 11  | Bandejas de Mensajes y Reclamaciones                                          | Baja                                 |
| 12  | Generación de documentos PDF                                                  | Media-Alta (dependencia transversal) |
| 13  | Exportaciones a Excel                                                         | Media                                |

---

## 2. Requerimientos transversales (RT)

| ID    | Requerimiento                                                                                                                                                                                       |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RT-01 | El sistema debe soportar **múltiples sucursales** (agencias), y todos los datos operativos deben poder filtrarse/aislarse por sucursal.                                                             |
| RT-02 | Cada usuario pertenece a una sucursal; los usuarios sin rol administrativo global solo ven datos de su propia sucursal.                                                                             |
| RT-03 | El acceso a cada módulo y acción debe controlarse mediante **permisos granulares** asociados a roles (equivalente a Spatie Laravel-Permission).                                                     |
| RT-04 | Las operaciones que registran movimientos de dinero (registrar encomienda, entregar, cobrar) requieren que el usuario tenga una **caja abierta**; si no la tiene, debe ser redirigido a abrir caja. |
| RT-05 | Las operaciones de cobro concurrente deben protegerse con bloqueo transaccional (evitar doble cobro de una misma encomienda).                                                                       |
| RT-06 | Las credenciales sensibles (API externas, certificados SUNAT) deben configurarse vía `.env` / base de datos administrable, nunca hardcodeadas en el código fuente.                                  |
| RT-07 | El sistema debe permitir imprimir documentos en dos formatos: térmico 80mm y A4.                                                                                                                    |
| RT-08 | Los montos deben calcularse con IGV 18% (Perú) y redondeo a 2 decimales, de forma consistente en todos los módulos.                                                                                 |

---

## 3. Módulo: Usuarios, Roles y Permisos

### 3.1 Descripción

Administración de cuentas internas del sistema y control de acceso basado en roles con permisos granulares por módulo/acción.

### 3.2 Requerimientos funcionales

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                  |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| RF-USR-01 | CRUD de usuarios: nombre, email, contraseña, sucursal asignada, rol asignado, estado activo/inactivo.                                                                                                                                                                                                                          |
| RF-USR-02 | Activar/desactivar usuario sin eliminarlo (borrado lógico funcional, no elimina histórico).                                                                                                                                                                                                                                    |
| RF-USR-03 | CRUD de roles con selección de permisos mediante checklist agrupado por módulo.                                                                                                                                                                                                                                                |
| RF-USR-04 | Catálogo de permisos organizado por módulo: caja, configuración (ruta, sucursal, vehículo, transportista, usuario, rol, empresa), menú, reportes, encomiendas (customer, register, send, receive, deliver, record, home, return, manifiesto), facturación (ticket, invoice, despacho, notas), mensajería frontend, tutoriales. |
| RF-USR-05 | Roles predefinidos de referencia: **SuperAdmin** (proveedor del software, todos los permisos), **Administrador** (dueño del negocio, todos los permisos del negocio), **Admin sucursal** (permisos operativos sin acceso a configuración global).                                                                              |
| RF-USR-06 | Al crear una sucursal nueva, generar automáticamente un usuario administrador de esa sucursal.                                                                                                                                                                                                                                 |
| RF-USR-07 | Middleware de autorización a nivel de ruta/endpoint según permiso, y ocultamiento de opciones de menú/UI según permisos del usuario autenticado.                                                                                                                                                                               |

---

## 4. Módulo: Configuración General

### 4.1 Empresa

| ID        | Requerimiento                                                                                                                                                                                   |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-CFG-01 | Mantenimiento de los datos únicos de la empresa: RUC (11 dígitos), razón social, nombre comercial, dirección, ubigeo, contacto, cuenta bancaria, número MTC.                                    |
| RF-CFG-02 | Carga de logotipo de la empresa.                                                                                                                                                                |
| RF-CFG-03 | Configuración de credenciales de facturación electrónica: usuario y clave SOL, certificado digital (.pfx/.pem), credenciales de API de Guías de Remisión Electrónica (client_id/client_secret). |
| RF-CFG-04 | Selector de ambiente SUNAT: pruebas (beta) / producción.                                                                                                                                        |

### 4.2 Sucursales

| ID        | Requerimiento                                                                                                                                                                                                                                   |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-CFG-05 | CRUD de sucursales: código único, código SUNAT, IGV aplicable, series de comprobantes propias (factura, boleta, guía de remisión, notas de crédito/débito por tipo), ubicación completa, contacto, color identificador, estado activo/inactivo. |

### 4.3 Rutas (configuración de envíos entre sucursales)

| ID        | Requerimiento                                                                                                                                      |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-CFG-06 | Configurar rutas habilitadas de envío entre sucursal origen (la del usuario) y sucursales destino, asignando vehículo y transportista por defecto. |
| RF-CFG-07 | Solo puede existir una ruta activa por combinación origen-destino.                                                                                 |
| RF-CFG-08 | Al ejecutar un envío masivo por una ruta, dicha ruta se desactiva automáticamente y debe reconfigurarse antes del siguiente envío.                 |

### 4.4 Vehículos

| ID        | Requerimiento                                                                                                                                                                              |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| RF-CFG-09 | CRUD de vehículos: placa (única), marca, modelo, tipo, color, dimensiones, peso bruto/neto, fotos, datos MTC (nro. circulación, código emisor, nro. autorización), estado activo/inactivo. |

### 4.5 Transportistas / Choferes

| ID        | Requerimiento                                                                                                               |
| --------- | --------------------------------------------------------------------------------------------------------------------------- |
| RF-CFG-10 | CRUD de transportistas: tipo de documento, DNI (único), licencia de conducir (única), nombre, tipo, estado activo/inactivo. |

---

## 5. Módulo: Clientes

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                   |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-CLI-01 | CRUD de clientes: tipo de documento (DNI/RUC/otro), número de documento, nombre/razón social, teléfono, email, dirección, ubigeo, estado activo/inactivo.                                                                                                                                                                       |
| RF-CLI-02 | Búsqueda y filtro por código, nombre o email, con listado paginado.                                                                                                                                                                                                                                                             |
| RF-CLI-03 | Autocompletado de datos de cliente mediante consulta a servicio externo de validación de DNI/RUC (RENIEC/SUNAT vía proveedor de terceros) cuando el documento no existe en el sistema; creación automática del registro tras la consulta. La integración debe ser configurable (URL/credenciales) desde `.env`, no hardcodeada. |
| RF-CLI-04 | Un mismo cliente puede participar en una encomienda con hasta tres roles distintos: remitente, destinatario y cliente de facturación.                                                                                                                                                                                           |

---

## 6. Módulo: Encomiendas / Paquetería (núcleo del sistema)

### 6.1 Modelo de datos

Entidad `Encomienda` con: código único correlativo por sucursal, usuario que registra, transportista y vehículo asignados, remitente, destinatario y cliente de facturación (los tres como `Customer`), sucursal origen y destino, direcciones/ubigeos de partida y llegada, cantidad de bultos, monto total, descuento aplicado y motivo, referencias a comprobantes generados (ticket/boleta-factura/guía), fechas de cada etapa del ciclo de vida, estado de pago, tipo de pago (contado/crédito), método de pago, tipo de comprobante, estado de crédito, documentos de traslado adjuntos, glosa/observaciones, estado operativo, PIN de entrega, flags de transbordo / entrega a domicilio / con retorno.

### 6.2 Estados del ciclo de vida

`REGISTRADO → ENVIADO → RECIBIDO → ENTREGADO`, con variante `RETORNADO` cuando una entrega a domicilio no se concreta.

### 6.3 Requerimientos funcionales

#### Registro de encomienda

| ID        | Requerimiento                                                                                                                                                                                                                                                                            |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-01 | Wizard de registro en pasos: (1) datos del remitente, (2) datos del destinatario, (3) detalle de paquetes/bultos, (4) datos de facturación y forma de pago, (5) documentos de traslado adjuntos (opcional).                                                                              |
| RF-ENC-02 | Búsqueda de remitente/destinatario por documento con autocompletado externo (ver RF-CLI-03) y edición de dirección/teléfono en el momento.                                                                                                                                               |
| RF-ENC-03 | Si la entrega es a domicilio, la dirección del destinatario es obligatoria.                                                                                                                                                                                                              |
| RF-ENC-04 | Registro de líneas de paquete: unidad de medida (catálogo SUNAT), descripción, peso, cantidad, precio unitario, con cálculo de subtotal por línea y total general.                                                                                                                       |
| RF-ENC-05 | Selección de cliente de facturación (por defecto el remitente), estado de pago (pagado / contra-entrega), tipo de comprobante (ticket/boleta/factura) y método de pago.                                                                                                                  |
| RF-ENC-06 | Reglas de validación: comprobante tipo Factura exige cliente con RUC; modalidad "contra entrega" fuerza comprobante=Ticket, método de pago=Efectivo, cliente de facturación=destinatario, y tipo de pago=Crédito (genera cuenta por cobrar).                                             |
| RF-ENC-07 | Registro opcional de documentos de traslado relacionados (factura/boleta/guía propia/guía de transportista) con RUC del emisor; su presencia (o comprobante ≠ Ticket) determina si se debe emitir Guía de Remisión Electrónica.                                                          |
| RF-ENC-08 | Confirmación de registro mediante doble ingreso de PIN de 3 dígitos (autogenerado); si la entrega es a domicilio, el PIN se fija en un valor conocido para el flujo de entrega.                                                                                                          |
| RF-ENC-09 | Al confirmar el registro: generar código correlativo, persistir encomienda y paquetes, registrar el ingreso en caja (si no es contra-entrega), y disparar automáticamente la emisión de comprobantes (ticket siempre; boleta/factura según lo seleccionado; guía de remisión si aplica). |
| RF-ENC-10 | Exigir caja abierta y al menos una ruta activa configurada para la sucursal antes de permitir registrar.                                                                                                                                                                                 |

#### Envío de paquetes (despacho en lote)

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                             |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-11 | Listado filtrable (fecha, texto) de encomiendas en estado Registrado/Retornado de la sucursal, con selección múltiple para despacho en lote.                                                                                                                                                                                              |
| RF-ENC-12 | Permitir editar una encomienda antes de enviarla (solo si el comprobante es Ticket y sigue en Registrado/Retornado): destinatario, dirección, modalidad de entrega, y líneas de paquete.                                                                                                                                                  |
| RF-ENC-13 | Envío masivo: cambia estado a Enviado, registra fecha de envío, asigna vehículo/transportista de la ruta configurada (detectando transbordo si difieren del vehículo/transportista original de alguna encomienda), genera un registro de **Manifiesto** con la lista de encomiendas incluidas, y desactiva la ruta usada (ver RF-CFG-08). |
| RF-ENC-14 | Exportar a Excel el manifiesto recién generado.                                                                                                                                                                                                                                                                                           |

#### Recepción de paquetes

| ID        | Requerimiento                                                                                                                                                                                    |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| RF-ENC-15 | Listado filtrable de encomiendas en estado Enviado dirigidas a la sucursal del usuario, con selección múltiple para confirmar recepción en lote (cambia a estado Recibido + fecha de recepción). |

#### Entrega en agencia

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                                            |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-16 | Validación de identidad: documento del destinatario + PIN antes de permitir la entrega (excepto domicilio).                                                                                                                                                                                                                                              |
| RF-ENC-17 | Si el estado de pago ya es "Pagado", marcar directamente como Entregado.                                                                                                                                                                                                                                                                                 |
| RF-ENC-18 | Si es contra-entrega/crédito, abrir flujo de cobro: validar cliente de facturación y tipo de comprobante, permitir aplicar descuento (registrando el egreso correspondiente en caja), registrar el ingreso en caja de forma idempotente, y emitir el comprobante boleta/factura si corresponde — todo dentro de una transacción con bloqueo (ver RT-05). |

#### Entrega a domicilio

| ID        | Requerimiento                                                                                                                                                                  |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| RF-ENC-19 | Mismo flujo que entrega en agencia mas manejo específico de encomiendas marcadas para entrega a domicilio (`isHome`), incluyendo cobro con descuento y emisión de comprobante. |

#### Retorno de paquetes

| ID        | Requerimiento                                                                                                                                                                                                                                                                       |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-20 | Para encomiendas a domicilio no entregadas y marcadas para retorno: verificar identidad del destinatario, invertir sucursal origen/destino, marcar estado Retornado, y reingresarla al flujo de envío como si fuera nueva (requiere ruta activa configurada en la sucursal actual). |
| RF-ENC-21 | Permitir decidir el destino del retorno: reintento a domicilio o entrega en agencia.                                                                                                                                                                                                |

#### Historial y consultas

| ID        | Requerimiento                                                                                                                                         |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-22 | Historial de encomiendas entregadas de la sucursal, filtrable por fecha y texto, con vista de detalle.                                                |
| RF-ENC-23 | Historial de manifiestos generados (como sucursal origen o destino), con exportación a Excel del detalle (separado en agencia / domicilio / retorno). |

#### Cuentas por cobrar

| ID        | Requerimiento                                                                                                                                                                                                                            |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-ENC-24 | Módulo de cobro de encomiendas a crédito pendientes, independiente del flujo de entrega, con filtros por sucursal (restringido según rol), rango de fechas, estado de encomienda, estado de crédito, método de pago y texto de búsqueda. |
| RF-ENC-25 | Registrar el cobro (con posibilidad de descuento) actualizando estado de crédito a "Cancelado", registrando en caja, y emitiendo/actualizando el comprobante correspondiente — con bloqueo transaccional.                                |
| RF-ENC-26 | Exportar a Excel el listado de cuentas por cobrar filtrado.                                                                                                                                                                              |

---

## 7. Módulo: Caja

| ID        | Requerimiento                                                                                                                                                                                                                      |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-CAJ-01 | Apertura de caja por usuario con monto inicial; solo puede existir una caja activa por usuario a la vez.                                                                                                                           |
| RF-CAJ-02 | Registro de ingresos y egresos manuales con tipo (devolución/efectivo/ticket/otros), método de pago y descripción libre.                                                                                                           |
| RF-CAJ-03 | Registro automático de ingresos/egresos generados por otros módulos (registro de encomienda, entregas, cobros, descuentos aplicados).                                                                                              |
| RF-CAJ-04 | Cierre de caja: calcular automáticamente el monto de cierre esperado (apertura + ingresos en efectivo − egresos en efectivo) y validar que coincida exactamente con el monto declarado por el usuario antes de permitir el cierre. |
| RF-CAJ-05 | Panel de estadísticas en vivo de la caja activa: total ingresos/egresos, desglose por método de pago, saldo en efectivo, número de movimientos.                                                                                    |
| RF-CAJ-06 | Historial paginado de cajas (aperturas/cierres) del usuario, con impresión en PDF (formato 80mm) del reporte de caja.                                                                                                              |

---

## 8. Módulo: Facturación Electrónica (SUNAT — Perú)

### 8.1 Tickets internos

| ID        | Requerimiento                                                                                                             |
| --------- | ------------------------------------------------------------------------------------------------------------------------- |
| RF-FAC-01 | Emitir automáticamente un ticket interno (no electrónico) al registrar cualquier encomienda, como constancia de servicio. |
| RF-FAC-02 | Listado de tickets filtrable (fecha, forma de pago, texto) e impresión en 80mm/A4.                                        |

### 8.2 Boletas y Facturas electrónicas

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                  |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| RF-FAC-03 | Emisión manual de boleta/factura desde cero o precargada desde una encomienda existente: cliente (con autocompletado), tipo de documento, tipo de operación (venta interna / sujeta a detracción), moneda, forma de pago, líneas de detalle con cálculo de IGV 18% y totales.                                                  |
| RF-FAC-04 | Reglas: Factura no admite cliente con DNI; Boleta no admite operación de detracción; detracción exige monto ≥ S/400 y calcula automáticamente 4% + cuenta bancaria de detracción.                                                                                                                                              |
| RF-FAC-05 | Correlativo automático por serie/sucursal según tipo de documento.                                                                                                                                                                                                                                                             |
| RF-FAC-06 | Listado/gestión de comprobantes: filtros (fecha, forma de pago, texto), exportación a Excel con totales, generación y descarga de XML firmado, envío individual y en bloque a SUNAT, obtención y descarga del CDR, consulta de estado/errores.                                                                                 |
| RF-FAC-07 | Impresión en 80mm/A4 con código QR de verificación SUNAT.                                                                                                                                                                                                                                                                      |
| RF-FAC-08 | **Anulación de comprobantes**: solo aplicable a comprobantes aceptados, no anulados previamente, y dentro de 7 días calendario desde su emisión; requiere motivo (mínimo 4 caracteres); Facturas → comunicación de baja individual; Boletas → resumen diario de baja; ambos como proceso asíncrono con consulta de ticket/CDR. |

### 8.3 Notas de crédito

| ID        | Requerimiento                                                                                                                                         |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-FAC-09 | Emisión de nota de crédito referenciando una factura/boleta existente, con motivo (catálogo SUNAT), recálculo de IGV/totales y correlativo por serie. |
| RF-FAC-10 | Listado/gestión con las mismas capacidades de envío/consulta SUNAT que boletas/facturas (RF-FAC-06), e impresión 80mm/A4.                             |

### 8.4 Guías de Remisión — Transportista

| ID        | Requerimiento                                                                                                                                                                                                                                            |
| --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-FAC-11 | Generación automática de guía de remisión electrónica (tipo "Transportista") cuando una encomienda tiene documentos de traslado adjuntos o su comprobante no es Ticket.                                                                                  |
| RF-FAC-12 | Captura de datos completos de transporte: remitente, destinatario, pago de flete, punto de partida/llegada, datos de chofer y vehículo, peso total, modalidad y motivo de traslado (catálogos SUNAT).                                                    |
| RF-FAC-13 | Listado/gestión: filtros (sucursal, fecha, texto), generación/descarga de XML, envío asíncrono vía API de Guías de Remisión Electrónica, actualización de estado por consulta de ticket, edición manual de ticket, envío en bloque, exportación a Excel. |
| RF-FAC-14 | Impresión 80mm/A4 con QR de verificación.                                                                                                                                                                                                                |

### 8.5 Catálogos e integración SUNAT

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                                                                                                          |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-FAC-15 | Mantener catálogos SUNAT precargados (unidades de medida, motivos de nota de crédito, bienes/servicios sujetos a detracción, ubigeo) usados como listas desplegables en toda la facturación.                                                                                                                                                                                                                           |
| RF-FAC-16 | Servicio de integración SUNAT (equivalente a Greenter) que construya los documentos electrónicos a partir de los datos del sistema, gestione certificado digital y credenciales, firme XML, envíe a SUNAT (síncrono para factura/boleta/nota; asíncrono con ticket para guías y anulaciones) y procese las respuestas (CDR/errores). Debe soportar doble ambiente (pruebas/producción) según configuración de empresa. |

---

## 9. Módulo: Reportes

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                                                                                                                     |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-REP-01 | **Reporte de Encomiendas**: listado detallado filtrable por sucursal (según rol), rango de fechas, estado de encomienda, estado de pago, método de pago, tipo de comprobante y texto; vista de detalle; acceso directo a emisión de comprobante; exportación a Excel.                                                                                                                                             |
| RF-REP-02 | **Reporte Contable**: registro cronológico unificado de comprobantes (facturas/boletas + notas de crédito con signo negativo), filtrable por sucursal, rango de fechas (por defecto mes actual), tipo de documento y estado SUNAT; totales agregados (base, IGV, ventas) excluyendo anulados; incluye la acción de anulación de comprobantes (RF-FAC-08); exportación a Excel.                                    |
| RF-REP-03 | **Registro de Ventas**: formato mensual tipo PLE/SUNAT a nivel de línea de detalle, con columnas normalizadas (fechas, tipo de documento, serie/número, cliente, artículo, montos desagregados por tipo de afectación IGV, ISC, otros tributos, referencia a documento afectado, forma de pago, estado SUNAT); filtro por mes, sucursal y origen (facturas/notas/todos); exportación a Excel con formato oficial. |

---

## 10. Módulo: Dashboard / Home

| ID        | Requerimiento                                                                                                                                              |
| --------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-DSH-01 | Panel de indicadores con filtro de periodo (año/mes/día) y rango de fechas personalizado.                                                                  |
| RF-DSH-02 | KPIs: total de encomiendas, monto total recaudado, entregadas, en proceso — restringidos a la sucursal del usuario (salvo roles administrativos globales). |
| RF-DSH-03 | Gráfico de evolución del monto recaudado en el periodo.                                                                                                    |
| RF-DSH-04 | Gráfico de distribución Contado vs. Crédito.                                                                                                               |
| RF-DSH-05 | Gráfico de cantidad de encomiendas por estado operativo.                                                                                                   |
| RF-DSH-06 | Gráfico de recaudación por método de pago.                                                                                                                 |
| RF-DSH-07 | Galería de video-tutoriales del sistema.                                                                                                                   |
| RF-DSH-08 | Aviso de vencimiento de suscripción/licencia del sistema (banner o modal, con opción de cerrar).                                                           |

---

## 11. Módulo: Frontend Público

| ID        | Requerimiento                                                                                                                                                                                                                                                                                                             |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-WEB-01 | Sitio institucional público (home, nosotros, servicios con subpáginas por tipo de servicio, términos y políticas, agencias, tarifario, terminales).                                                                                                                                                                       |
| RF-WEB-02 | **Rastreo de envíos** (página pública + endpoint API): búsqueda por código de guía + documento de remitente o destinatario, retorna estado actual, sucursal origen/destino, dirección de envío (si es a domicilio) y fecha de cada hito del ciclo de vida. El endpoint API debe tener limitación de tasa (rate limiting). |
| RF-WEB-03 | Formulario público de contacto (nombre, email, teléfono, motivo, mensaje, aceptación de políticas).                                                                                                                                                                                                                       |
| RF-WEB-04 | Formulario público de Libro de Reclamaciones (datos del reclamante, tipo, producto/servicio, monto reclamado, descripción, aceptación de políticas).                                                                                                                                                                      |

---

## 12. Módulo: Bandejas administrativas

| ID        | Requerimiento                                                                                                     |
| --------- | ----------------------------------------------------------------------------------------------------------------- |
| RF-ADM-01 | Bandeja de mensajes de contacto recibidos desde el sitio público, con marca de leído/no leído y vista de detalle. |
| RF-ADM-02 | Bandeja de reclamaciones recibidas desde el sitio público, con la misma mecánica.                                 |

---

## 13. Módulo: Generación de Documentos (PDF)

| ID        | Requerimiento                                                                                                                                               |
| --------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-DOC-01 | Generar en PDF (formato térmico 80mm y A4): ticket, boleta/factura, guía de remisión, nota de crédito — todos con código QR de verificación cuando aplique. |
| RF-DOC-02 | Generar sticker/etiqueta A5 de encomienda con código QR, para adherir al bulto.                                                                             |
| RF-DOC-03 | Generar documento de declaración/constancia de envío por encomienda.                                                                                        |
| RF-DOC-04 | Generar reporte de caja en PDF (formato 80mm).                                                                                                              |

---

## 14. Módulo: Exportaciones a Excel

| ID        | Requerimiento                                               |
| --------- | ----------------------------------------------------------- |
| RF-XLS-01 | Exportar reporte de encomiendas seleccionadas/filtradas.    |
| RF-XLS-02 | Exportar reporte contable unificado con totales.            |
| RF-XLS-03 | Exportar registro de ventas mensual en formato oficial.     |
| RF-XLS-04 | Exportar listado de boletas/facturas con totales.           |
| RF-XLS-05 | Exportar detalle de manifiesto (agencia/domicilio/retorno). |
| RF-XLS-06 | Exportar listado de guías de remisión de transportista.     |

---

## 15. Modelo de datos (entidades principales identificadas)

`companies`, `sucursals`, `sucursal_configurations`, `vehiculos`, `transportistas`, `customers`, `users`, `roles`, `permissions` (+ tablas pivote), `encomiendas`, `encomienda` detalle de paquetes, `manifiestos`, `cajas`, `entry_cajas`, `exit_cajas`, `tickets` + detalle, `invoices` + detalle, `notes` + detalle, `despatches` + detalle, `messages`, `reclamacions`, `subscription_notices`, catálogos SUNAT (`sunat_03`, `sunat_09`, `sunat_54`, `ubigeo`, etc.).

---

## 16. Consideraciones de arquitectura para v3

- v3 usa **Inertia.js + React + TypeScript** en lugar de Livewire/Blade: cada componente Livewire de v1 debe traducirse a un controlador Laravel (o Form Request) que responde con `Inertia::render` + una página/componente React equivalente, en lugar de una clase Livewire.
- Los formularios de múltiples pasos (wizard de registro de encomienda) deben implementarse como estado de React (o una librería de manejo de formularios) que envía la petición final al backend, replicando las validaciones de RF-ENC-01 a RF-ENC-09.
- Reemplazar Spatie-permission (si no está instalado) para roles/permisos; Laravel Fortify ya cubre RF de autenticación (login, 2FA, passkeys) por lo que **no es necesario reimplementar ese módulo**, solo extender el modelo `User` con `sucursal_id` y rol.
- Mantener las mismas librerías de dominio (Greenter para SUNAT, maatwebsite/excel, dompdf/mpdf, simple-qrcode) ya que resuelven requisitos legales específicos de Perú difíciles de sustituir.
- Se recomienda migrar la base de datos de SQLite (actual en v3) a MySQL/MariaDB para producción, dado el volumen transaccional y el uso de bloqueos (`lockForUpdate`) que requiere InnoDB.

---

## 17. Riesgos y deuda técnica heredada de v1 (a corregir en v3)

| ID    | Observación                                                                                                                                                                                                                                  |
| ----- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RG-01 | Credencial del proveedor externo de consulta DNI/RUC (`facturalahoy.com`) estaba embebida en código fuente — debe migrarse a variables de entorno.                                                                                           |
| RG-02 | Componentes de reporte `CustomerReport`, `FacturacionReport` y el módulo `EncomiendaPagar` (pagos a transportistas) existían como placeholders sin lógica ni ruta en v1 — evaluar con el negocio si deben implementarse en v3 o descartarse. |
| RG-03 | Función de "resumen diario"/búsqueda de resumen de boletas en v1 contenía código de depuración (`dd()`) y estaba inconclusa.                                                                                                                 |
| RG-04 | Existían clases de exportación duplicadas (`GuiaTransportista` vs `GuiaTransportistaExport`) — limpiar en v3.                                                                                                                                |
