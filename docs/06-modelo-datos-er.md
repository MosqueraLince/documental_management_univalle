# **Modelo de Datos Relacional y Mapa de Rendimiento — PostgreSQL 16**

El diseño separa de forma estricta la **estructura física** (shelves → shelf\_levels → boxes → folders), la **clasificación normativa TRD** (offices → document\_types), el **inventario central** (documents) y los **procesos operativos** (relocation\_logs, document\_loans, holidays).

## **1\. Diagrama Entidad-Relación (Mermaid)**

Mermaid

```
erDiagram
    users ||--o{ relocation_logs : "registra_traslado"
    users ||--o{ document_loans : "registra_salida"
    users ||--o{ document_loans : "cierra_devolucion"

    offices ||--o{ document_types : "produce_trd"
    offices ||--o{ shelf_levels : "tiene_pertenencia"
    offices ||--o{ boxes : "propietaria_de"
    offices ||--o{ documents : "propietaria_de"

    document_types ||--o{ boxes : "homogeneidad_tipo"
    document_types ||--o{ documents : "clasifica"

    shelves ||--|{ shelf_levels : "contiene"
    shelf_levels ||--o{ boxes : "almacena"
    shelf_levels ||--o{ documents : "aloja_suelto"
    boxes ||--o{ folders : "contiene_hasta_10"
    boxes ||--o{ documents : "contiene"
    folders ||--o{ documents : "agrupa"

    documents ||--o{ document_loans : "tiene_salidas"
    documents ||--o{ relocation_logs : "historial_doc"
    boxes ||--o{ relocation_logs : "historial_caja"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        timestamp created_at
        timestamp updated_at
    }

    offices {
        bigint id PK
        varchar code UK
        varchar name UK
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    document_types {
        bigint id PK
        bigint office_id FK
        varchar trd_code "UK compuesto con office_id"
        varchar name
        smallint retention_years
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    shelves {
        bigint id PK
        varchar code UK
        varchar name
        smallint total_levels
        text notes
        timestamp created_at
        timestamp updated_at
    }

    shelf_levels {
        bigint id PK
        bigint shelf_id FK
        bigint office_id FK "nullable si es uso mixto temporal"
        varchar code
        varchar section_name
        smallint level_number
        timestamp created_at
        timestamp updated_at
    }

    boxes {
        bigint id PK
        bigint shelf_level_id FK
        bigint office_id FK
        bigint document_type_id FK
        varchar code UK
        varchar label
        text notes
        timestamp created_at
        timestamp updated_at
    }

    folders {
        bigint id PK
        bigint box_id FK
        smallint folder_number "1..10, UK compuesto con box_id"
        date start_date "nullable - manual prevalece sobre calculado"
        date end_date "nullable - manual prevalece sobre calculado"
        text notes
        timestamp created_at
        timestamp updated_at
    }

    documents {
        bigint id PK
        varchar code UK
        bigint office_id FK
        bigint document_type_id FK
        bigint box_id FK "nullable - XOR con shelf_level_id"
        bigint folder_id FK "nullable - FK compuesta con box_id"
        bigint shelf_level_id FK "nullable - material suelto"
        varchar title
        date start_date
        date end_date
        varchar condition "Enum: good, fair, damaged, restoration, lost"
        varchar availability "Enum: in_archive, on_loan, lost"
        text observations
        tsvector search_vector "GENERATED ALWAYS STORED"
        timestamp created_at
        timestamp updated_at
    }

    relocation_logs {
        bigint id PK
        bigint document_id FK "nullable - XOR con box_id"
        bigint box_id FK "nullable - traslado de caja completa"
        bigint from_shelf_level_id FK
        bigint from_box_id FK "nullable"
        bigint from_folder_id FK "nullable"
        bigint to_shelf_level_id FK
        bigint to_box_id FK "nullable"
        bigint to_folder_id FK "nullable"
        text reason
        bigint moved_by FK
        timestamp moved_at
    }

    document_loans {
        bigint id PK
        bigint document_id FK
        varchar loan_code UK
        varchar requester_name
        varchar requester_office
        varchar commitment_form_ref
        date loan_date
        date due_date
        timestamp returned_at "nullable"
        boolean certified_copy_delivered
        text loan_notes
        text return_notes
        bigint registered_by FK
        bigint closed_by FK "nullable"
        timestamp created_at
        timestamp updated_at
    }

    holidays {
        bigint id PK
        date holiday_date UK
        varchar name
        timestamp created_at
        timestamp updated_at
    }
```

## **2\. Diccionario de Entidades y Decisiones de Diseño**

