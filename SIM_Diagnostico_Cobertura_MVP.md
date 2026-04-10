# SIM - Diagnostico de Cobertura Funcional y Tecnica

Fecha: 2026-04-08
Base analizada: `corporat_sigma_db`
Repositorios revisados: `sim-web`, `laravel-sim`, `sigma-api`

## 1. Resumen ejecutivo

Actualmente, el proyecto tiene un avance importante en el panel web `sim-web` y en el modelo de datos, pero todavia no puede considerarse una solucion completa bajo la arquitectura que te pidieron.

Estado general:

| Area | Estado actual | Observacion |
|------|---------------|-------------|
| Base de datos | Alto | El esquema cubre bien el nucleo operativo |
| Panel web PHP | Medio-Alto | Hay varios modulos funcionales ya operativos |
| Backend Laravel para app | Medio-Bajo | Existe estructura, pero hay inconsistencias con la BD real |
| API alternativa `sigma-api` | Bajo | Usa nombres de campos en ingles y no coincide con tu esquema real |
| App Flutter/Android | No evidenciada | No se encontro codigo Flutter en este workspace |
| Offline-first real | Bajo | Existe la idea y tablas de apoyo, pero no una implementacion cerrada de punta a punta |
| Seguridad/QA/DevOps | Bajo-Medio | Hay login, roles y CSRF en web, pero faltan permisos granulares, pruebas y despliegue consistente |

Conclusion corta:

- Si puedes demostrar que ya tienes un MVP web funcional.
- No puedes afirmar todavia que la solucion movil offline-first ya este implementada.
- Antes de avanzar con nuevas funciones, conviene unificar el backend y cerrar la arquitectura tecnica real.

## 2. Matriz de cobertura funcional

| Modulo | Requerido | Ya existe hoy | Faltante / brecha | Estado | Prioridad |
|-------|-----------|---------------|-------------------|--------|-----------|
| Login y acceso | Login, recuperacion, seleccion de operacion/proyecto, roles | Login web con usuario y contrasena; gestion de usuarios y roles basicos | Recuperacion de acceso, seleccion de proyecto/operacion, permisos granulares por accion | Parcial | Alta |
| Activos y equipos | Maestro de equipos, categorias, ubicaciones, estado, criticidad, historico, manuales | CRUD de equipos, categorias, ubicaciones, estado, criticidad, detalle basico | Tipos de activo formales, componentes, proyectos/operaciones, historico tecnico mas estructurado | Parcial | Alta |
| Partes diarios operativos | Fecha, turno, equipo, horometro, kilometraje, combustible, consumo estimado, incidentes, fallas, observaciones, fotos | Registro de fecha, turno, equipo, horometro, km, incidentes y observaciones | Combustible dentro del parte, consumo estimado, fotos/evidencia, flujo movil real, validaciones de negocio mas fuertes | Parcial | Alta |
| Reporte de fallas | Equipo, criticidad, descripcion, evidencia, ubicacion, envio rapido desde campo | Formulario web de fallas con tipo, prioridad, descripcion, impacto, notificacion y cambio de estado | Foto, video, audio a texto, ubicacion capturada, flujo movil de campo | Parcial | Alta |
| Gestion de fallas | Asignacion, seguimiento, prioridad, causa raiz, acciones correctivas | Detalle de falla, asignacion, cambio de estado, causa raiz, accion correctiva, OT relacionada | SLA formal, escalamiento automatico, adjuntos, bitacora de seguimiento | Parcial | Alta |
| Ordenes de trabajo | Numero, activo, tipo, prioridad, tecnico, materiales, horas hombre, costo, causa raiz, tiempo de parada | Creacion, kanban, detalle, checklist, materiales, horas, costos, cierre y relacion con fallas | Firma/validacion, aprobacion de cierre, trazabilidad mas robusta de mano de obra, reserva previa de repuestos | Parcial | Alta |
| Preventivos | Programacion por horas/km/tiempo, checklist, alertas, repuestos previstos | Planes de mantenimiento, tareas, proximos vencimientos, generacion de OT | Motor de programacion mas confiable, alertas automaticas cerradas, reglas mixtas y ejecucion desde app movil | Parcial | Alta |
| Predictivo | Vibracion, temperatura, tendencias, anomalias | Estructura conceptual nada mas | No hay integracion con sensores ni modelos predictivos reales | No implementado | Media |
| Combustible | Registro, consumo teorico vs real, desviaciones, analisis por equipo/operador/turno/frente | Registro y resumen web, variacion simple y alertas basicas de sobreconsumo | Consumo teorico real, ranking formal, analisis por operador/turno/frente, reglas de perdida/fuga | Parcial | Alta |
| Neumaticos | Posicion, montaje, retiro, rotacion, reencauche, desgaste, vida util, costo por hora/km | Registro, montaje, desmontaje, posicion, reencauche e historial basico | Rotaciones, desgaste, vida util analitica, costo por hora/km, desempeno por operador/ruta | Parcial | Media-Alta |
| Inventario y repuestos | Catalogo, stock, minimo/maximo, criticos, ingresos/egresos, reserva OT, consumo, trazabilidad | Catalogo, stock actual, min/max, criticos, movimientos, detalle de repuestos, alertas basicas | Reserva/liberacion real para OT, consumo por activo formal, kardex consolidado confiable, mas bodegas/estantes | Parcial | Alta |
| Compras | Solicitud, aprobacion, cotizaciones, OC, recepcion, proveedor historico, vinculo con activo/repuesto | Solicitudes, aprobacion/rechazo, orden de compra, recepcion, proveedores | Cotizaciones comparativas, recepcion parcial, flujo de compra mas completo, relacion fuerte con activo/OT | Parcial | Media-Alta |
| Base de conocimientos | Manuales, PDF, fichas, busqueda, categorizacion | Modulo documental con categorias y etiquetas | Carga real de archivos, versionado, visualizacion, almacenamiento formal y permisos | Parcial | Media |
| Notificaciones y alertas | Alertas por falla critica, mantenimiento, stock, OT, correo/mensajeria | Tabla de notificaciones y visualizacion web | Automatizacion completa, correo, WhatsApp, reglas por evento, preferencias por usuario | Parcial | Media-Alta |
| Reportes y analitica | Dashboard gerencial, disponibilidad, MTBF, MTTR, costos, top fallas, cumplimiento | Dashboard web y modulo de reportes con KPIs y graficos basicos | Indicadores consolidados y confiables, exportacion, costo por tonelada, rotacion inventario, mayor profundidad gerencial | Parcial | Alta |
| Roles de usuario | Operador, mecanico, supervisor, bodega, compras, gerencia, admin | Roles en BD y control basico en web | Permisos finos por accion/modulo, auditoria por permiso, politica de autorizacion mas formal | Parcial | Alta |
| App Android de campo | Login, dashboard simple, parte diario, reportar falla, OT, inventario rapido, alertas | No se encontro proyecto Flutter en el workspace | La app movil como producto todavia no esta evidenciada aqui | No implementado | Critica |
| Offline-first | BD local, cola local, sincronizacion, lectura local, confirmacion de sync | Tabla `sincronizacion_pendiente`, campos `sincronizado`, rutas API pensadas | Cliente movil local, cola real, reconciliacion de conflictos, pull/push consistente, fuente local de verdad | Parcial-Bajo | Critica |

