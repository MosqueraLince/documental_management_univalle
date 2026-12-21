# Épicas 

## **Épica 1: Organización Física y Estructura Normativa (TRD)**

***Objetivo:** Modelar el cuarto de archivo (estanterías, niveles, secciones y cajas) y la estructura documental de la universidad (oficinas y tipos documentales bajo Ley 594\) para que el sistema pueda hacer cumplir las reglas de pertenencia desde el primer registro. (Cubre RF-01, RF-02, RF-03).* 

#### **HU-1.1 — Registrar oficinas productoras**

**Como** operario del archivo, **quiero** registrar y gestionar las oficinas productoras de la universidad **para** clasificar cada documento y asignar espacios físicos según su dependencia de origen.

* **Dado** que ingreso al catálogo de oficinas, **cuando** registro una oficina con su nombre y código identificador único, **entonces** queda disponible para asociarse a tipos documentales y secciones físicas.  
* **Dado** que una oficina ya existe con el mismo código o nombre, **cuando** intento registrarla de nuevo, **entonces** el sistema rechaza la duplicidad con un mensaje claro.  
* **Dado** que una oficina tiene documentos o secciones asociadas, **cuando** intento eliminarla, **entonces** el sistema bloquea la eliminación para proteger la integridad del inventario.

#### **HU-1.2 — Configurar tipos documentales según TRD**

**Como** operario del archivo, **quiero** registrar los tipos documentales (egresos e ingresos, contenidos programáticos, hojas de vida y seguridad social, nóminas, contratos, etc.) vinculados a su oficina productora y código TRD **para** estandarizar la clasificación bajo la Ley 594\.

* **Dado** que existen oficinas registradas, **cuando** creo un tipo documental indicando nombre, código TRD, tiempo de retención referencial y oficina productora, **entonces** el tipo documental queda activo para catalogar documentos y cajas.  
* **Dado** que dos oficinas distintas registran un tipo documental con el mismo código TRD base, **cuando** guardo ambos registros en oficinas diferentes, **entonces** el sistema los permite porque la unicidad del código TRD se valida por oficina productora; si se repite dentro de la misma oficina, lo rechaza.  
* **Dado** que intento crear un tipo documental sin asociarlo a una oficina productora, **cuando** guardo el registro, **entonces** el sistema impide guardar y solicita seleccionar la oficina.

#### **HU-1.3 — Configurar estanterías y niveles del cuarto de archivo**

**Como** operario del archivo, **quiero** registrar las estanterías físicas y sus niveles (entrepaños) con una nomenclatura clara **para** reflejar la distribución real del cuarto de almacenamiento.

* **Dado** que estoy configurando el depósito, **cuando** registro una estantería con su identificador único y la cantidad o códigos de sus niveles, **entonces** cada nivel queda disponible como coordenada física válida.  
* **Dado** que un nivel ya contiene cajas o documentos sueltos, **cuando** intento eliminarlo, **entonces** el sistema impide la acción hasta que el nivel quede vacío.

#### **HU-1.4 — Asignar secciones y reglas de pertenencia por oficina**

**Como** operario del archivo, **quiero** definir secciones dentro de las estanterías o niveles y vincularlas a una oficina específica **para** evitar que se almacenen archivos de una dependencia en el espacio de otra.

* **Dado** que selecciono una sección o nivel de estantería, **cuando** le asigno una oficina propietaria, **entonces** ese espacio queda restringido exclusivamente a cajas y documentos de esa oficina.  
* **Dado** que una sección ya contiene archivos de la Oficina A, **cuando** intento cambiar su pertenencia a la Oficina B, **entonces** el sistema bloquea el cambio e indica que primero deben reubicarse los archivos existentes.

#### **HU-1.5 — Registrar cajas físicas homogéneas**

**Como** operario del archivo, **quiero** registrar cajas ubicadas en un nivel específico y asociadas a un único tipo documental **para** organizar físicamente los expedientes sin mezclar tipos de archivo.

