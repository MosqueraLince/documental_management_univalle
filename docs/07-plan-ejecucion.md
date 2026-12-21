# Plan de Ejecución MVP — Archivo Histórico Universitario

> **Regla de avance:** Se ejecuta **una tarea/HU a la vez**. Ninguna fase avanza a la siguiente si la suite de Pest v4 no pasa en verde (`./vendor/bin/sail artisan test`) y el código no está formateado (`./vendor/bin/sail bin pint --test`).

---

## Fase 0: Cimientos Técnicos y Base de Datos
*Objetivo: Dejar el entorno reproducible, las extensiones de PostgreSQL listas y los componentes compartidos de Filament v4 antes de tocar lógica de negocio.*

- [x] **T0.1 — Setup y verificación de entorno:** Confirmar Laravel 13, Filament v4, Pest v4 y PostgreSQL 16 operativos en Sail.
- [x] **T0.2 — Migración de motor PostgreSQL:** Habilitar `unaccent`, `pg_trgm`, función `immutable_unaccent(text)` y secuencias `doc_code_seq` / `loan_code_seq`.
- [x] **T0.3 — Contratos de Estado (Enums):** Crear `DocumentConditionEnum`, `DocumentAvailabilityEnum` y `LoanStatusEnum` implementando `HasLabel`, `HasColor` y `HasIcon` (solo Heroicons).
- [x] **T0.4 — Soporte UI compartido:** Crear `CommonActions` y `CommonColumns` base, y configurar grupos de navegación del panel (`Operación Diaria`, `Estructura Física`, `Configuración TRD`).
- [x] **T0.5 — Seeders base:** Crear usuario operario inicial y tabla/seeder de `holidays` (festivos de Colombia) + `HolidayResource` (Simple Resource).

**Criterio de salida Fase 0:** Panel Filament accesible, extensiones verificadas en test de BD y `HolidayResource` funcionando con tests.

---

## Fase 1: Épica 1 — Estructura Física y Catálogo Normativo (TRD)
*Objetivo: Construir las bases del cuarto de archivo y blindar las reglas de pertenencia RN-01, RN-02 y RN-03.*

- [x] **HU-1.1 — Oficinas productoras:** Migración `offices`, Modelo, Policy (bloqueo de borrado con dependencias), `OfficeResource` (Simple) y tests Pest.
- [x] **HU-1.2 — Tipos documentales (TRD):** Migración `document_types` (con `UK(office_id, trd_code)` y `UK(id, office_id)`), Modelo, Policy, `DocumentTypeResource` (Simple) y tests Pest.
- [x] **HU-1.3 y HU-1.4 — Estanterías, niveles y pertenencia por oficina:** Migraciones `shelves` y `shelf_levels`, Modelos, `ShelfResource` (Full) y validación de bloqueo al cambiar oficina de un nivel ocupado.
- [x] **T1.5 — Servicio de Pertenencia:** Implementar `BelongingValidationService` con tests unitarios exhaustivos cubriendo RN-01, RN-02, RN-03 y RN-04.
- [x] **HU-1.5 — Cajas físicas homogéneas:** Migración `boxes` (con FK compuesta a `document_types`), Modelo, `BoxResource` (Full) integrado con `BelongingValidationService` y tests Pest.

**Criterio de salida Fase 1:** Imposible registrar una caja fuera de la oficina de su sección o eliminar catálogos con hijos; 100% de tests en verde.

---

## Fase 2: Épica 2 — Catalogación, Material Suelto y Reubicaciones
*Objetivo: Habilitar el inventario real (~350–400 unidades) tanto en caja como suelto, controlando estado físico y traslados.*

- [x] **T2.1 — Esquema de documentos y traslados:** Migraciones `documents` (`folder_label` nullable, CHECK XOR `box_id` vs `shelf_level_id`, CHECK de coherencia `condition/availability = lost`, FKs compuestas, columna generada `search_vector` e índices) y `relocation_logs` (append-only con CHECK XOR).
- [x] **HU-2.1 y HU-2.2 — Catalogar en caja, material suelto y carga rápida:** `DocumentCatalogService` + `DocumentResource` (Full) con `DocumentForm` reactivo en cascada (Oficina -> Tipo -> Caja o Nivel suelto, `folder_label` opcional, estado por defecto `Bueno` y "Crear y crear otro" con Sticky Context) + alta rápida desde `BoxResource` (`DocumentsRelationManager`).
- [x] **HU-2.3 — Estado físico y control de extraviados:** Flujo de actualización de `condition` sincronizando `availability = lost`, bloqueando extravío directo si el documento está `on_loan` y restituyendo `in_archive` al salir de `lost` + tests de negocio y Livewire.
- [x] **HU-2.4 — Reubicación trazable (documento y caja):** `RelocationService` + acciones modales de reubicación en `DocumentResource` y `BoxResource` (motivo obligatorio, campos de ubicación bloqueados en edición directa) + vista de historial.

