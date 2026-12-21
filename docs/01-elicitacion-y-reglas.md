## **Síntesis Base del Levantamiento Operativo**

A partir de las respuestas del stakeholder, este es el perfil operativo real sobre el que se diseñará el sistema:

* **Espacio físico:** 1 cuarto único con 5 a 6 estanterías (\~5 niveles cada una). Todo el archivo vive exclusivamente en esas estanterías.  
* **Empaque y ubicación:** Existe tanto material en cajas/carpetas como **material suelto** directamente en los niveles. Cada caja contiene **un solo tipo documental** (sin mezclar series).  
* **Estructura organizativa y normativa:** Las estanterías se organizan por secciones vinculadas a oficinas productoras bajo la **Tabla de Retención Documental (TRD) — Ley 594 de 2000**. Se requieren reglas de pertenencia para impedir que documentos de una oficina se guarden en espacios asignados a otra.  
* **Tipos documentales prioritarios:** Egresos e ingresos, contenidos programáticos, hojas de vida y seguridad social, nóminas de pago y contratos.  
* **Volumen y punto de partida:** 350 a 400 unidades/expedientes aproximadamente. **No existe inventario digital previo** (arranque desde cero).  
* **Operación y usuarios:** 1 único operario encargado de catalogar, ubicar, buscar y controlar salidas.  
* **Criterios de búsqueda principales:** Fecha exacta del documento, nombre asociado (persona, contratista o asunto) y tipo de archivo.  
* **Control de estado y movimientos:** Se requiere registrar el **estado físico** del documento y dejar trazabilidad básica solo cuando ocurra una reubicación (evento poco frecuente).  
* **Préstamos y salidas:** Los documentos salen mediante planilla física de compromiso con un plazo máximo de **5 días hábiles** para devolución. El entregable de reporte obligatorio es el **informe de salidas**.  
* **Soporte:** 100% gestión física (sin carga de escaneos ni PDFs).

# **Documento de Elicitación de Requerimientos (MVP)**

## **1\. Resumen Ejecutivo y Objetivos de Negocio**

### **Resumen Ejecutivo**

El proyecto consiste en desarrollar un sistema web interno de gestión de inventario y localización topográfica para un archivo físico universitario (1 depósito, 5–6 estanterías, \~350–400 unidades documentales). El sistema reemplaza la búsqueda manual en bodega por un registro estructurado alineado de forma práctica a la Ley 594 de 2000 (TRD) y a la jerarquía topográfica del AGN, permitiendo ubicar cualquier expediente en segundos y controlar los préstamos físicos a otras dependencias.

### **Objetivos de Negocio**

1. **Reducir el tiempo de localización física:** Encontrar la ubicación exacta (estante, nivel, sección y caja/carpeta si aplica) de cualquier documento en menos de 15 segundos buscando por fecha exacta, nombre o tipo documental.  
2. **Garantizar el orden físico por dependencia:** Evitar errores de archivo cruzado mediante reglas de pertenencia entre oficinas, tipos documentales (TRD) y ubicaciones físicas.  
3. **Controlar la trazabilidad de préstamos físicos:** Registrar quién retiró un documento, alertar vencimientos tras el plazo de 5 días hábiles y emitir el informe de salidas para control interno.  
4. **Visibilizar el estado de conservación:** Llevar control del estado físico de cada documento y registrar reubicaciones excepcionales sin perder el rastro del expediente.

## **2\. Límites del Mercado y Público Objetivo**

Este software **no es un producto SaaS multi-tenant ni un gestor documental empresarial genérico (ECM)**. Es una herramienta operativa interna de nicho con fronteras claras:

* **Público objetivo (Usuario final):** 1 operario administrativo/archivista encargado del cuarto de archivo universitario. Perfil no técnico que requiere formularios ágiles, filtros inmediatos y cero fricción en la captura de datos.  
* **Beneficiarios indirectos:** Oficinas internas de la universidad (Talento Humano, Contabilidad/Tesorería, Coordinaciones Académicas) y solicitantes externos que requieren consulta o copias autenticadas de documentos físicos.  
* **Límite de dominio:** Diseñado para **1 solo depósito físico** con volumen bajo-medio (cientos a pocos miles de unidades). No contempla múltiples sedes, gestión de flujos de correspondencia (ventanilla única) ni consulta pública abierta a internet.

## **3\. Estructura de Límites del MVP (In vs. Out)**

