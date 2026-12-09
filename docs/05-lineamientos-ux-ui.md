# **Lineamientos de Diseño UX/UI — Panel Filament v4 (MVP)**

Estos lineamientos traducen las necesidades del operario único a decisiones concretas de interfaz sobre **Filament v4**, priorizando velocidad de localización, prevención de errores de pertenencia y consistencia visual sin parches de CSS (\!important).

## **1\. Principios de Experiencia para el Operario Único**

1. **Búsqueda como pantalla de inicio:** Al iniciar sesión, el operario no necesita un dashboard lleno de gráficos decorativos; necesita llegar en un clic al buscador de documentos y ver si hay salidas vencidas.  
2. **Prevención antes que corrección (UX Defensiva):** En lugar de dejar que el operario elija una caja inválida y mostrarle un error al guardar, los selectores se filtran en cascada según las reglas de pertenencia (Oficina → Tipo Documental → Sección/Caja compatible).  
3. **Ruta física legible en 2 segundos:** La ubicación topográfica debe poder leerse de izquierda a derecha en una sola celda de la tabla, imitando el recorrido real del operario al entrar al cuarto (Estante → Nivel → Sección → Caja / Suelto).  
4. **Cero botones muertos:** Si una Policy prohíbe eliminar o editar (ej. oficinas con documentos, logs de reubicación, salidas históricas), la acción no se renderiza en la interfaz.  
5. **Estética nativa de Filament v4:** Usar exclusivamente componentes, colores semánticos y **Heroicons** (heroicon-m-\* / heroicon-o-\*) nativos de Filament, delegando títulos y estilos repetitivos a CommonColumns y CommonActions.

## **2\. Arquitectura de Navegación (Menú Lateral)**

El menú lateral se agrupa por **frecuencia de uso operativo** (máximo 3 grupos para evitar fatiga visual):

| Grupo de Navegación | Ítems (Orden) | Frecuencia | Indicador / Badge en Menú |
| :---- | :---- | :---- | :---- |
| **Operación Diaria** *(abierto por defecto)* | 1\. **Documentos (Buscador)**  2\. **Salidas y Copias** | Diaria | En *Salidas y Copias*: badge rojo (danger) con el conteo de trámites **Vencidos** (solo visible si es mayor a 0). |
| **Estructura Física** | 3\. **Cajas**  4\. **Estanterías y Niveles** | Ocasional | Ninguno. |
| **Configuración TRD** *(colapsado por defecto)* | 5\. **Oficinas Productoras**  6\. **Tipos Documentales (TRD)**  7\. **Festivos (Colombia)** | Configuración inicial / anual | Ninguno. |

*Página de aterrizaje tras login:* **Documentos (Buscador)** o un **Dashboard mínimo** con únicamente 2 widgets: tarjetas de resumen rápido (*Total documentos*, *Salidas activas*, *Trámites vencidos*) y un acceso directo a las salidas próximas a vencer/vencidas.

## **3\. Diseño de Pantallas Clave**

### **3.1. Inventario y Buscador Principal (DocumentResource — Listado)**

* **Encabezado de página:**  
  * *Título:* Inventario Documental  
  * *Subtítulo:* Búsqueda rápida, localización topográfica y control de disponibilidad en depósito.  
  * *Acción primaria:* CommonActions::createHeaderAction('Registrar Documento', 'heroicon-m-plus')  
