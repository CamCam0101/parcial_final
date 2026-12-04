# Documentación de Endpoints REST - LogiTrans Express

Todos los endpoints (excepto `/auth/login`) requieren el encabezado HTTP de autenticación:
`Authorization: Bearer <token>`

---

## 1. Microservicio de Autenticación (`ms-auth` - Puerto 8081)

| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/auth/login` | Inicia sesión y genera token | `{ "usuario": "admin", "password": "..." }` | `200 OK` con token y datos del usuario |
| `POST` | `/auth/logout` | Cierra sesión e invalida token | Header `Authorization: Bearer <token>` | `200 OK` sesión cerrada |
| `GET` | `/auth/validar` | Valida si el token sigue activo | Header `Authorization: Bearer <token>` | `200 OK` token válido / `401` inválido |

---

## 2. Microservicio de Conductores (`ms-conductores` - Puerto 8082)

| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/conductores` | Lista conductores con filtros opcionales | Query: `?documento=`, `?licencia=`, `?estado=` | `200 OK` arreglo JSON de conductores |
| `GET` | `/conductores/{id}` | Obtiene el detalle de un conductor | Parámetro URL `id` | `200 OK` objeto conductor / `404` |
| `POST` | `/conductores` | Registra un nuevo conductor | `{ "nombres", "apellidos", "documento", "telefono", "correo", "numero_licencia", "categoria_licencia", "fecha_vencimiento_licencia" }` | `201 Created` conductor creado |
| `PUT` | `/conductores/{id}` | Edita información de un conductor | Campos a actualizar en JSON | `200 OK` conductor actualizado |
| `PATCH` | `/conductores/{id}/estado` | Cambia estado (`disponible`, `en_ruta`, `inactivo`) | `{ "estado": "disponible" }` | `200 OK` / `400` si está en ruta |

---

## 3. Microservicio de Vehículos (`ms-vehiculos` - Puerto 8083)

| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/vehiculos` | Lista vehículos con filtros opcionales | Query: `?placa=`, `?tipo=`, `?estado=` | `200 OK` arreglo JSON de vehículos |
| `GET` | `/vehiculos/{id}` | Obtiene el detalle de un vehículo | Parámetro URL `id` | `200 OK` objeto vehículo / `404` |
| `POST` | `/vehiculos` | Registra un nuevo vehículo | `{ "placa", "tipo_vehiculo", "capacidad_carga", "marca", "modelo" }` | `201 Created` vehículo creado |
| `PUT` | `/vehiculos/{id}` | Edita datos de un vehículo | Campos a actualizar en JSON | `200 OK` vehículo actualizado |
| `PATCH` | `/vehiculos/{id}/estado` | Cambia estado (`disponible`, `en_ruta`, `mantenimiento`, `inactivo`) | `{ "estado": "mantenimiento" }` | `200 OK` / `400` si está en ruta |

---

## 4. Microservicio de Rutas y Programación (`ms-rutas` - Puerto 8084)

### Catálogo de Rutas
| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/rutas` | Lista rutas o busca por ciudad | Query: `?ciudad=` (origen o destino) | `200 OK` arreglo JSON de rutas |
| `GET` | `/rutas/{id}` | Obtiene una ruta por ID | Parámetro URL `id` | `200 OK` objeto ruta / `404` |
| `POST` | `/rutas` | Crea una ruta nueva | `{ "ciudad_origen", "ciudad_destino", "distancia", "tiempo_estimado", "observaciones" }` | `201 Created` ruta creada |
| `PUT` | `/rutas/{id}` | Edita una ruta existente | Campos a actualizar en JSON | `200 OK` ruta actualizada |

### Programación y Reprogramación de Viajes
| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/programaciones` | Lista viajes programados con filtros | Query: `?conductor_id=`, `?vehiculo_id=`, `?estado=`, `?fecha=` | `200 OK` arreglo JSON de viajes |
| `GET` | `/programaciones/{id}` | Obtiene una programación por ID | Parámetro URL `id` | `200 OK` objeto viaje / `404` |
| `POST` | `/programaciones` | Programa viaje y marca conductor y vehículo `en_ruta` | `{ "conductor_id", "vehiculo_id", "ruta_id", "fecha_salida", "hora_salida", "fecha_estimada_llegada", "observaciones" }` | `201 Created` / `400` si no están disponibles |
| `PUT` | `/programaciones/{id}` | Reprograma fechas, conductor, vehículo u observaciones | `{ "conductor_id", "vehiculo_id", "fecha_salida", "hora_salida", "fecha_estimada_llegada", "observaciones" }` | `200 OK` viaje reprogramado |
| `PATCH` | `/programaciones/{id}/estado` | Cambia estado del viaje y libera recursos al finalizar/cancelar | `{ "estado": "en_transito" }` | `200 OK` / `400` transición inválida |

---

## 5. Microservicio de Viajes y Seguimiento (`ms-viajes` - Puerto 8085)

| Método | Endpoint | Descripción | Cuerpo / Parámetros | Respuesta esperada |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/seguimientos` | Consulta historial de novedades en ruta | Query opcional: `?programacion_viaje_id=` | `200 OK` arreglo JSON de seguimientos |
| `POST` | `/seguimientos` | Registra novedad y sincroniza estado del viaje en `ms-rutas` | `{ "programacion_viaje_id", "fecha", "hora", "estado", "novedad" }` | `201 Created` / `400` si intenta finalizar sin iniciar |