* **Dado** que creo una caja, **cuando** selecciono su código, el nivel/sección de ubicación y el tipo documental que contendrá, **entonces** el sistema verifica que la oficina del tipo documental coincida con la oficina permitida en esa sección y guarda la caja.  
* **Dado** que intento ubicar una caja de un tipo documental de la Oficina A en una sección asignada a la Oficina B, **cuando** intento guardar, **entonces** el sistema rechaza el registro por regla de pertenencia.

#### **HU-1.6 — Gestionar carpetas dentro de una caja (máximo 10) con rango de fechas híbrido**

**Como** operario del archivo, **quiero** agregar hasta 10 carpetas dentro de cada caja (numeradas del 1 al 10) con un rango de fechas opcional **para** reflejar la organización física real de las cajas sin crear carpetas vacías por adelantado.

* **Dado** que consulto una caja existente (o catalogando un documento uso la creación rápida de carpeta), **cuando** registro una carpeta con número entre `1` y `10` y opcionalmente fecha de inicio y fecha de finalización (`fecha_fin >= fecha_inicio`), **entonces** la carpeta queda asociada a la caja y disponible para alojar documentos.
* **Dado** que una carpeta se crea sin fechas manuales y contiene documentos, **cuando** visualizo la carpeta o el listado de carpetas de la caja, **entonces** el sistema calcula y muestra automáticamente su rango cronológico (`MIN(start_date)` a `MAX(end_date)` de sus documentos).
* **Dado** que posteriormente defino un rango de fechas manual en una carpeta que tenía rango calculado, **cuando** guardo la carpeta, **entonces** el rango manual prevalece sobre el cálculo automático (y si lo limpio, vuelve al cálculo automático).
* **Dado** que una caja ya tiene `10` carpetas registradas o ya existe el número `N`, **cuando** intento agregar otra carpeta o repetir el número `N`, **entonces** el sistema bloquea la acción indicando el límite de 10 carpetas únicas por caja.
* **Dado** que una carpeta contiene documentos asociados, **cuando** intento eliminarla, **entonces** el sistema bloquea la eliminación para preservar la integridad del inventario (RNF-02).

### ***Épica 2: Catalogación, Ubicación y Control de Estado Documental***

***Objetivo:** Permitir el inventario inicial desde cero (\~350–400 unidades) soportando tanto documentos en caja como material suelto, controlando su estado de conservación y dejando rastro ante reubicaciones excepcionales. (Cubre RF-03, RF-04, RF-05).*

#### **HU-2.1 — Catalogar un documento físico dentro de una caja y carpeta**

**Como** operario del archivo, **quiero** registrar un documento físico con sus fechas extremas (inicio y fin) asociándolo a una caja y a una carpeta (`1` a `10`) **para** conocer su periodo real y su ubicación exacta sin salir del esquema normativo.

* **Dado** que registro un documento indicando nombre/asunto, fecha de inicio, fecha de finalización (`fecha_fin >= fecha_inicio`), tipo documental, oficina, estado físico (por defecto `Bueno`), caja y carpeta (`1` a `10`), **cuando** la caja coincide con la oficina y tipo documental y la carpeta pertenece a esa caja, **entonces** el documento queda registrado heredando la ubicación física de la caja y la carpeta.  
* **Dado** que ingreso una fecha de finalización anterior a la fecha de inicio, **cuando** intento guardar, **entonces** el sistema rechaza el registro con un mensaje claro de validación.  
* **Dado** que las fechas del documento quedan fuera del rango declarado en la carpeta seleccionada, **cuando** selecciono la carpeta o guardo el documento, **entonces** el sistema muestra una **advertencia clara y concisa** indicando el desfase, sin bloquear el guardado.  
* **Dado** que selecciono una caja que aún no tiene la carpeta que necesito (y tiene menos de 10 carpetas), **cuando** uso la creación en caliente desde el selector de carpeta, **entonces** puedo crear la carpeta en un modal rápido sin abandonar el formulario del documento.  
* **Dado** que estoy catalogando múltiples documentos seguidos de la misma caja y carpeta, **cuando** uso **"Crear y crear otro"** (o el alta directa desde la vista de la caja), **entonces** el sistema conserva preseleccionados oficina, tipo documental, modo, caja y carpeta, limpiando únicamente título, fechas y observaciones para reducir fricción en la carga masiva.