Todas las llaves foráneas estructurales llevan **ON DELETE RESTRICT** para cumplir **RNF-02** a nivel de motor. No se utiliza softDeletes en tablas de catálogo ni en relocation\_logs para evitar estados fantasma en restricciones únicas.

| Entidad | Claves y Restricciones Clave | Propósito / Notas de PostgreSQL 16 |
| :---- | :---- | :---- |
| **offices** | PK(id), UK(code), UK(name) | Catálogo de oficinas productoras. is\_active permite desactivar sin borrar historial. |
| **document\_types** | PK(id), UK(trd\_code), UK(name) + pivote `document_type_office(document_type_id, office_id)` | Catálogo único de tipos documentales sin duplicados en filtros. La tabla pivote `document_type_office` define las oficinas autorizadas y soporta las FKs compuestas de `boxes` y `documents` (**RN-01**). |
| **shelves** | PK(id), UK(code) | Representa las 5–6 estanterías del depósito único (E1–E6). |
| **shelf\_levels** | PK(id), FK(shelf\_id), FK(office\_id), UK(shelf\_id, code), UK(id, office\_id) | Cada entrepaño/sección tiene una oficina propietaria (**RN-02**). |
| **boxes** | PK(id), FK(shelf\_level\_id), FK(document\_type\_id, office\_id), UK(code), UK(id, document\_type\_id, office\_id) | Garantiza que la caja pertenezca a una sola oficina y a un solo tipo documental (**RN-03**). Al mover la caja, solo cambia shelf\_level\_id. |
| **folders** | PK(id), FK(box\_id), UK(box\_id, folder\_number), UK(id, box\_id), CHECK(folder\_number BETWEEN 1 AND 10) | Subdivisión física de cada caja (**RN-10**, máximo 10 carpetas). `start_date` y `end_date` son opcionales: si están vacíos se calculan desde los documentos contenidos; si se definen manualmente, prevalecen (**RN-09**). |
| **documents** | PK(id), UK(code), FK(document\_type\_id, office\_id), FK(box\_id, document\_type\_id, office\_id), FK(folder\_id, box\_id), FK(shelf\_level\_id) | Núcleo del inventario. Registra fechas extremas (`start_date`, `end_date` con `end_date >= start_date`, **RN-09**). Cuando está en caja exige `folder_id` coherente con `box_id` (**RN-04**). `condition` y `availability` se almacenan como varchar(30) con CHECK alineado a los PHP Enums y a la coherencia de `lost` (**RN-08**). |
| **relocation\_logs** | PK(id), FK(document\_id), FK(box\_id), FK(from/to\_shelf\_level\_id), FK(moved\_by) | Tabla **append-only** (sin updated\_at). Usa FKs explícitas con CHECK XOR en lugar de polimorfismo (morphs) para conservar integridad referencial real. |
| **document\_loans** | PK(id), UK(loan\_code), FK(document\_id), FK(registered\_by), FK(closed\_by) | Controla salidas con planilla física y plazo de 5 días hábiles (due\_date). El estado Vencido se deriva de returned\_at IS NULL AND due\_date \< CURRENT\_DATE. |
| **holidays** | PK(id), UK(holiday\_date) | Calendario de festivos de Colombia usado por BusinessDayCalculator (**RN-06**). |

## **3\. Blindaje de Integridad en PostgreSQL 16 (DDL Referencial)**

Estas restricciones respaldan las reglas de negocio críticas directamente en el motor para impedir corrupción de datos incluso ante concurrencia o errores de código:

### **3.1. Extensiones y función inmutable de búsqueda**

SQL

```
CREATE EXTENSION IF NOT EXISTS unaccent;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE OR REPLACE FUNCTION immutable_unaccent(text)
RETURNS text AS $$
    SELECT public.unaccent('public.unaccent', $1);
$$ LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT;
```

### **3.2. Secuencias nativas para códigos sin condiciones de carrera**

SQL

```
CREATE SEQUENCE doc_code_seq START 1;
CREATE SEQUENCE loan_code_seq START 1;
```

*Evita colisiones de lockForUpdate() en tablas vacías al generar códigos como DOC-2026-0001 o SAL-2026-0001.*

### **3.3. Reglas CHECK y FKs compuestas en documents**

SQL

