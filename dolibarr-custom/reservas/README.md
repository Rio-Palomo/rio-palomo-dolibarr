# Reservas unificadas para Dolibarr

El módulo `reservas` administra en una sola sección las reservas de ranchos, cabinas y salones.

## Funciones

- Precarga 15 ranchos: 1–8 pequeños, 9–12 medianos y 13–15 grandes.
- Permite configurar el precio de cada rancho y capacidad, nombre y precio de los salones.
- Mantiene la administración de cabinas, tipos, tarifas y desayuno del módulo anterior.
- Crea y edita reservas con validación de cliente, fechas y disponibilidad; evita traslapes entre reservas nuevas y reservas antiguas de cabinas.
- Incluye en una sola lista las reservas nuevas y las reservas existentes de cabinas. Las reservas anteriores conservan sus importes y pueden editarse desde esa lista.

## Activación

Desactiva el módulo anterior **Cabinas** y activa **Reservas** desde Configuración → Módulos. El módulo antiguo se declara incompatible para evitar dos menús y dos permisos para la misma operación. Desactivar Cabinas no elimina sus tablas; Reservas las sigue usando para conservar las cabinas, tarifas y reservas guardadas.

Después de activar Reservas, entra a Reservas → Espacios para configurar precios de ranchos y agregar salones. Administra cabinas desde Reservas → Cabinas y los tipos desde Reservas → Tipos de cabina.