#### **HU-2.2 — Catalogar material suelto sin caja**

**Como** operario del archivo, **quiero** registrar un documento físico con sus fechas extremas directamente en un nivel/sección de estantería sin asignarle caja **para** inventariar material suelto o empastado de forma fiel a la realidad del cuarto.

* **Dado** que selecciono la modalidad `Material suelto`, **cuando** ingreso fechas extremas válidas (`fecha_fin >= fecha_inicio`) y elijo directamente la estantería y el nivel/sección, **entonces** el sistema valida la regla de pertenencia entre la oficina del documento y la sección, y guarda el registro como material suelto sin caja ni carpeta.  
* **Dado** que un documento no tiene caja/carpeta ni nivel asignado, **cuando** intento guardarlo, **entonces** el sistema rechaza el registro exigiendo al menos una coordenada de estantería y nivel.  
* **Dado** que estoy catalogando varios expedientes sueltos en el mismo nivel/sección, **cuando** uso **"Crear y crear otro"**, **entonces** el sistema mantiene preseleccionados oficina, tipo documental, modo suelto y nivel/sección, limpiando solo los datos propios del siguiente documento.

#### **HU-2.3 — Registrar y actualizar el estado físico del documento**

**Como** operario del archivo, **quiero** asignar y actualizar el estado físico de cada documento (ej. Bueno, Regular, Deteriorado, En restauración, Extraviado) **para** llevar control de conservación y saber qué ejemplares están en condiciones de consulta.

* **Dado** que registro o edito un documento, **cuando** selecciono su estado físico y añado una observación opcional de deterioro, **entonces** el estado queda visible en la ficha del documento.  
* **Dado** que actualizo el estado de un documento `En bodega` a `Extraviado`, **cuando** guardo el cambio, **entonces** el sistema sincroniza su disponibilidad como `Extraviado` y lo bloquea para futuras salidas físicas.  
* **Dado** que un documento tiene una salida activa (`En salida`), **cuando** intento cambiar su estado físico directamente a `Extraviado` en el catálogo, **entonces** el sistema bloquea el cambio e indica que primero debe gestionarse/cerrarse la salida activa.  
* **Dado** que un documento en estado `Extraviado` reaparece y actualizo su estado físico a `Bueno`, `Regular`, `Deteriorado` o `En restauración`, **cuando** guardo el cambio, **entonces** el sistema restituye automáticamente su disponibilidad a `En bodega`.

#### **HU-2.4 — Reubicar un documento o caja con trazabilidad**

**Como** operario del archivo, **quiero** registrar el cambio de ubicación física de un documento o de una caja completa indicando el motivo **para** mantener el inventario actualizado cuando ocurra un traslado excepcional.

* **Dado** que modifico la ubicación física de un documento (hacia una caja + carpeta o hacia material suelto) o de una caja hacia un destino que cumple las reglas de pertenencia, **cuando** ingreso el motivo del movimiento y confirmo, **entonces** se actualiza la ubicación actual y se guarda un registro inmutable con ubicación anterior, nueva ubicación, fecha y motivo.  
* **Dado** que intento cambiar la ubicación de un documento o caja sin indicar un motivo, **cuando** confirmo la acción, **entonces** el sistema impide completar la reubicación hasta registrar el motivo.  
* **Dado** que reubico una caja completa a otro nivel permitido, **cuando** confirmo el traslado, **entonces** todos los documentos contenidos en esa caja reflejan automáticamente la nueva estantería y nivel

## **Épica 3: Búsqueda y Localización Rápida**

***Objetivo:** Resolver el problema principal del stakeholder: localizar en segundos cualquier expediente usando los datos reales que traen los solicitantes (fecha exacta, nombre y tipo de archivo). (Cubre RF-06).* 

#### **HU-3.1 — Buscar documentos por nombre o asunto**