**Criterio de salida Fase 2:** Se catalogan documentos en caja y sueltos, y al mover una caja completa todos sus documentos reflejan la nueva coordenada con log inmutable.

---

## Fase 3: Épica 3 — Buscador Robusto y Localización Topográfica
*Objetivo: Resolver el dolor principal del stakeholder con búsqueda tolerante a errores y consulta inmediata de ubicación.*

- [x] **HU-3.1 — Búsqueda híbrida PostgreSQL:** Scope de búsqueda en `Document` combinando `search_vector` (`websearch_to_tsquery` en español) y `pg_trgm` (`word_similarity`) con ordenamiento por relevancia + tests con tildes, mayúsculas y typos.
- [x] **HU-3.2 — Filtros exactos y de rango combinados:** Filtros `AboveContent` en `DocumentsTable` (fecha exacta o rango Desde/Hasta, oficina, tipo documental, disponibilidad) usando índices B-Tree.
- [x] **HU-3.3 — Ruta topográfica y prevención de N+1:** Columna compuesta vía `CommonColumns` (`Estante · Nivel · Sección · Caja/Suelto · Carpeta opcional`), eager loading explícito en `DocumentsTable` y verificación de rendimiento de queries.

**Criterio de salida Fase 3:** Búsqueda tolerante a errores validada con casos reales en español y tabla principal sin problemas N+1.

---

## Fase 4: Épica 4 — Salidas Físicas, 5 Días Hábiles e Informe
*Objetivo: Controlar planillas de compromiso, vencimientos automáticos y exportación del informe de salidas.*

- [x] **T4.1 — Esquema y cálculo hábil:** Migración `document_loans` (índice único parcial `uq_active_loan_per_document` e índices de vencimiento) + `BusinessDayCalculator` con tests de fines de semana, festivos consecutivos y cambio de año.
- [x] **HU-4.1 y HU-4.2 — Registro de salida y bloqueo de no disponibles:** `DocumentLoanService` (transacción + `lockForUpdate`), acción contextual "Registrar salida" en `DocumentResource` y `DocumentLoanResource` con cálculo reactivo de `due_date`.
- [x] **HU-4.3 — Devolución y entrega de copia autenticada:** Acción modal de cierre de trámite en `DocumentLoanResource` restituyendo disponibilidad a `En bodega`.
- [x] **HU-4.4 — Alertas y pestañas de vencimiento:** Tabs en `ListDocumentLoans` (`Todas`, `Activas`, `Próximas a vencer`, `Vencidas`, `Cerradas`) ordenadas por `due_date ASC` + badge rojo de vencidos en menú lateral.
- [x] **HU-4.5 — Informe de salidas (PDF / Excel):** Instalar `barryvdh/laravel-dompdf` y `openspout/openspout`, implementar `LoanReportService`, plantilla Blade institucional y acción de exportación filtrable.

**Criterio de salida Fase 4:** Doble salida bloqueada en servicio y BD, vencimientos exactos a 5 días hábiles sin cron, y descarga funcional de informe PDF/Excel.

---

## Fase 5: Cierre MVP y Auditoría Final
*Objetivo: Pulir la experiencia diaria del operario y validar calidad integral antes de entrega.*

- [x] **T5.1 — Dashboard mínimo:** 2 widgets operativos (KPIs clave + tabla corta de salidas próximas a vencer/vencidas).
- [x] **T5.2 — Auditoría Políticas vs. UI:** Verificar en todos los Resources que ninguna acción prohibida por Policy se renderice.
- [x] **T5.3 — Checklist Pre-Merge:** Correr suite completa de Pest v4, verificar ausencia de N+1, probar flujo completo con datos realistas (seeder de muestra) y revisar `docs/` si hubo decisiones ajustadas en el camino.

---

