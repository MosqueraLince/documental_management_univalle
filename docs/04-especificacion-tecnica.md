# **Especificación Técnica — Sistema de Archivo Histórico Universitario (MVP)**

Esta especificación traduce la arquitectura a decisiones concretas sobre **Laravel 13, Filament v4, Pest v4 y PostgreSQL 16 (Docker Sail)**, fijando el contrato técnico que deberán obedecer los agentes de IA durante la implementación.

## **1\. Stack Tecnológico y Matriz de Dependencias**

El criterio de selección es **mínima superficie de dependencias**: cada paquete incluido debe resolver un requerimiento directo del MVP sin añadir infraestructura paralela.

| Componente | Tecnología / Paquete | Estado | Justificación Técnica |
| :---- | :---- | :---- | :---- |
| **Runtime y Entorno** | PHP 8.4+ / Laravel 13.x / Docker Sail | **Obligatorio** | Entorno reproducible en WSL2 sin dependencias en el host. |
| **Panel Administrativo** | Filament v4 \+ Livewire 4 | **Obligatorio** | Interfaz declarativa desacoplada (Schemas / Tables / Pages) ideal para generación guiada por agentes. |
| **Base de Datos** | PostgreSQL 16 (unaccent, pg\_trgm) | **Obligatorio** | Integridad relacional estricta y motor de búsqueda tolerante a errores nativo sin contenedores adicionales. |
| **Testing** | Pest v4 \+ Livewire Testing | **Obligatorio** | Verificación automatizada de reglas de dominio (Servicios) y comportamiento de interfaz (Filament). |
| **Exportación PDF** | barryvdh/laravel-dompdf | **Recomendado** | Genera el **Informe de salidas** desde Blade sin instalar Chromium/Node/Puppeteer en el contenedor Sail. |
| **Exportación Excel/CSV** | openspout/openspout (o exportación nativa de Filament en modo síncrono) | **Recomendado** | Generación en *stream* con bajo consumo de memoria y descarga directa sin requerir workers de cola. |
| **Motor de búsqueda externo** | Meilisearch / Typesense / Laravel Scout | **Descartado** | Sobreingeniería para \~400–10.000 registros; añade un contenedor extra y riesgo de desincronización de índices. |
| **Filtros API** | spatie/laravel-query-builder | **Descartado** | No existe API REST en el MVP; Filament opera directamente sobre Eloquent Builder y Scopes. |
| **Roles complejos** | spatie/laravel-permission | **Descartado** | Hay 1 único operario; las Policies nativas de Laravel bastan para blindar integridad sin tablas de roles innecesarias. |

## **2\. Estrategia de Búsqueda Robusta en PostgreSQL 16 (Épica 3 / RNF-05)**

El problema principal del stakeholder es encontrar documentos en segundos buscando por **nombre/asunto, fecha exacta, tipo documental y oficina**, tolerando errores tipográficos leves, ausencia de tildes y diferencias de mayúsculas.

### **Enfoque recomendado: Búsqueda Híbrida Nativa (unaccent \+ tsvector \+ pg\_trgm)**

* **Ventajas:** Cero infraestructura extra, actualización transaccional inmediata (un documento recién catalogado es buscable al instante) y soporte nativo en PostgreSQL 16\.  
* **Desventajas:** Requiere una migración inicial para activar extensiones y crear una función envolvente IMMUTABLE de unaccent (ya que unaccent() por defecto es STABLE y PostgreSQL no permite indexar funciones no inmutables).

### **Mecanismo en 3 capas**

1. **Normalización sin tildes (unaccent):**  
   Se habilitan las extensiones unaccent y pg\_trgm y se define una función inmutable dedicada para normalizar cadenas en índices y consultas:  
2. SQL

```
CREATE EXTENSION IF NOT EXISTS unaccent;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE OR REPLACE FUNCTION immutable_unaccent(text)
RETURNS text AS $$
    SELECT public.unaccent('public.unaccent', $1);
$$ LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT;
```

3.   
4. **Búsqueda semántica/léxica en español (tsvector \+ índice GIN):**  
   Una columna generada almacenada (GENERATED ALWAYS AS ... STORED) combina code, title (nombre/asunto) y observations pasando por immutable\_unaccent() y el diccionario 'spanish'. Esto resuelve plurales y raíces (*"contrato"* encuentra *"contratos"* o *"contratación"*) y permite ordenar por relevancia (ts\_rank).  