## **Como** operario del archivo, **quiero** buscar documentos escribiendo el nombre de la persona, contratista o asunto relacionado **para** encontrar el expediente incluso si hay diferencias de tildes, mayúsculas o ligeros errores de digitación.

* ## **Dado** que ingreso un texto de búsqueda por nombre o asunto, **cuando** ejecuto la consulta, **entonces** el sistema lista los documentos coincidentes ordenados por relevancia.

* ## **Dado** que escribo un nombre sin tildes o con un error menor de escritura respecto al registro original, **cuando** busco, **entonces** el sistema incluye las coincidencias aproximadas en los resultados.

#### **HU-3.2 — Filtrar documentos por fechas extremas (fecha puntual o rango), tipo y oficina**

**Como** operario del archivo, **quiero** filtrar el inventario por una fecha puntual o un rango de fechas contra las fechas extremas del documento, además de tipo documental y oficina productora **para** encontrar cualquier expediente que cubra el periodo consultado.

* **Dado** que ingreso una fecha puntual `X` (o un rango `Desde` / `Hasta`), un tipo documental o una oficina (de forma individual o combinada), **cuando** aplico los filtros, **entonces** el listado muestra los documentos cuyo intervalo se traslapa con el criterio (`start_date <= Hasta AND end_date >= Desde`, o `start_date <= X <= end_date` para una fecha puntual) y cumple los demás filtros.
* **Dado** que no existen documentos para la combinación de filtros ingresada, **cuando** consulto, **entonces** el sistema muestra un mensaje claro indicando que no hay coincidencias y permite limpiar los filtros fácilmente.

#### **HU-3.3 — Consultar la ubicación topográfica completa y disponibilidad**

**Como** operario del archivo, **quiero** ver de un vistazo la ruta física exacta (incluyendo caja y carpeta) y el estado de disponibilidad de un documento desde los resultados de búsqueda **para** ir directamente al estante correcto sin abrir múltiples pantallas ni depender solo de pasar el mouse.

* **Dado** que encuentro un documento en los resultados de búsqueda, **cuando** visualizo su fila o detalle, **entonces** veo claramente: Estantería, Nivel, Sección, Caja y Carpeta (o etiqueta de "Material suelto"), Fechas extremas, Estado físico y Disponibilidad (`En bodega`, `En salida` con sublínea visible de solicitante y fecha límite, o `Extraviado`).

## 

## **Épica 4: Control de Salidas, Plazos y Reportes**

***Objetivo:** Controlar la salida física de expedientes respaldados por planilla de compromiso, vigilar el plazo de 5 días hábiles para la entrega de la copia autenticada, confirmar devoluciones y generar el informe de salidas. (Cubre RF-07, RF-08).* 

#### **HU-4.1 — Registrar salida física con planilla de compromiso y plazo de 5 días hábiles**

**Como** operario del archivo, **quiero** registrar la salida física de un documento indicando solicitante, dependencia, referencia de la planilla de compromiso y fecha de salida **para** llevar control formal y conocer la fecha límite de entrega de la copia autenticada.

* **Dado** que un documento está `En bodega` y en estado físico prestable, **cuando** registro su salida con los datos obligatorios y la referencia de planilla firmada, **entonces** el sistema calcula automáticamente la fecha límite sumando **5 días hábiles** (excluyendo fines de semana y festivos) y cambia la disponibilidad del documento a `En salida`.  
* **Dado** que intento registrar una salida sin ingresar el nombre del solicitante o la referencia de la planilla de compromiso, **cuando** guardo, **entonces** el sistema rechaza el registro e indica los campos faltantes.

#### **HU-4.2 — Bloquear salida de documentos no disponibles**

**Como** operario del archivo, **quiero** que el sistema impida registrar una salida si el documento ya se encuentra fuera del archivo o está extraviado **para** evitar registros duplicados o inconsistentes.