## Fase 6: Refactor de Fechas Extremas, Carpetas (1..10) y Pulido UX
*Objetivo: Incorporar el feedback del stakeholder (fechas extremas en documentos, entidad `folders` hasta 10 por caja con rango híbrido manual/calculado y advertencia no bloqueante de desfase) junto con mejoras de UX operativa, estandarización de textos y accesibilidad.*

- [x] **T6.1 — Esquema PostgreSQL y modelos (`folders` + fechas extremas):** Migración para crear tabla `folders` (`folder_number` 1..10, `UK(box_id, folder_number)`, `UK(id, box_id)`, `start_date`/`end_date` nullable), migrar `documents` (`document_date` → `start_date`/`end_date`, `folder_number` → `folder_id` con FK compuesta `(folder_id, box_id)` y ajuste de `chk_document_location_xor`), añadir `from_folder_id`/`to_folder_id` en `relocation_logs`, crear modelo `Folder` + `FolderPolicy` y actualizar relaciones/factories.
- [x] **T6.2 — Servicios y reglas de dominio (RN-04, RN-09, RN-10):** Implementar lógica de carpetas (límite de 10 por caja, cálculo de rango efectivo manual vs. derivado, detección de desfase documento vs. carpeta) y actualizar `BelongingValidationService`, `DocumentCatalogService` y `RelocationService` con tests unitarios Pest v4.
- [x] **T6.3 — Gestión de carpetas en `BoxResource`:** Crear `FoldersRelationManager` en `BoxResource` (con indicador `X / 10`, distinción rango Manual vs. Calculado y bloqueo al llegar a 10), añadir columna `CARPETAS` (`X / 10`) y rango efectivo en `BoxesTable`, y bloquear `shelf_level_id` en edición (`disabledOn('edit')`) en `BoxForm` para alinear con RN-07.
- [x] **T6.4 — Refactor de `DocumentForm`, `DocumentsTable` y `RelocationActions`:** Reemplazar fecha única por `start_date` y `end_date` lado a lado, incorporar selector de `folder_id` + creación en caliente (`createOptionForm`) de carpeta y caja, advertencia accesible no bloqueante ante desfase de fechas, filtro por superposición de fechas, sublínea visible de préstamo en `DISPONIBILIDAD` y soporte de carpeta destino en `RelocationActions`.
- [x] **T6.5 — Estandarización UX, microcopy y accesibilidad global:** Eliminar códigos `RN-XX` de textos visibles en la UI, unificar encabezados y etiquetas a Sentence case, actualizar botones de cabecera a etiquetas inequívocos (`Nuevo documento`, `Nueva caja`, etc.), añadir `modalSubmitActionLabel` explícitos en todos los modales y deshabilitar selectores dependientes en cascada con placeholders dinámicos.
- [x] **T6.6 — Verificación integral Fase 6:** Actualizar seeders de muestra con carpetas y fechas extremas, ejecutar suite completa de Pest v4 en verde (`./vendor/bin/sail artisan test`), verificar ausencia de N+1 en `DocumentsTable` y `BoxesTable`, y formatear con Pint (`./vendor/bin/sail bin pint --test`).

---

## Fase 7: Usuarios, Segundo Rol (Monitor/Asistente) y Permisos Básicos
*Objetivo: Habilitar un segundo rol operativo con permisos granulares configurables por el administrador, sin paquetes externos.*

- [x] **T7.1 — Esquema y Enums de roles/permisos:** Migración en `users` (`role`, `permissions` jsonb, `is_active`), `UserRoleEnum`, `PermissionEnum` y helpers en `User` (`isAdmin()`, `hasPermission()`, `canAccessPanel()`).
- [x] **T7.2 — Policies y acciones contextuales:** Aplicar los 6 permisos en `DocumentPolicy`, `BoxPolicy`, `FolderPolicy`, `ShelfPolicy`, `OfficePolicy`, `DocumentTypePolicy`, `DocumentLoanPolicy`, nueva `UserPolicy` y acciones contextuales (`RelocationActions`, `registerLoan`, `closeLoan`, `exportReport`).
- [x] **T7.3 — Módulo `UserResource` (solo Administrador):** Simple Resource minimalista (`ManageUsers`, `UserForm`, `UsersTable`) con checkboxes de permisos, switch `Activo` y bloqueo de auto-desactivación/auto-degradación.
- [x] **T7.4 — Verificación integral Fase 7:** Tests Pest v4 cubriendo `HU-5.1` y `HU-5.2` + suite completa en verde y Pint limpio.