```
-- RN-10: Carpetas acotadas de 1 a 10 por caja, sin duplicados
ALTER TABLE folders
ADD CONSTRAINT chk_folder_number_range CHECK (folder_number BETWEEN 1 AND 10),
ADD CONSTRAINT uq_folders_box_number UNIQUE (box_id, folder_number),
ADD CONSTRAINT uq_folders_id_box UNIQUE (id, box_id);

-- RN-09: Coherencia de fechas extremas en carpetas (cuando se definen manualmente)
ALTER TABLE folders
ADD CONSTRAINT chk_folder_date_range CHECK (
    start_date IS NULL OR end_date IS NULL OR end_date >= start_date
);

-- RN-04: Exactamente en caja+carpeta O material suelto (nunca ambos, nunca ninguno)
ALTER TABLE documents
ADD CONSTRAINT chk_document_location_xor CHECK (
    (box_id IS NOT NULL AND folder_id IS NOT NULL AND shelf_level_id IS NULL)
    OR
    (box_id IS NULL AND folder_id IS NULL AND shelf_level_id IS NOT NULL)
);

-- RN-09: Coherencia de fechas extremas en documentos
ALTER TABLE documents
ADD CONSTRAINT chk_document_date_range CHECK (end_date >= start_date);

-- RN-04: La carpeta asignada al documento debe pertenecer a la misma caja
ALTER TABLE documents
ADD CONSTRAINT fk_documents_folder_box
FOREIGN KEY (folder_id, box_id)
REFERENCES folders (id, box_id)
ON DELETE RESTRICT;

-- RN-01: El tipo documental debe pertenecer a la misma oficina del documento
ALTER TABLE documents
ADD CONSTRAINT fk_documents_type_office
FOREIGN KEY (document_type_id, office_id)
REFERENCES document_types (id, office_id)
ON DELETE RESTRICT;

-- RN-03: Si el documento está en caja, debe coincidir con el tipo y oficina de la caja
-- (En PostgreSQL MATCH SIMPLE, si box_id IS NULL la restricción se omite automáticamente)
ALTER TABLE documents
ADD CONSTRAINT fk_documents_box_homogeneity
FOREIGN KEY (box_id, document_type_id, office_id)
REFERENCES boxes (id, document_type_id, office_id)
ON DELETE RESTRICT;

-- RN-08: Coherencia estricta entre condition = 'lost' y availability = 'lost'
-- Impide que un documento quede extraviado y simultáneamente en bodega o en salida
ALTER TABLE documents
ADD CONSTRAINT chk_document_lost_consistency CHECK (
    (condition = 'lost') = (availability = 'lost')
);

-- Columna generada almacenada para búsqueda léxica en español sin tildes
ALTER TABLE documents
ADD COLUMN search_vector tsvector GENERATED ALWAYS AS (
    setweight(to_tsvector('spanish', immutable_unaccent(coalesce(code, ''))), 'A') ||
    setweight(to_tsvector('spanish', immutable_unaccent(coalesce(title, ''))), 'A') ||
    setweight(to_tsvector('spanish', immutable_unaccent(coalesce(observations, ''))), 'B')
) STORED;
```

### **3.4. Unicidad de salida activa y coherencia de fechas (document\_loans)**

SQL

```
-- RN-05: Un documento no puede tener dos salidas abiertas simultáneamente
CREATE UNIQUE INDEX uq_active_loan_per_document
ON document_loans (document_id)
WHERE returned_at IS NULL;

-- Coherencia temporal básica
ALTER TABLE document_loans
ADD CONSTRAINT chk_loan_due_date CHECK (due_date >= loan_date);
```

### **3.5. Integridad XOR en relocation\_logs (RN-07)**

SQL

```
-- El traslado registra o bien un documento individual, o bien una caja completa
ALTER TABLE relocation_logs
ADD CONSTRAINT chk_relocation_target_xor CHECK (
    (document_id IS NOT NULL AND box_id IS NULL)
    OR
    (document_id IS NULL AND box_id IS NOT NULL)
);
```

## **4\. Mapa de Índices y Estrategia de Rendimiento**

Diseñado para responder en milisegundos sobre las consultas exactas de la Épica 3 (buscador principal) y la Épica 4 (tabs de vencimientos e informe de salidas), escalando sin degradación desde los 400 registros iniciales hasta decenas de miles:

| Tabla | Nombre del Índice | Tipo | Columnas / Expresión | Consulta / HU que acelera |
| :---- | :---- | :---- | :---- | :---- |
| **documents** | idx\_documents\_search\_vector | **GIN** | (search\_vector) | **HU-3.1:** Búsqueda léxica en español sin tildes por nombre, asunto, código y observaciones con ranking ts\_rank. |
| **documents** | idx\_documents\_title\_trgm | **GIN (gin\_trgm\_ops)** | (lower(immutable\_unaccent(title))) | **HU-3.1 / RNF-05:** Búsqueda tolerante a errores tipográficos y subcadenas (word\_similarity / %). |
| **documents** | idx\_documents\_filter\_dates | **B-Tree** | (start\_date, end\_date, office\_id, document\_type\_id) | **HU-3.2:** Filtrado por superposición de fechas extremas (fecha puntual o rango Desde/Hasta) combinado con oficina y tipo documental. |
| **documents** | idx\_documents\_availability\_cond | **B-Tree** | (availability, condition) | **HU-3.2 / HU-2.3:** Filtrado por disponibilidad (En bodega, En salida, Extraviado) y estado físico. |
| **documents** | idx\_documents\_box\_id | **B-Tree** | (box\_id) WHERE box\_id IS NOT NULL | **HU-2.4:** Listado de documentos contenidos en una caja y conteo al reubicar caja completa. |
| **documents** | idx\_documents\_folder\_id | **B-Tree** | (folder\_id) WHERE folder\_id IS NOT NULL | **HU-1.6 / RN-09:** Cálculo rápido de fechas extremas automáticas de una carpeta (`MIN(start_date)`, `MAX(end_date)`) y bloqueo de borrado con documentos. |
| **folders** | uq\_folders\_box\_number | **Unique B-Tree** | (box\_id, folder\_number) | **HU-1.6 / RN-10:** Listado ordenado de carpetas `1..10` dentro de una caja y unicidad por caja. |
| **documents** | idx\_documents\_shelf\_level\_id | **B-Tree** | (shelf\_level\_id) WHERE shelf\_level\_id IS NOT NULL | **HU-2.2 / HU-1.4:** Verificar si un nivel tiene material suelto antes de borrarlo o cambiar su oficina. |
| **boxes** | idx\_boxes\_shelf\_level\_id | **B-Tree** | (shelf\_level\_id) | **HU-1.4:** Verificar si un nivel tiene cajas antes de cambiar pertenencia de oficina o eliminarlo. |
| **document\_loans** | uq\_active\_loan\_per\_document | **Unique Partial B-Tree** | (document\_id) WHERE returned\_at IS NULL | **HU-4.2 / RN-05:** Bloqueo de doble salida activa y lookup rápido del solicitante actual en tooltip. |
| **document\_loans** | idx\_loans\_open\_due\_date | **Partial B-Tree** | (due\_date ASC) WHERE returned\_at IS NULL | **HU-4.4:** Tabs Activas, Próximas a vencer y Vencidas ordenadas por urgencia, más badge del menú lateral. |
| **document\_loans** | idx\_loans\_report\_date | **B-Tree** | (loan\_date DESC, returned\_at) | **HU-4.5:** Generación del **Informe de salidas** por rango de fechas y estado. |
| **relocation\_logs** | idx\_reloc\_doc\_date | **Partial B-Tree** | (document\_id, moved\_at DESC) WHERE document\_id IS NOT NULL | **HU-2.4:** Historial cronológico de reubicaciones en la ficha del documento. |
| **relocation\_logs** | idx\_reloc\_box\_date | **Partial B-Tree** | (box\_id, moved\_at DESC) WHERE box\_id IS NOT NULL | **HU-2.4:** Historial cronológico de reubicaciones en la ficha de la caja. |

## **5\. Supuestos Explícitos del Modelo**

1. **Depósito único:** No se crea tabla warehouses porque todo el archivo opera en un único cuarto con 5–6 estanterías. Si en Fase 2 se abre una segunda sede, bastará agregar warehouse\_id a shelves.  
2. **Secciones dentro de niveles:** Se modela section\_name y office\_id directamente en shelf\_levels. Si en la práctica un mismo entrepaño físico se divide a la mitad entre dos oficinas, se registra como dos coordenadas lógicas (N1-A y N1-B) dentro de la misma estantería, evitando una tabla intermedia innecesaria para \~30 niveles.  
3. **Pertenencia Oficina ↔ Nivel (RN-02):** Se valida en BelongingValidationService (para dar mensajes legibles en español al operario). Si se desea también bloqueo duro en motor para boxes y documents sueltos contra shelf\_levels.office\_id, se puede añadir la FK compuesta (shelf\_level\_id, office\_id) referenciando shelf\_levels(id, office\_id) siempre que todos los niveles tengan office\_id NOT NULL.  
4. **Carpetas (`folders`) con rango de fechas híbrido:** Cada caja nace vacía y admite hasta 10 carpetas (`folder_number` 1..10) sin pre-generar registros vacíos. Al mantener `start_date` y `end_date` como `nullable` en `folders`, si el operario no especifica fechas el sistema deriva el rango efectivo desde `documents` (`MIN(start_date)` / `MAX(end_date)`); si especifica fechas manuales, estas prevalecen sin requerir triggers ni columnas booleanas redundantes.