* **Barra de búsqueda global (`Ctrl+K` / `⌘K`) y filtros:**  
  * Buscador global en la barra superior del panel para consultar documentos (con búsqueda híbrida `tsvector` + `pg_trgm`), cajas, salidas, estanterías y oficinas desde cualquier pantalla.  
  * En **Documentos**, la barra de búsqueda principal queda arriba y los filtros debajo (`FiltersLayout::AboveContent` reordenado visualmente debajo del toolbar + `deferFilters()`), mostrando juntos los botones **Aplicar filtros** y **Restablecer** para limpiar criterios en un clic.  
  * Nombres unificados entre menú lateral, breadcrumb y título de página: `Documentos`, `Salidas`, `Cajas`, `Estanterías`, `Oficinas`, `Tipos Documentales`, `Días no Hábiles`.  
  * Carpetas dentro de cajas controladas mediante número entero positivo (`folder_number`, formateado como `Carpeta 1`, `Carpeta 2`) en lugar de texto libre.  
    1. **Fecha del documento (exacta o rango Desde / Hasta):** Permite ingresar solo *Desde* / fecha exacta o acotar por rango (mes/año) sin cambiar de filtro.  
    2. **Oficina productora** (select con búsqueda).  
    3. **Tipo documental** (select con búsqueda).  
    4. **Disponibilidad** (En bodega, En salida, Extraviado).  
* **Estructura de columnas (encabezados en mayúsculas sostenidas):**

| Columna | Contenido Visual | Comportamiento |
| :---- | :---- | :---- |
| **DOCUMENTO** | Título/Nombre en **negrita** \+ Código interno en sublínea discreta (description). | Ordenable, buscable. |
| **FECHA** | Fecha exacta del documento (DD/MM/YYYY). | Ordenable. |
| **OFICINA / TIPO** | Tipo documental en línea principal \+ Oficina productora en sublínea. | Evita recargar la tabla con dos columnas anchas. |
| **UBICACIÓN TOPOGRÁFICA** | Formato compacto vía CommonColumns: • En caja: E2 · N3 · Sec. Contabilidad · Caja C-04 *(+ · Carp. 2 si aplica)*  • Suelto: E2 · N3 · Sec. Contabilidad *(+ · Carp. 2 si aplica)* \+ badge gris Material suelto. | Monoespaciado suave o chips legibles de un vistazo. |
| **ESTADO FÍSICO** | Badge automático del Enum (Bueno, Regular, Deteriorado, En restauración, Extraviado). | Color e icono nativos del Enum. |
| **DISPONIBILIDAD** | Badge automático (En bodega, En salida, Extraviado). | Si está En salida, tooltip con nombre del solicitante y fecha límite. |

*   
  **Acciones por fila (recordActions):**  
  * **Registrar salida** (icono heroicon-m-arrow-right-start-on-rectangle, visible solo si está En bodega y no Extraviado) → abre modal rápido de salida sin salir del buscador.  
  * **Reubicar** (icono heroicon-m-arrows-right-left) → abre modal de traslado con motivo obligatorio.  
  * **Editar** (CommonActions::editRowAction()).  
  * *Sin acción de eliminar* si tiene historial de salidas o movimientos.

### **3.2. Formulario de Catalogación (DocumentForm — Flujo Reactivo y Carga Rápida)**

Organizado en 2 secciones claras en página dedicada (CreateDocument / EditDocument), optimizado para digitar lotes de decenas de expedientes seguidos durante el levantamiento inicial (~350–400 documentos):

* **Sección 1: Clasificación e Identificación (2 columnas)**  
  * **Oficina Productora** *(reactivo)* → al cambiar, limpia y filtra los siguientes campos dependientes.  
  * **Tipo Documental (TRD)** *(filtrado por la Oficina elegida)* → muestra código TRD junto al nombre.  
  * **Nombre / Asunto del Documento** (ancho completo, foco inicial en carga consecutiva).  
  * **Fecha Exacta del Documento** \+ **Estado Físico** *(valor por defecto: `Bueno`)*.  
  * **Observaciones de conservación** (textarea corto, opcional).  
