# **Especificación de Arquitectura — Sistema de Archivo Histórico Universitario (MVP)**

## **1\. Estilo Arquitectónico y Decisiones Base**

El sistema se diseñará como un **Monolito Modular en Capas** (Laravel 13 \+ Filament v4 \+ PostgreSQL 16 sobre Docker Sail). Al ser un aplicativo interno de 1 solo depósito y 1 operario, cualquier arquitectura distribuida o API desacoplada agregaría fricción sin valor operativo.

### **Decisiones Arquitectónicas Clave (ADRs iniciales)**

* **Panel Administrativo como única capa de presentación (Filament v4):** Toda la operación (catalogación, búsqueda, reubicaciones, salidas e informes) se resuelve con Livewire 4 a través de Filament v4, manteniendo desacopladas las clases Resource, Pages, Schemas y Tables.  
* **Descarte de** spatie/laravel-query-builder **en el MVP:** Aunque lo mencionaste como opción, QueryBuilder está pensado para construir filtros desde parámetros HTTP en APIs REST. En Filament v4, las tablas, filtros, ordenamientos y búsquedas operan directamente sobre el Builder de Eloquent (y Scopes del modelo) en servidor. Incluirlo aquí generaría código duplicado sin beneficio; si en Fase 2 se expone una API de consulta, se incorpora entonces.  
* **Lógica de dominio fuera de Filament (Service Layer):** Ninguna regla de pertenencia (RN-01 a RN-04), reubicación (RN-07) ni cálculo de salidas a 5 días hábiles (RN-05, RN-06) vivirá dentro de componentes Livewire o Schemas. Los formularios solo validan forma y reactividad visual; los **Servicios** ejecutan transacciones y hacen cumplir las invariantes de negocio.  
* **Doble blindaje de integridad (Aplicación \+ PostgreSQL):** Las reglas críticas se validan en la capa de Servicios para dar mensajes claros al operario, y se respaldan con restricciones nativas en PostgreSQL (FOREIGN KEY con RESTRICT, índices UNIQUE parciales y CHECK constraints) para impedir corrupción de datos incluso ante fallos o concurrencia.  
* **Autorización simplificada orientada a integridad:** Con 1 solo rol operativo (operario), las Policies de Laravel no administran una matriz compleja de permisos, sino **invariantes de ciclo de vida** (ej. prohibir borrado físico de oficinas/estantes con dependencias, impedir editar historiales de movimiento o borrar salidas históricas). La UI de Filament respetará el 100% de estas Policies ocultando cualquier acción prohibida.

## **2\. Arquitectura por Capas y Responsabilidades**

| Capa | Ubicación | Responsabilidad estricta | Qué tiene PROHIBIDO hacer |
| :---- | :---- | :---- | :---- |
| **Presentación (Filament v4)** | app/Filament/ | Coordinar navegación (Resource), ciclos de vida (Pages), formularios reactivos (Schemas), listados/filtros (Tables), columnas y acciones reutilizables (Support/). | Ejecutar transacciones complejas, calcular fechas hábiles, duplicar reglas de pertenencia o contener consultas N+1. |
| **Aplicación / Dominio (Services)** | app/Services/ | Orquestar casos de uso transaccionales, validar reglas de negocio (RN-01 a RN-08), calcular días hábiles y coordinar auditoría de movimientos. | Depender de clases de Filament, Livewire o Request HTTP. Debe ser invocable desde Filament, comandos Artisan o pruebas unitarias. |
| **Contratos de Estado (Enums)** | app/Enums/ | Definir estados cerrados (DocumentConditionEnum, DocumentAvailabilityEnum, LoanStatusEnum) implementando HasLabel, HasColor y HasIcon de Filament. | Contener lógica de base de datos o consultas Eloquent. |
| **Seguridad e Integridad (Policies)** | app/Policies/ | Definir qué operaciones están permitidas según el estado del registro y sus dependencias (evitar borrado físico destructivo). | Contener lógica de presentación o validaciones de campos de formulario. |
| **Persistencia (Models & DB)** | app/Models/ \+ PostgreSQL 16 | Definir relaciones Eloquent, casts a Enums, scopes de búsqueda/filtrado y restricciones estructurales en base de datos. | Orquestar procesos multi-tabla con efectos secundarios (como crear salida \+ cambiar estado \+ auditar en un Observer oculto). |

## **3\. Mapeo de Épicas a Recursos de Filament v4 (Simple vs. Full)**

Siguiendo la regla de tu manual (**Simple Resource** para catálogos de menos de 6 campos en modal; **Full Resource** para entidades transaccionales centrales con flujos, relaciones o acciones contextuales):