5. **Tolerancia a errores tipográficos y subcadenas (pg\_trgm \+ índice GIN gin\_trgm\_ops):**  
   Un índice de trigramas sobre lower(immutable\_unaccent(title)) resuelve búsquedas parciales (*"gonzales"* encuentra *"González"*, *"nomi"* encuentra *"Nómina"*) usando el operador de similitud % y word\_similarity() sin degradar a escaneos lentos.

### **Flujo de consulta en DocumentsTable**

* **Filtros exactos y de rango primero (índices B-Tree):** document\_date (fecha exacta o rango Desde/Hasta), document\_type\_id, office\_id, availability y condition.  
* **Búsqueda de texto sobre el subconjunto filtrado:** Combina coincidencia por tsvector (@@ websearch\_to\_tsquery('spanish', ...)) **OR** similitud por trigramas (word\_similarity(...) \> 0.3), ordenando por relevancia combinada cuando hay término de búsqueda activo.  
* **Regla PostgreSQL estricta:** Nunca usar LIKE sensible a mayúsculas; cualquier filtro textual simple debe usar ILIKE o las funciones normalizadas anteriores.

## **3\. Cálculo de 5 Días Hábiles y Estado Vencido (RN-06 / Épica 4\)**

* **Cálculo determinista sin APIs externas (`azuyalabs/yasumi` + `holidays`):** `BusinessDayCalculator` calcula automáticamente los festivos oficiales de Colombia para cualquier año usando la librería `azuyalabs/yasumi` y los combina internamente con fechas institucionales registradas en la tabla `holidays` (operación 100% interna, sin módulo CRUD expuesto en el panel). Partiendo de `loan_date`, suma días calendario ignorando sábados, domingos y festivos hasta completar 5 días hábiles, almacenando el resultado en `due_date`.  
* **Detección de vencimiento en tiempo real (sin depender de Cron):** En lugar de depender de un comando programado diario que cambie un campo en base de datos (y que podría fallar si el servidor estuvo apagado), un préstamo se considera **Vencido** mediante lógica determinista en consulta y en el modelo:  
  * **Activo:** returned\_at IS NULL AND due\_date \>= CURRENT\_DATE  
  * **Próximo a vencer:** returned\_at IS NULL AND due\_date BETWEEN CURRENT\_DATE AND (CURRENT\_DATE \+ INTERVAL '1 day')  
  * **Vencido:** returned\_at IS NULL AND due\_date \< CURRENT\_DATE  
  * **Cerrado:** returned\_at IS NOT NULL

Esto garantiza exactitud inmediata a las 00:00 de cada día sin infraestructura de colas ni tareas programadas críticas.

## **4\. Estrategia de Exportación: Informe de Salidas (HU-4.5)**

El informe de salidas debe filtrarse por **rango de fechas, oficina y estado**, y entregarse en formato legible y descargable.

* **PDF institucional (barryvdh/laravel-dompdf):**  
  * **Por qué esta opción:** Se instala como dependencia PHP pura dentro de Sail sin añadir Node/Chromium ni aumentar el peso del contenedor. Para tablas administrativas con encabezado institucional, filtros aplicados y totales, el rendimiento es inmediato.  
  * **Flujo:** Acción de cabecera en ListDocumentLoans → modal con filtros (o reutilización de los filtros activos de la tabla) → delega consulta a LoanReportService (con eager loading completo) → descarga síncrona (response()-\>streamDownload(...)).  
* **Excel / CSV (openspout/openspout):**  
  * **Por qué esta opción:** Permite entregar el mismo conjunto de datos de LoanReportService en formato .xlsx o .csv para análisis interno de la universidad, ejecutándose de forma síncrona en memoria mínima (adecuado para cientos o pocos miles de registros de salida).

## **5\. Blindaje de Integridad y Concurrencia en PostgreSQL 16**

Además de las validaciones en BelongingValidationService y DocumentLoanService, la base de datos debe impedir estados inválidos a nivel de motor:

* **Bloqueo de borrado destructivo (ON DELETE RESTRICT):** Todas las llaves foráneas estructurales (office\_id, document\_type\_id, shelf\_id, shelf\_level\_id, box\_id, document\_id) usarán RESTRICT para respaldar RNF-02.  
* **Unicidad de salida activa (RN-05):** Índice único parcial en PostgreSQL que impide físicamente dos préstamos abiertos simultáneos del mismo documento:  
* SQL

```
CREATE UNIQUE INDEX uq_active_loan_per_document
ON document_loans (document_id)
WHERE returned_at IS NULL;
```

*   
* **Integridad de material suelto vs. en caja (RN-04):** Restricción CHECK en la tabla de documentos que exige que **exactamente uno** de los dos contenedores directos esté definido (o tiene box\_id y hereda el nivel de la caja, o es material suelto con shelf\_level\_id directo y box\_id IS NULL):  
* SQL

```
CHECK (
    (box_id IS NOT NULL AND shelf_level_id IS NULL)
    OR
    (box_id IS NULL AND shelf_level_id IS NOT NULL)
)
```

*   
  *Ventaja clave:* Al reubicar una caja completa (HU-2.4), solo se actualiza boxes.shelf\_level\_id; no hay datos redundantes que desincronizar en los documentos contenidos.  
* **Coherencia de estado `Extraviado` (RN-08):** Restricción `CHECK` en `documents` que impide desincronizar `condition` y `availability` respecto al estado `lost`:  
* SQL

```
CHECK ((condition = 'lost') = (availability = 'lost'))
```

* **Concurrencia en salidas y códigos secuenciales:** Las operaciones de salida bloquean la fila del documento (lockForUpdate()) dentro de DB::transaction. Para códigos internos autogenerados de documentos o salidas, usar una **secuencia nativa de PostgreSQL (SEQUENCE)** o un contador atómico para evitar colisiones en tabla vacía.  
* **Inmutabilidad del historial (relocation\_logs):** Sin updated\_at ni borrado lógico; las Policies deniegan update y delete de forma permanente.

## **6\. Contrato Técnico para Agentes de IA (Reglas de Ejecución)**

Estas reglas deben vivir en el archivo de contexto del repositorio (GEMINI.md o equivalente) para evitar que los agentes degraden la arquitectura al generar código rápido:

1. **Entorno de ejecución:** Todo comando (artisan, composer, pest, pint) se ejecuta exclusivamente vía ./vendor/bin/sail .... Prohibido invocar php o composer del sistema anfitrión.  
2. **Estructura estricta de Filament v4:**  
   * Prohibido poner formularios o tablas dentro de \*Resource.php. Todo formulario va en Schemas/\*Form.php y toda tabla en Tables/\*Table.php.  
   * Catálogos simples (Offices, DocumentTypes, Holidays) son \--simple (ManageRecords). Entidades centrales (Shelves, Boxes, Documents, DocumentLoans) son Full Resources (Pages).  
   * Enums siempre implementan HasLabel, HasColor y HasIcon usando exclusivamente Heroicons (heroicon-m-\* / heroicon-o-\*).  
   * Toda tabla declara eager loading explícito (\-\>modifyQueryUsing(fn (\$q) \=\> \$q-\>with(\[...\]))) y usa CommonActions / CommonColumns para consistencia UI.  
   * Si una Policy retorna false para delete, la acción DeleteAction y DeleteBulkAction **no deben instanciarse** en la UI.  
3. **Cero lógica de negocio en Livewire/Filament:** CreateRecord::handleRecordCreation(), EditRecord::handleRecordUpdate() y las acciones modales (Reubicar, Registrar salida, Registrar devolución) solo capturan datos y delegan al Service correspondiente.  
4. **Protocolo de implementación atómica por HU:**  
   * Implementar **una HU a la vez** siguiendo el orden de Épica 1 → Épica 4\.  
   * Ninguna HU se da por cerrada hasta que sus pruebas en **Pest v4** (unitarias sobre el Service \+ funcionales sobre el componente Livewire/Filament cubriendo todos los criterios *Dado / Cuando / Entonces*) pasen al 100% con ./vendor/bin/sail artisan test.  
   * Formateo automático con ./vendor/bin/sail bin pint antes de cerrar cada bloque.