* **Sección 2: Ubicación Física en Bodega (RN-02, RN-03, RN-04)**  
  * Selector tipo radio/toggle claro: **En caja** vs. **Material suelto**.  
  * **Si elige En caja:** Muestra únicamente el selector de **Caja**, prefiltrado a cajas que pertenezcan a la *Oficina* y al *Tipo Documental* seleccionados. Al elegir la caja, muestra un texto de ayuda solo lectura con su estantería, nivel y sección heredados.  
  * **Si elige Material suelto:** Oculta el selector de caja y muestra el selector de **Estantería → Nivel / Sección**, prefiltrado únicamente a secciones permitidas para esa *Oficina*.  
  * **Carpeta / Legajo** *(texto corto opcional, ej. `Carpeta 2`, `Legajo A`)*: referencia física adicional sin crear una tabla intermedia.  
  * *En modo edición (EditDocument):* Los campos de ubicación física (`box_id` / `shelf_level_id`) aparecen **bloqueados (solo lectura)** con una nota indicando usar la acción **"Reubicar"**. Así se garantiza que ningún cambio de sitio omita el registro de motivo en el historial (RN-07).  
* **Optimizaciones para carga masiva sin fricción (350–400 expedientes):**  
  * **"Crear y crear otro" con contexto pegajoso (Sticky Context):** Al guardar con *"Crear y crear otro"* en `CreateDocument`, se conservan preseleccionados **Oficina Productora**, **Tipo Documental**, **Modo (En caja / Material suelto)** y **Caja** (o **Estantería / Nivel**). Solo se limpian *Nombre/Asunto*, *Fecha*, *Carpeta/Legajo* y *Observaciones*, restaurando *Estado Físico* a `Bueno`. Esto reduce la captura repetitiva por caja a **Título → Tab → Fecha → Enter**.  
  * **Reactividad acotada:** Usar `->live()` exclusivamente en los selectores dependientes (*Oficina*, *Tipo Documental*, *Modo* y *Caja*), evitando round-trips de Livewire al teclear en campos de texto o fecha.  
  * **Alta rápida directa desde Caja (`BoxResource`):** En la ficha de edición/vista de una caja (`DocumentsRelationManager` o acción modal *"Agregar documento a esta caja"*), los campos `office_id`, `document_type_id` y `box_id` se heredan automáticamente de la caja. El operario solo captura **Nombre/Asunto**, **Fecha**, **Carpeta opcional**, **Estado** (default `Bueno`) y **Observaciones**, también con *"Crear y crear otro"* habilitado.

### **3.3. Control de Salidas y Copias Autenticadas (DocumentLoanResource)**

* **Encabezado de página:**  
  * *Título:* Salidas Físicas y Copias Autenticadas  
  * *Subtítulo:* Control de planillas de compromiso, vencimientos a 5 días hábiles e informes de salida.  
  * *Acciones de cabecera:*  
    * CommonActions::createHeaderAction('Registrar Salida', 'heroicon-m-plus')  
    * Acción secundaria **Exportar Informe** (icono heroicon-m-document-arrow-down) → abre modal para elegir rango de fechas, oficina, estado y formato (PDF o Excel).  
* **Pestañas de estado (getTabs() con badges en vivo):**  
  * Todas  
  * Activas (azul info)  
  * Próximas a vencer (ámbar warning — hoy o mañana)  
  * Vencidas (rojo danger — superaron los 5 días hábiles)  
  * Cerradas (verde success)  
* **Ordenamiento por defecto:** En pestañas abiertas (Activas, Próximas a vencer, Vencidas), ordenar ascendente por **Fecha Límite (due\_date)** para que lo más urgente siempre quede arriba.  
* **Modal de Registro de Salida:**  
  * Al seleccionar la **Fecha de Salida** (por defecto hoy), un campo informativo reactivo muestra en vivo la **Fecha límite calculada (5 días hábiles)** para que el operario la anote en la planilla física en el mismo instante.  
* **Acción rápida de cierre en fila (Registrar devolución):**  
  * Visible solo en salidas abiertas. Abre un modal compacto con: *Fecha de devolución del original* (hoy por defecto), checkbox obligatorio *"Copia autenticada entregada al solicitante"* y *Observaciones de devolución*.