| Dimensión | Alcance MVP (IN — Imprescindible) | Fuera de Alcance Inicial (OUT — Fase 2+) |
| :---- | :---- | :---- |
| **Estructura Física** | Gestión de 1 depósito único: Estanterías, Niveles/Entrepaños, Secciones, Cajas (opcionales para material suelto) y Carpetas (hasta 10 por caja, con rango de fechas opcional/calculado). | Múltiples bodegas/sedes, mapas gráficos 2D/3D interactivos de estanterías. |
| **Clasificación y TRD** | Catálogo de Oficinas productoras y Tipos Documentales (con código y tiempo de retención referencial de la TRD). | Motor automatizado de disposición final (eliminación/transferencias secundarias automáticas) o versionamiento complejo de TRD. |
| **Catalogación** | Registro de documentos con: código interno, título/nombre asociado, fechas extremas (inicio y fin), tipo documental, oficina, ubicación física (caja/carpeta o suelto) y estado físico. | Carga de archivos PDF/escaneos, OCR, preservación digital (OAIS) o firmas digitales. |
| **Búsqueda** | Buscador rápido tolerante a errores por nombre/asunto, fecha puntual o rango (por superposición contra fechas extremas), tipo documental, oficina y estado de disponibilidad. | Portal de consulta pública para estudiantes/egresados o búsqueda semántica con IA. |
| **Préstamos y Salidas** | Registro de solicitud y salida física respaldada por planilla de compromiso (solicitante, dependencia, fecha de solicitud/salida y observaciones), cálculo automático de la fecha límite de **5 días hábiles** para la entrega de la copia autenticada, alerta visual de trámites próximos a vencer o vencidos, y confirmación de devolución física/entrega final.  | Flujos de aprobación multinivel, firma electrónica en pantalla, generación digital de copias autenticadas o gestión de cobros  |
| **Movimientos** | Registro de historial simple cuando un documento o caja cambia de ubicación física. | Escaneo de códigos de barras/QR en inventario masivo. |
| **Reportes y Migración** | **Informe de salidas** (filtrable por rango de fechas, estado y oficina, exportable a PDF/Excel). | Importación masiva desde Excel (no existe inventario previo), generación completa del FUID oficial o impresión de rótulos adhesivos. |
| **Seguridad** | Autenticación básica para 1 rol administrativo (operario único) \+ bitácora de acciones básicas. | Matriz compleja de roles/permisos multinivel o integración SSO/LDAP universitario. |

## **4\. Reglas de Negocio Críticas**

Estas reglas son **invariantes de dominio** que deben protegerse tanto en la base de datos como en la capa de servicios antes de escribir código:

1. **RN-01 — Pertenencia Oficina ↔ Tipo Documental (TRD):** Cada tipo documental está asociado a una oficina productora (o a las oficinas autorizadas según la TRD). No se puede registrar un documento combinando una oficina y un tipo documental incompatibles.  
2. **RN-02 — Pertenencia Oficina ↔ Espacio Físico:** Una sección o nivel de estantería puede configurarse como exclusivo de una oficina. El sistema debe **bloquear** la asignación de un documento o caja cuya oficina productora no coincida con la oficina permitida en esa sección/estantería.  
3. **RN-03 — Homogeneidad de Caja:** Una caja física solo puede contener documentos de **un único tipo documental**. Al asociar un documento a una caja, el sistema valida que coincida con el tipo documental declarado en esa caja.  
4. **RN-04 — Soporte para Material Suelto y Jerarquía de Carpetas:** La ubicación mínima obligatoria de un documento es Estantería → Nivel (Entrepaño). La asignación a Caja es **opcional** para permitir el registro de material suelto sin crear contenedores ficticios. Cuando un documento se almacena en una caja, debe asociarse a una **carpeta** (`1` a `10`) perteneciente a esa misma caja.  
5. **RN-05 — Unicidad de Préstamo Activo:** Un documento físico solo puede estar en un lugar a la vez. Mientras tenga un préstamo en estado Prestado (sin fecha de devolución registrada), el sistema debe impedir registrar una nueva salida del mismo documento.  
6. **RN-06 — Plazo de Atención y Entrega (5 días hábiles):** Al registrar una solicitud o salida de documento, el sistema calcula automáticamente la fecha límite sumando **5 días hábiles** (excluyendo sábados, domingos y festivos de Colombia) para gestionar y entregar la copia autenticada al solicitante. Si se supera esa fecha sin registrar el cierre/entrega, el trámite pasa a estado **Vencido**.   
7. **RN-07 — Trazabilidad de Reubicación:** Si se modifica la ubicación física de un documento (o de una caja completa), el sistema debe exigir un motivo breve y guardar un registro inmutable con ubicación anterior, ubicación nueva, fecha y usuario.  
8. **RN-08 — Control de Estado Físico y Coherencia de Extravío:** Todo documento debe tener un estado físico catalogado (ej. Bueno, Regular, Deteriorado, En restauración, Extraviado). Un documento en estado `Extraviado` no puede prestarse y mantiene sincronizada su disponibilidad como `Extraviado`. No se permite marcar un documento como `Extraviado` directamente desde el catálogo mientras tenga una salida activa sin cerrar; y si un documento extraviado reaparece (cambia a otro estado físico), su disponibilidad regresa automáticamente a `En bodega`.
9. **RN-09 — Fechas Extremas en Documentos y Rango Híbrido en Carpetas:** Todo documento registra fecha de inicio y fecha de finalización (`fecha_fin >= fecha_inicio`; en documentos de un solo día ambas fechas pueden coincidir). En las carpetas, el rango de fechas es **opcional**: si el operario no lo define, el sistema lo calcula automáticamente desde los documentos contenidos (`MIN(start_date)` y `MAX(end_date)`); si el operario define un rango manual en la carpeta, dicho rango prevalece sobre el cálculo automático. Si las fechas de un documento quedan fuera del rango efectivo de su carpeta, el sistema muestra una **advertencia clara y concisa** sin bloquear el guardado.
10. **RN-10 — Capacidad Máxima de Carpetas por Caja (10):** Cada caja física inicia vacía y puede contener como máximo **10 carpetas**, numeradas del `1` al `10` sin repetir número dentro de la misma caja. No se permite crear una carpeta 11 ni eliminar una carpeta que contenga documentos asociados.