## 3. Lo que ya tienes bien resuelto

Estas piezas ya te sirven para defender que el proyecto no esta en cero:

- Esquema de base de datos bastante completo para mantenimiento, repuestos, compras, combustible, neumaticos y KPI.
- Panel web operativo en PHP tradicional con los modulos principales:
  - equipos
  - partes diarios
  - fallas
  - ordenes de trabajo
  - planes preventivos
  - inventario
  - compras
  - proveedores
  - combustible
  - neumaticos
  - documentos
  - usuarios
  - reportes
- Relacion entre fallas y OT ya contemplada.
- Costos de materiales y OT ya contemplados.
- Tabla de notificaciones ya presente.
- Tabla `personal_access_tokens` ya presente, lo que encaja con Sanctum si se decide consolidar Laravel.
- Estructura de sincronizacion prevista en BD con `sincronizacion_pendiente` y varios campos `sincronizado`.

## 4. Brechas tecnicas importantes

### 4.1 Existen tres caminos tecnicos al mismo tiempo

Hoy el repo muestra tres frentes:

- `sim-web`: panel web PHP tradicional, el mas funcional hoy.
- `laravel-sim`: intento de backend/API Laravel alineado al negocio.
- `sigma-api`: otro backend Laravel/API, pero con nombres de campos en ingles.

Esto genera dispersion tecnica. Antes de crecer, conviene decidir un unico backend oficial.

### 4.2 `sim-web` es lo mas maduro, pero sigue siendo MVP

Es el frente que hoy mejor representa el sistema funcionando. Sin embargo:

- no es offline-first
- no es app movil
- no tiene permisos granulares
- no tiene subida documental real
- no centraliza una arquitectura API limpia

### 4.3 `laravel-sim` tiene buena direccion, pero hoy esta inconsistente

Problemas detectados:

- Las rutas web apuntan a controladores `Web` que no estan presentes.
- La API de partes diarios usa campos que no coinciden con tu BD real.
- La sincronizacion usa timestamps `created_at/updated_at` y campos como `leida`, cuando tu esquema real usa `creado_en/actualizado_en` y `leido`.
- El modelo `Usuario` define `esmecanico()` en minuscula, mientras los controladores usan `esMecanico()`, lo que puede romper logica de roles.

Conclusion:

- `laravel-sim` parece ser el camino correcto a consolidar.
- Pero aun necesita una fase de alineacion fuerte con la BD real.

### 4.4 `sigma-api` no coincide con tu base en espanol

Usa nombres como:

- `internal_code`
- `current_horometer`
- `username`
- `is_active`
- `asset_id`

Tu BD real usa:

- `codigo_interno`
- `horometro_actual`
- `nombre_usuario`
- `activo`
- `equipo_id`

Conclusion:

- `sigma-api` no deberia ser el backend base si vas a trabajar sobre `corporat_sigma_db` tal como esta hoy.

### 4.5 La app Flutter no esta en este workspace

No se encontro:

- `pubspec.yaml`
- `lib/main.dart`
- archivos `.dart`

Por tanto, a dia de hoy no puedo validar:

- pantallas moviles
- sincronizacion local
- base local
- consumo de API
- arquitectura offline-first real

### 4.6 Inventario: la idea esta bien, pero falta cerrar reglas

Tu modelo de negocio pide:

- ingresos
- egresos
- ajustes
- reservas
- liberaciones

Pero el formulario web de movimientos actualmente solo trabaja con:

- `INGRESO`
- `EGRESO`
- `AJUSTE`

Ademas, el stock se actualiza tanto por trigger como por actualizaciones directas en algunos flujos, lo cual puede causar duplicidad o inconsistencias si no se unifica la regla.

## 5. Gap analysis por prioridad

### Prioridad critica

Estas brechas impiden decir que la arquitectura pedida ya esta cumplida:

1. Definir un backend unico oficial.
2. Tener la app movil Flutter/Android realmente construida.
3. Implementar sincronizacion offline-first de punta a punta.
4. Alinear API, modelos y base de datos con un mismo lenguaje de campos.

### Prioridad alta

Estas son las que mas impactan el MVP operativo:

1. Completar partes diarios con evidencia y combustible integrado.
2. Completar fallas desde campo con adjuntos y ubicacion.
3. Robustecer OT con reserva/consumo real de repuestos.
4. Mejorar inventario para OT, reservas y trazabilidad por activo.
5. Consolidar reportes y KPIs confiables.
6. Mejorar permisos y seguridad operativa.

### Prioridad media

1. Compras con cotizaciones y recepciones parciales.
2. Base documental con subida real de archivos.
3. Neumaticos con rotacion, desgaste y costo por vida util.
4. Alertas multicanal.
5. Exportaciones y analitica mas ejecutiva.

### Prioridad baja o fase 3

1. Predictivo con sensores/IoT.
2. IA y analitica avanzada.
3. Integraciones ERP/SCADA/GPS/WhatsApp complejas.

## 6. Recomendacion estrategica realista

Si el objetivo es ordenar el proyecto y poder hablar claro con un desarrollador o software factory, la recomendacion seria:

### Decision tecnica

Tomar `laravel-sim` como base oficial del backend y panel futuro, y dejar `sim-web` como referencia funcional para migrar modulo por modulo.

No recomiendo mantener en paralelo:

- `sim-web`
- `laravel-sim`
- `sigma-api`

porque eso te va a fragmentar tiempo, pruebas y mantenimiento.

### Camino recomendado

1. Congelar `sigma-api`.
2. Usar `sim-web` como mapa de lo que ya funciona.
3. Corregir y alinear `laravel-sim` con la BD real en espanol.
4. Construir la app Flutter contra ese backend unico.

## 7. MVP real recomendado para defender el proyecto

Si necesitas una version "seria pero alcanzable", el MVP deberia quedar asi:

### MVP funcional

- Login y roles
- Maestros de equipos
- Parte diario
- Reporte de fallas
- Ordenes de trabajo basicas
- Inventario basico
- Combustible
- Dashboard web
- API movil
- Sincronizacion offline-first

### MVP excluye por ahora

- Predictivo real
- Cotizaciones complejas
- Recepcion parcial avanzada
- Rotaciones complejas de neumaticos
- Integraciones externas
- IA

## 8. Como explicarlo a un desarrollador o socio tecnologico

Puedes explicarlo asi:

"El sistema ya cuenta con una base de datos bastante completa y con un MVP web funcional en PHP para equipos, fallas, ordenes de trabajo, inventario, compras, combustible, neumaticos y reportes. Sin embargo, la arquitectura definitiva todavia no esta consolidada porque existen dos implementaciones Laravel parcialmente alineadas y la app movil offline-first aun no esta incorporada en este repositorio. El siguiente paso es unificar el backend, alinear API y base de datos, y construir el cliente movil Flutter con sincronizacion local/remota."

## 9. Siguiente entregable recomendado

Despues de este diagnostico, lo mas util seria producir estos tres documentos:

1. Backlog MVP priorizado por sprints
2. Mapa de pantallas web y movil
3. Diagrama de arquitectura tecnica objetivo

## 10. Dictamen final

Dictamen actual del proyecto:

- Base de datos: fuerte
- Web administrativa: funcional en nivel MVP
- Backend API unificado: no consolidado
- Flutter/offline-first: pendiente de evidencia o desarrollo
- Listo para piloto tecnico serio: todavia no
- Listo para una fase formal de consolidacion: si

En una frase:

SIM ya tiene un nucleo funcional valioso, pero todavia le falta cerrar la arquitectura movil y la unificacion tecnica para cumplir por completo con lo que te pidieron.