* **Dado** que un documento tiene una salida activa sin devolución registrada, **cuando** intento crear una nueva salida para ese mismo documento, **entonces** el sistema bloquea la operación e informa quién tiene actualmente el documento.  
* **Dado** que un documento tiene estado físico `Extraviado`, **cuando** intento registrar su salida, **entonces** el sistema bloquea la operación indicando su estado.

#### **HU-4.3 — Registrar devolución del original y entrega de copia autenticada**

**Como** operario del archivo, **quiero** registrar la devolución física del documento original y confirmar la entrega de la copia autenticada **para** cerrar el trámite y volver a marcar el expediente como disponible en bodega.

* **Dado** que selecciono una salida activa, **cuando** registro la fecha de devolución del original, la confirmación de entrega de copia autenticada y observaciones opcionales, **entonces** el trámite pasa a estado `Cerrado/Devuelto` y el documento vuelve a quedar `En bodega`.

#### **HU-4.4 — Alertar trámites próximos a vencer y vencidos**

**Como** operario del archivo, **quiero** distinguir visualmente las salidas activas que están próximas a cumplir los 5 días hábiles o ya están vencidas **para** hacer seguimiento oportuno antes de incumplir los plazos.

* **Dado** que existen salidas activas sin cierre, **cuando** la fecha actual supera la fecha límite de 5 días hábiles, **entonces** el sistema las marca automáticamente con estado visual `Vencido`.  
* **Dado** que consulto el listado de salidas, **cuando** filtro por trámites activos o vencidos, **entonces** puedo ver primero los casos urgentes ordenados por fecha límite más cercana.

#### **HU-4.5 — Generar informe de salidas físicas**

**Como** operario del archivo, **quiero** generar y descargar un informe de salidas físicas filtrado por rango de fechas, oficina y estado **para** entregar soportes de control interno cuando la universidad lo requiera.

* **Dado** que accedo al módulo de informes de salidas, **cuando** selecciono un rango de fechas (y opcionalmente oficina o estado) y solicito el informe, **entonces** el sistema genera un reporte legible y descargable que incluye: documento, tipo documental, oficina, solicitante, referencia de planilla, fecha de salida, fecha límite, fecha de devolución/entrega y estado.

## **Épica 5: Usuarios, Roles y Permisos Básicos**

***Objetivo:** Permitir que el administrador delegue tareas operativas a monitores/asistentes con permisos acotados y desactivación segura sin perder trazabilidad histórica.*

#### **HU-5.1 — Gestionar usuarios monitores/asistentes (solo Administrador)**

**Como** administrador del archivo, **quiero** crear, editar y desactivar cuentas de monitores/asistentes **para** delegar tareas operativas manteniendo trazabilidad individual.

* **Dado** que ingreso como `Administrador`, **cuando** accedo al módulo *Usuarios* y creo un `Monitor / Asistente` con nombre, correo, contraseña inicial y permisos seleccionados, **entonces** la cuenta queda activa y puede iniciar sesión con ese alcance.
* **Dado** que desactivo a un usuario (`is_active = false`), **cuando** intenta iniciar sesión o usar el panel, **entonces** el sistema bloquea el acceso conservando intacto su historial en salidas y reubicaciones.
* **Dado** que un usuario tiene rol `Monitor / Asistente`, **cuando** navega el panel, **entonces** el módulo *Usuarios* no aparece en su menú y cualquier acceso directo por URL responde `403`.

#### **HU-5.2 — Configurar y hacer cumplir permisos de un Monitor / Asistente**

**Como** administrador del archivo, **quiero** activar o desactivar permisos específicos a cada monitor mediante checkboxes **para** controlar exactamente qué acciones puede ejecutar sin comprometer el inventario.

* **Dado** que un monitor no tiene un permiso asignado (ej. `documents.relocate`, `loans.export` o `catalogs.manage`), **cuando** navega el panel, **entonces** esas acciones no se renderizan y las Policies bloquean cualquier intento.
* **Dado** que un administrador intenta quitarse su propio rol o desactivarse a sí mismo, **cuando** intenta guardar, **entonces** el sistema bloquea la acción para evitar dejar el aplicativo sin administrador.