| Épica | Recurso Filament | Tipo de Recurso | Justificación Arquitectónica |
| :---- | :---- | :---- | :---- |
| **Épica 1** | OfficeResource (Oficinas productoras) | **Simple** (ManageRecords) | Catálogo plano (nombre, código, descripción). Gestión rápida en modal. |
| **Épica 1** | DocumentTypeResource (Tipos TRD) | **Simple** (ManageRecords) | Catálogo plano vinculado a Oficina (código TRD, nombre, retención). |
| **Épica 1** | ShelfResource (Estanterías y Niveles) | **Full** (Pages) | Maneja estructura padre-hijo (Estantería → Niveles/Secciones con oficina asignada). Un formulario con relación/repetidor es más limpio en página dedicada. |
| **Épica 1 / 2** | BoxResource (Cajas físicas) | **Full** (Pages) | Valida pertenencia Oficina↔Sección, fija un único tipo documental (RN-03), lista los documentos contenidos con alta rápida contextual (`DocumentsRelationManager` heredando oficina, tipo y caja) y expone la acción de **reubicación de caja completa** (HU-2.4). |
| **Épica 2 / 3** | DocumentResource (Inventario y Búsqueda) | **Full** (Pages) | Núcleo operativo del sistema. Aloja el buscador principal, filtros combinados (fecha exacta o rango, tipo, oficina, estado), formulario reactivo (en caja vs. material suelto, carpeta opcional y contexto pegajoso en "Crear y crear otro"), historial de movimientos y acción directa de "Registrar salida". |
| **Épica 4** | DocumentLoanResource (Salidas y Copias) | **Full** (Pages) | Ciclo de vida completo: pestañas por estado (Activas, Próximas a vencer, Vencidas, Cerradas), acción de devolución/entrega de copia y exportación del **Informe de salidas**. |
| **Épica 4** | HolidayResource (Festivos Colombia) | **Simple** (ManageRecords) | Catálogo auxiliar mínimo (fecha y nombre) para que el cálculo de 5 días hábiles sea auditable y actualizable sin tocar código. |

## **4\. Diseño de la Capa de Servicios (Mapa de Responsabilidades)**

Cada servicio encapsula un bloque cohesivo de las Reglas de Negocio para que los agentes de IA trabajen con límites pequeños y testeables:

1. BelongingValidationService *(Validador puro de RN-01, RN-02, RN-03 y RN-04)*  
   * Verifica que el DocumentType pertenezca a la Office seleccionada.  
   * Verifica que la Section / ShelfLevel de destino admita documentos o cajas de esa Office.  
   * Verifica que el Document coincida con el DocumentType de la Box (cuando no es material suelto).  
   * Garantiza que todo documento tenga coordenada física válida (o bien box\_id, o bien shelf\_level\_id directo para material suelto, nunca ambos vacíos).  
2. DocumentCatalogService *(Épica 2 — HU-2.1, HU-2.2, HU-2.3)*  
   * Ejecuta la creación y edición transaccional de documentos invocando primero a BelongingValidationService (incluyendo la etiqueta opcional `folder_label`).  
   * Gestiona la máquina de estados entre `condition` y `availability` (RN-08): sincroniza `availability = lost` al marcar `condition = lost`, bloquea marcar como extraviado un documento con salida activa (`on_loan`), y restituye `availability = in_archive` cuando un documento extraviado cambia a un estado físico válido.  
3. RelocationService *(Épica 2 — HU-2.4 / RN-07)*  
   * Reubica un **documento individual** (entre cajas, de caja a material suelto o entre niveles) validando pertenencia y exigiendo motivo obligatorio.  
   * Reubica una **caja completa** hacia otro nivel/sección permitido dentro de una única transacción, registrando el evento inmutable en el historial de movimientos (sin duplicar filas innecesarias por cada documento, ya que los documentos en caja heredan la ubicación de su caja).  
4. BusinessDayCalculator *(Utilidad de dominio pura — RN-06)*  
   * Recibe una fecha de inicio y un número de días hábiles (por defecto 5).  
   * Avanza día por día saltando sábados, domingos y las fechas registradas en el catálogo de festivos de Colombia hasta devolver la fecha límite exacta.  
5. DocumentLoanService *(Épica 4 — HU-4.1 a HU-4.4 / RN-05, RN-06)*  
   * **Registrar salida:** Valida dentro de una transacción con bloqueo de fila (lockForUpdate sobre el documento) que el documento esté En bodega y no esté Extraviado, calcula la fecha límite con BusinessDayCalculator, exige referencia de planilla de compromiso y crea la salida activa.  
   * **Cerrar trámite:** Registra la fecha de devolución del original, confirma entrega de la copia autenticada, cambia la salida a Cerrada y restituye el documento a En bodega.  
   * **Detección de vencidos:** Determina el estado vencido de forma consistente (tanto por consulta/scope en tiempo real comparando due\_date \< current\_date en salidas abiertas, evitando depender únicamente de cron jobs que puedan fallar).  
