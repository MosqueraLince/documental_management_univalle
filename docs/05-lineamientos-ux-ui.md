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
| **Configuración TRD** *(colapsado por defecto)* | 5\. **Oficinas Productoras**  6\. **Tipos Documentales (TRD)** | Configuración inicial | Ninguno. |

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
  * Nombres unificados entre menú lateral, breadcrumb y título de página: `Documentos`, `Salidas`, `Cajas`, `Estanterías`, `Oficinas`, `Tipos Documentales`.  
  * Carpetas dentro de cajas modeladas como entidad real (`folders`, hasta 10 por caja: `Carpeta 1` a `Carpeta 10`) con rango de fechas opcional/calculado.  
    1. **Fechas del documento (Desde / Hasta):** Filtra por superposición contra las fechas extremas (`start_date` y `end_date`), cubriendo tanto una fecha puntual como un rango (mes/año).  
    2. **Oficina productora** (select con búsqueda).  
    3. **Tipo documental** (select con búsqueda).  
    4. **Disponibilidad** (En bodega, En salida, Extraviado).  
* **Estructura de columnas (encabezados en mayúsculas sostenidas):**

| Columna | Contenido Visual | Comportamiento |
| :---- | :---- | :---- |
| **DOCUMENTO** | Título/Nombre en **negrita** \+ Código interno en sublínea discreta (description). | Ordenable, buscable. |
| **FECHAS** | Fechas extremas del documento (`DD/MM/YYYY – DD/MM/YYYY`, o fecha única si inicio y fin coinciden). | Ordenable por fecha de inicio. |
| **OFICINA / TIPO** | Tipo documental en línea principal \+ Oficina productora en sublínea. | Evita recargar la tabla con dos columnas anchas. |
| **UBICACIÓN TOPOGRÁFICA** | Formato compacto vía CommonColumns: • En caja: `E2 · N3 · Sec. Contabilidad · Caja C-04 · Carp. 2`  • Suelto: `E2 · N3 · Sec. Contabilidad` \+ etiqueta `Material suelto`. | Monoespaciado suave o chips legibles de un vistazo. |
| **ESTADO FÍSICO** | Badge automático del Enum (Bueno, Regular, Deteriorado, En restauración, Extraviado). | Color e icono nativos del Enum. |
| **DISPONIBILIDAD** | Badge automático (En bodega, En salida, Extraviado). | Si está `En salida`, muestra sublínea discreta accesible (`Solicitante · Límite DD/MM/YYYY`) sin depender solo de hover/tooltip. |

*   
  **Acciones por fila (recordActions):**  
  * **Registrar salida** (icono heroicon-m-arrow-right-start-on-rectangle, visible solo si está En bodega y no Extraviado) → abre modal rápido de salida sin salir del buscador.  
  * **Reubicar** (icono heroicon-m-arrows-right-left) → abre modal de traslado con motivo obligatorio.  
  * **Editar** (CommonActions::editRowAction()).  
  * *Sin acción de eliminar* si tiene historial de salidas o movimientos.

### **3.2. Formulario de Catalogación (DocumentForm — Flujo Reactivo y Carga Rápida)**

Organizado en 2 secciones claras en página dedicada (CreateDocument / EditDocument), optimizado para digitar lotes de decenas de expedientes seguidos durante el levantamiento inicial (~350–400 documentos):

* **Sección 1: Clasificación e identificación (2 columnas)**  
  * **Oficina productora** *(reactivo)* → al cambiar, limpia y filtra los siguientes campos dependientes.  
  * **Tipo documental (TRD)** *(deshabilitado hasta elegir oficina, filtrado por la Oficina elegida)* → muestra código TRD junto al nombre y placeholder dinámico.  
  * **Nombre / Asunto del documento** (ancho completo, foco inicial en carga consecutiva).  
  * **Fecha de inicio** y **Fecha de finalización** lado a lado en la misma fila (2 columnas, `fecha_fin >= fecha_inicio`) + **Estado físico** *(valor por defecto: `Bueno`)*.  
  * **Observaciones de conservación** (textarea corto, opcional).  
