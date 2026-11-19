# Reservas unificadas para Dolibarr

El módulo `reservas` administra en una sola sección las reservas de ranchos, cabinas y salones.

## Funciones

- Precarga 15 ranchos: 1–8 pequeños, 9–12 medianos y 13–15 grandes.
- Permite configurar el precio de cada rancho y capacidad, nombre y precio de los salones.
- Mantiene la administración de cabinas, tipos, tarifas y desayuno del módulo anterior.
- Crea y edita reservas con validación de cliente, fechas y disponibilidad; evita traslapes entre reservas nuevas y reservas antiguas de cabinas.
- Incluye en una sola lista las reservas nuevas y las reservas existentes de cabinas. Las reservas anteriores conservan sus importes y siguen participando en la verificación de disponibilidad.

## Activación

Desactiva el módulo anterior **Cabinas** y activa **Reservas** desde Configuración → Módulos. El módulo antiguo se declara incompatible para evitar dos menús y dos permisos para la misma operación. Desactivar Cabinas no elimina sus tablas; Reservas las sigue usando para conservar las cabinas, tarifas y reservas guardadas.

Después de activar Reservas, entra a Reservas → Espacios para configurar precios de ranchos y agregar salones. Administra cabinas desde Reservas → Cabinas y los tipos desde Reservas → Tipos de cabina.

## Estructura del código

- `reservations_list.php` es el punto de entrada de reservas: carga Dolibarr, comprueba permisos y token, procesa acciones y selecciona la vista.
- `class/ReservasRepository.php` comparte la conexión Dolibarr y la entidad actual para todos los repositorios.
- `class/BookingRepository.php` concentra las consultas de clientes, recursos, calendario y listado, además de la disponibilidad y persistencia de reservas. También sincroniza los estados y eliminaciones con las tablas heredadas de cabinas.
- `spaces_list.php` coordina la administración de ranchos y el salón; `class/SpaceRepository.php` contiene sus consultas y escrituras, y `tpl/spaces_list.tpl.php` presenta la pantalla.
- `cabins_list.php`, `cabin_types_list.php` y `ranch_types_list.php` coordinan las pantallas de mantenimiento. `CabinRepository.php`, `CabinTypeRepository.php` y `RanchTypeRepository.php` aíslan sus consultas; las plantillas en `tpl/` presentan los formularios y listas.
- `lib/reservas.lib.php` contiene funciones compartidas y el cálculo de tarifas, desayuno y descuentos.
- `tpl/reservation_form.tpl.php` y `tpl/reservation_list.tpl.php` presentan el formulario y el calendario/listado.
- `js/reservation-page.js` controla la selección de espacios, filtros y búsqueda; `js/reservation-estimate.js` actualiza la estimación del formulario.
- `admin/schedule.php` valida y guarda horarios y descuentos; `tpl/admin_schedule.tpl.php` presenta su formulario. `core/modules/modReservas.class.php` registra el módulo, sus permisos y menús.
- `sql/` define las tablas nuevas y las tablas heredadas que se conservan para compatibilidad.

El recorrido típico es: la página valida la petición y los permisos, el repositorio consulta o guarda los datos, y la plantilla genera el HTML. Las reglas de precio se comparten desde la biblioteca del módulo. Las plantillas reciben los datos preparados por el controlador y no ejecutan consultas SQL.