### **3.4. Modal de Reubicación (Documento o Caja Completa)**

* **Bloque informativo superior (solo lectura):** Muestra la ubicación actual exacta.  
* **Destino:** Selectores filtrados estrictamente por la oficina propietaria del documento o caja (impidiendo seleccionar secciones de otra oficina).  
* **Motivo del traslado:** Campo de texto obligatorio (mínimo 10 caracteres) con placeholder orientativo (ej. *"Reorganización por espacio en estante 2"*).  
* **Nota de impacto (solo en cajas):** Si se reubica una caja, mostrar aviso: *"Esta acción actualizará la ubicación de los X documentos contenidos en esta caja."*

## **4\. Sistema de Color 90 / 8 / 2 y Estética Sobria (Light & Dark Mode)**

Para evitar fatiga visual en jornadas continuas de catalogación y consulta, el panel sigue estrictamente la regla **90 / 8 / 2** sin colores fluorescentes ni decoración gratuita:

| Proporción | Capa | Tokens / Escala | Rol visual |
| :--- | :--- | :--- | :--- |
| **90%** | **Neutros** | `Color::Slate` (`gray`) | Fondos, cards, tablas, bordes sutiles (`border-gray-200/70` / `dark:border-white/10`), tipografía, estados normales (`Bueno`, `En bodega`) y KPIs en `0`. |
| **8%** | **Marca** | Primary `#1E3A5F` + Acento `#CD1F32` | `#1E3A5F` (Azul Marino Sobrio) para CTA principal (máx. 1 por pantalla), ítem activo del sidebar, tab activa y foco. `#CD1F32` (Carmesí Univalle) reservado **exclusivamente** para identidad institucional (encabezados de PDF institucional y acento de marca, nunca como `primary` en botones/tabs para no chocar con `danger`). |
| **2%** | **Semánticos** | `Emerald`, `Rose`, `Amber`, `Indigo` | **Solo cuando hay señal real de negocio** (`Vencido`, `Extraviado`, `Por vencer`, `Deteriorado`, `Cerrado`). Prohibido usarlos como adorno en estados neutros o ceros. |

### **4.1. Tokens Oficiales en `AdminPanelProvider` y Reglas de Contraste**

* **Tokens Filament (`AdminPanelProvider`):**
  * `primary`: `Color::hex('#1E3A5F')` (Filament genera escala automática legible en Light y Dark Mode).
  * `gray`: `Color::Slate`
  * `success`: `Color::Emerald`
  * `danger`: `Color::Rose`
  * `warning`: `Color::Amber`
  * `info`: `Color::Indigo` *(uso contenido; preferir `gray` para metadatos y notas informativas)*.
* **Jerarquía de botones y acciones:**
  * **Primario (`primary`):** Máximo **1** por pantalla o modal (*Registrar Documento*, *Registrar Salida*, *Guardar*).
  * **Secundario (`gray`):** Acciones complementarias en cabecera/barra (*Exportar Informe*, *Cancelar*, *Editar*, *Reubicar*).
  * **Destructivo (`danger`):** Acciones irreversibles o bloqueantes, siempre con modal de confirmación.
* **KPIs, cifras y tipografía:**
  * Tarjetas KPI del Dashboard (`T5.1`) en `gray` por defecto; solo *Trámites Vencidos* cambia a `danger` cuando es `> 0` (en `0` permanece en `gray`).
  * Códigos (`DOC-2026-0001`, `SAL-2026-0001`), fechas (`DD/MM/YYYY`) y rutas topográficas usan `font-mono tabular-nums` para lectura alineada.
* **Ancho de panel, menú y densidad tipográfica:**
  * El panel usa `Width::Full` (`maxContentWidth(Width::Full)`) y menú lateral colapsable en escritorio (`sidebarCollapsibleOnDesktop()`) para aprovechar pantallas de escritorio sin truncar columnas de tablas.
  * Tipografía base de `14px` en escritorio (`>= 1024px`) para evitar encabezados y campos sobredimensionados.
  * Los formularios con múltiples `Section` usan `->columns(1)` en el `Schema` raíz para apilar las secciones en ancho completo (nunca dos `Section` apretadas lado a lado).