* **Sección 2: Ubicación física en bodega**  
  * Selector tipo radio/toggle claro: **En caja** vs. **Material suelto**.  
  * **Si elige En caja:**  
    * Muestra el selector de **Caja física** *(deshabilitado hasta elegir oficina y tipo documental)*, con **creación en caliente (`createOptionForm`)** heredando oficina y tipo documental. Al elegir la caja, muestra texto de ayuda solo lectura con su estantería, nivel y sección heredados.  
    * Muestra el selector de **Carpeta** (`1` a `10`, deshabilitado hasta elegir caja), mostrando el rango efectivo de cada carpeta (manual o calculado) y **creación en caliente (`createOptionForm`)** mientras la caja tenga menos de 10 carpetas (sugiriendo el siguiente número disponible).  
    * Si las fechas extremas del documento quedan fuera del rango de la carpeta seleccionada, muestra una **advertencia accesible** (icono `heroicon-m-exclamation-triangle` + texto conciso ámbar) sin bloquear el guardado.  
  * **Si elige Material suelto:** Oculta caja y carpeta y muestra el selector de **Estantería / Nivel / Sección** *(deshabilitado hasta elegir oficina)*, prefiltrado únicamente a secciones permitidas para esa *Oficina*.  
  * *En modo edición (EditDocument y EditBox):* Los campos de ubicación física (`box_id`, `folder_id`, `shelf_level_id`) aparecen **bloqueados (solo lectura)** con una nota indicando usar la acción **"Reubicar"**. Así se garantiza que ningún cambio de sitio omita el registro de motivo en el historial.  
* **Optimizaciones para carga masiva sin fricción (350–400 expedientes):**  
  * **"Crear y crear otro" con contexto pegajoso (Sticky Context):** Al guardar con *"Crear y crear otro"* en `CreateDocument`, se conservan preseleccionados **Oficina productora**, **Tipo documental**, **Modo (En caja / Material suelto)**, **Caja** y **Carpeta** (o **Estantería / Nivel**). Solo se limpian *Nombre/Asunto*, *Fecha de inicio*, *Fecha de finalización* y *Observaciones*, restaurando *Estado físico* a `Bueno`. Esto reduce la captura repetitiva por carpeta a **Título → Tab → Fecha inicio → Tab → Fecha fin → Enter**.  
  * **Reactividad acotada:** Usar `->live()` exclusivamente en los selectores dependientes (*Oficina*, *Tipo documental*, *Modo*, *Caja*, *Carpeta*) y fechas cuando se evalúa la advertencia de rango de carpeta, evitando round-trips innecesarios al teclear en título u observaciones.  
  * **Gestión de carpetas y alta rápida desde Caja (`BoxResource`):** En la ficha de una caja se muestra el `FoldersRelationManager` (con tope visual `X / 10` y distinción clara entre rango *Manual* y *Calculado*) y el `DocumentsRelationManager` con alta rápida heredando `office_id`, `document_type_id` y `box_id`. En `BoxesTable`, incluir columna `CARPETAS` (`X / 10`) y rango de fechas efectivo.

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
* **UX Writing, estandarización de textos y accesibilidad:**
  * **Cero códigos internos en UI:** Nunca mostrar identificadores de documentación (`RN-02`, `RN-03`, `RN-07`) en títulos, secciones o descripciones visibles al operario.
  * **Capitalización uniforme (Sentence case):** Usar Sentence case en títulos de secciones, encabezados de modal y etiquetas (solo mayúscula inicial y siglas como TRD/PDF).
  * **Botones de cabecera inequívocos:** Usar sustantivo explícito corto (`Nuevo documento`, `Nueva caja`, `Nueva estantería`, `Nueva salida`, `Exportar informe`) en lugar de `Nuevo` / `Nueva` genérico para claridad visual y de lectores de pantalla.
  * **Verbos explícitos en modales:** Configurar `modalSubmitActionLabel` con verbos concretos (`Confirmar reubicación`, `Registrar salida`, `Confirmar devolución`, `Crear carpeta`).
  * **Señales accesibles:** Ninguna advertencia o dato crítico debe depender únicamente del color o de un `tooltip` por hover; combinar icono + texto claro y sublíneas visibles cuando aporte contexto operativo.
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