6. LoanReportService *(Épica 4 — HU-4.5)*  
   * Construye la consulta consolidada y filtrada (rango de fechas, oficina, estado) con eager loading completo para alimentar la exportación del informe de salidas (PDF/Excel).

## **5\. Estructura de Carpetas Objetivo (Contrato para Agentes de IA)**

Esta estructura replica tu estándar de Filament v4 para que cualquier agente genere archivos exactamente donde corresponde:

Plaintext

```

app/
├── Enums/
│   ├── DocumentConditionEnum.php       # Bueno, Regular, Deteriorado, En restauración, Extraviado
│   ├── DocumentAvailabilityEnum.php    # En bodega, En salida, Extraviado
│   └── LoanStatusEnum.php              # Activo, Vencido, Cerrado
├── Filament/
│   ├── Resources/
│   │   ├── Offices/                    # Simple Resource
│   │   ├── DocumentTypes/              # Simple Resource
│   │   ├── Holidays/                   # Simple Resource
│   │   ├── Shelves/                    # Full Resource (Estanterías + Niveles/Secciones)
│   │   ├── Boxes/                      # Full Resource (Cajas + Reubicación)
│   │   ├── Documents/                  # Full Resource (Catálogo + Buscador principal)
│   │   │   ├── Pages/
│   │   │   ├── Schemas/
│   │   │   ├── Tables/
│   │   │   └── DocumentResource.php
│   │   └── DocumentLoans/              # Full Resource (Salidas + Tabs + Informe)
│   └── Support/
│       ├── Actions/CommonActions.php   # Acciones consistentes (crear, editar, reubicar, prestar)
│       └── Columns/CommonColumns.php   # Columna de ruta topográfica, badges de estado
├── Models/                             # Modelos Eloquent, relaciones y scopes de búsqueda
├── Policies/                           # Reglas de no borrado destructivo e inmutabilidad
└── Services/
    ├── Archive/
    │   ├── BelongingValidationService.php
    │   ├── DocumentCatalogService.php
    │   └── RelocationService.php
    ├── Loans/
    │   ├── BusinessDayCalculator.php
    │   ├── DocumentLoanService.php
    │   └── LoanReportService.php

```

## **6\. Flujos Arquitectónicos Críticos**

* **Flujo 1 — Catalogación y Reglas de Pertenencia:** CreateDocument captura los datos → el Schema filtra reactivamente los tipos documentales según la oficina elegida y las cajas/niveles compatibles (UX preventiva) → al guardar, handleRecordCreation() delega a DocumentCatalogService → este invoca BelongingValidationService → PostgreSQL confirma llaves foráneas y guarda. En carga consecutiva ("Crear y crear otro") conserva en sesión/estado el contexto de ubicación (Oficina, Tipo, Modo y Caja/Nivel), y desde `BoxResource` el `DocumentsRelationManager` permite crear documentos heredando automáticamente la caja sin repetir esos selectores.  
* **Flujo 2 — Reubicación Atómica:** Desde la tabla o ficha de Document o Box, una acción modal solicita destino permitido \+ motivo obligatorio → delega a RelocationService → dentro de DB::transaction, valida pertenencia del nuevo destino, actualiza la coordenada física e inserta el registro inmutable en relocation\_logs.  
* **Flujo 3 — Salida Física y Control de 5 Días Hábiles:** Desde DocumentResource (acción contextual) o CreateDocumentLoan, se registra solicitante, dependencia y referencia de planilla → delega a DocumentLoanService → bloquea el registro del documento, valida RN-05 y RN-08, calcula due\_date vía BusinessDayCalculator, inserta el préstamo y actualiza la disponibilidad. El estado Vencido se evalúa dinámicamente en consultas/UI cuando el préstamo está abierto y la fecha actual supera due\_date.

## **7\. Estrategia de Verificación (Pest v4)**

La arquitectura separa la pirámide de pruebas en dos niveles claros ejecutables con ./vendor/bin/sail artisan test:

* **Pruebas de Dominio (Servicios):** Cobertura exhaustiva de BelongingValidationService (todos los cruces prohibidos de oficina/sección/caja), BusinessDayCalculator (fines de semana, festivos consecutivos, cambio de año), RelocationService (inmutabilidad del log y herencia de caja) y DocumentLoanService (bloqueo de doble salida y documento extraviado).  
* **Pruebas de Interfaz (Filament \+ Livewire):** Validación de formularios reactivos, visibilidad/ocultamiento de acciones según Policies (cero botones de eliminar en registros protegidos), funcionamiento de tabs de vencimientos y resultados de búsqueda sin consultas N+1.