* **UX Writing en botones de cabecera:**
  * Evitar redundancia con el título de la página: usar etiquetas cortas (`Nuevo` / `Nueva` en catálogos e inventario; `Nueva salida` y `Exportar informe` en Salidas).
* **Estados vacíos y modales:**
  * Sin cajas verdes grandes ni bordes punteados pesados (`bg-gray-50/70 dark:bg-white/[0.02]`). En tablas simples con botón de crear en el header, no duplicar el CTA dentro del empty state.
  * Modales centrados verticalmente en escritorio; sin anidar múltiples `Section` con sombras dentro de un modal rápido (usar `Grid` o divisores sutiles).

## **5\. Sistema Semántico de Estados, Colores e Iconos (Enums)**

Todo estado se renderiza mediante badges nativos implementando `HasLabel`, `HasColor` y `HasIcon`. Los estados normales de operación (`Bueno`, `En bodega`) usan `gray` para que las anomalías (`Deteriorado`, `En salida`, `Por vencer`, `Vencido`, `Extraviado`) destaquen de inmediato:

| Enum | Caso | Etiqueta UI | Color Filament | Heroicon |
| :---- | :---- | :---- | :---- | :---- |
| **DocumentConditionEnum** | GOOD | Bueno | gray | heroicon-m-check-circle |
|  | FAIR | Regular | info | heroicon-m-minus-circle |
|  | DAMAGED | Deteriorado | warning | heroicon-m-exclamation-triangle |
|  | RESTORATION | En restauración | gray | heroicon-m-wrench-screwdriver |
|  | LOST | Extraviado | danger | heroicon-m-x-circle |
| **DocumentAvailabilityEnum** | IN\_ARCHIVE | En bodega | gray | heroicon-m-archive-box |
|  | ON\_LOAN | En salida | warning | heroicon-m-arrow-up-right |
|  | LOST | Extraviado | danger | heroicon-m-no-symbol |
| **LoanStatusEnum** | ACTIVE | Activo | info | heroicon-m-clock |
|  | DUE\_SOON | Por vencer | warning | heroicon-m-bell-alert |
|  | OVERDUE | Vencido | danger | heroicon-m-exclamation-circle |
|  | CLOSED | Cerrado | success | heroicon-m-check-badge |

## **6\. Estándares de Mensajería, Estados Vacíos y Microcopy**

* **Mensajes de error de pertenencia (claros y accionables):** Nunca mostrar errores técnicos de base de datos ni textos genéricos como *"Selección inválida"*. Ejemplo correcto: *"No es posible asignar esta caja al Nivel 2 (Sección Talento Humano) porque pertenece a la oficina Contabilidad."*  
* **Estados vacíos (emptyState):**  
  * En resultados de búsqueda sin coincidencias: *"No se encontraron documentos con estos criterios."* \+ botón de acción directa *"Limpiar filtros"*.  
  * En catálogos vacíos al iniciar desde cero: guiar el orden lógico (ej. en *Cajas*: *"Registra primero las estanterías y tipos documentales para crear cajas"*).  
* **Notificaciones Toast tras acción:** Confirmaciones breves con el dato clave (ej. *"Salida registrada. Fecha límite de entrega: 16/12/2026."* o *"Caja C-04 reubicada a E3 · N1."*).  
* **Consistencia del Manual Filament v4:**  
  * Todas las páginas implementan getTitle() y getSubheading().  
  * Encabezados de tabla siempre en **MAYÚSCULAS SOSTENIDAS**.  
  * Acciones repetitivas centralizadas en CommonActions (createHeaderAction, editRowAction) y columnas compuestas (ubicación topográfica) en CommonColumns.