### **Supuestos Explícitos del Diseño**

* **Planilla de compromiso y copias autenticadas:** La firma física de la planilla y la entrega de la copia autenticada ocurren en papel fuera del sistema; el software respalda el control registrando el número/referencia de la planilla y confirmando la devolución física.  
* **Cálculo de días hábiles:** Se asumirá calendario laboral de lunes a viernes más una tabla simple/configuración de festivos de Colombia para no depender de APIs externas.  
* **Volumen de 350–400 registros:** Se asume como línea base inicial manejable en una sola tabla de unidades documentales en PostgreSQL sin necesidad de particionamiento.

## **5\. Requerimientos Funcionales y No Funcionales (Agnósticos)**

Requerimientos Funcionales (RF)

* RF-01 (Estructura física): Administrar el mapa del cuarto de archivo compuesto por estanterías, niveles (entrepaños), secciones, cajas y carpetas (hasta 10 por caja con rango de fechas opcional/calculado).  
* RF-02 (Catálogo normativo TRD): Administrar las oficinas productoras y los tipos documentales asociados conforme a la Tabla de Retención Documental (Ley 594).  
* RF-03 (Reglas de pertenencia): Restringir la asignación de cajas y documentos a secciones/estanterías que correspondan exclusivamente a su oficina productora, y garantizar que cada caja contenga un único tipo documental.  
* RF-04 (Catalogación flexible): Registrar documentos físicos con sus datos descriptivos base (fechas extremas de inicio y fin, nombre/asunto, tipo documental, oficina, estado físico), permitiendo ubicarlos dentro de una carpeta de una caja o como material suelto directamente en un nivel.  
* RF-05 (Trazabilidad de reubicación): Registrar un historial con motivo y fecha cada vez que un documento o una caja cambie de ubicación física.  
* RF-06 (Búsqueda y localización): Consultar documentos por fecha puntual o rango (superposición contra fechas extremas), nombre/asunto, tipo documental u oficina, devolviendo su ubicación física exacta (incluyendo caja y carpeta si aplica) y su disponibilidad actual.  
* RF-07 (Control de salidas y copias autenticadas): Registrar salidas físicas vinculadas a una planilla de compromiso, calcular el plazo límite de 5 días hábiles para la entrega de la copia autenticada, controlar la devolución del documento original y alertar trámites vencidos.  
* RF-08 (Informe de salidas): Generar un informe consolidado de salidas físicas filtrable por rango de fechas, oficina y estado del trámite.

Requerimientos No Funcionales (RNF)

* RNF-01 (Usabilidad operativa): La interfaz debe permitir que un único operario sin formación técnica complete el registro, la búsqueda y el control de salidas con el mínimo de pasos posibles y con mensajes claros ante errores de pertenencia.  
* RNF-02 (Integridad referencial): El sistema debe impedir la eliminación de oficinas, tipos documentales, estanterías o cajas que tengan documentos asociados, preservando la consistencia del inventario.  
* RNF-03 (Control de acceso): El acceso a las operaciones de registro, edición y control de salidas debe estar restringido mediante autenticación individual del operario responsable.  
* RNF-04 (Trazabilidad y auditoría): Toda creación, reubicación física, salida y devolución debe conservar fecha y registro de quién realizó la acción, sin permitir la alteración retroactiva del historial de movimientos.  
* RNF-05 (Disponibilidad de consulta): Las búsquedas sobre el inventario deben ser tolerantes a variaciones menores de escritura (mayúsculas, tildes o errores tipográficos leves) para no perder documentos por diferencias de digitación.

##  