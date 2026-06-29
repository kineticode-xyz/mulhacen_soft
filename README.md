# API de Agenda para Clínica Dental

API REST para la gestión de citas de una clínica dental: autenticación de recepcionista, alta de pacientes, creación de citas y listado de citas por día. Incluye un componente en PHP puro que refactoriza la lógica legacy de creación de citas.

## Stack

- **PHP 8.2**
- **Laravel 12**
- **MariaDB 11**
- **Laravel Sanctum** (autenticación por token)
- **Docker / Docker Compose** (entorno reproducible)
- **PHPUnit** (tests)

---

## Requisitos para ejecutar

Solo necesitas **Docker** y **Docker Compose** instalados. No hace falta PHP, Composer ni MariaDB en local: todo corre en contenedores.

---

## Instalación y arranque

```bash
# 1. Levantar los contenedores (PHP + Apache + MariaDB)
docker compose up -d --build

# 2. Instalar dependencias
docker compose exec app composer install

# 3. Preparar el fichero de entorno
docker compose exec app cp .env.example .env
docker compose exec app php artisan key:generate

# 4. Ejecutar migraciones y seeders (crea tablas + datos de prueba)
docker compose exec app php artisan migrate --seed
```

> **Nota sobre el `.env`:** la conexión a base de datos debe apuntar al servicio `db`
> (no a `localhost`), porque dentro de la red de Docker los contenedores se localizan
> por el nombre del servicio. Los valores correctos son:
> ```
> DB_CONNECTION=mysql
> DB_HOST=db
> DB_PORT=3306
> DB_DATABASE=clinic
> DB_USERNAME=clinic
> DB_PASSWORD=clinic
> ```

> **Permisos (si la app no carga):** si Laravel no puede escribir en `storage`, ejecutar:
> ```bash
> docker compose exec app chown -R www-data:www-data storage bootstrap/cache
> ```
> (El Dockerfile ya lo aplica en el build, pero el montaje por volumen en algunos
> sistemas puede requerirlo manualmente.)

La API queda disponible en **http://localhost:8080**.

Nota: El proyecto incluye configuración .devcontainer/ para desarrollo con VS Code Dev Containers.

### Credenciales de prueba (recepcionista)

El seeder crea un usuario de acceso:

- **Email:** `recepcionista@pruebasmulhacen.com`
- **Contraseña:** `0dHGgfh49v`

---

## Lanzar los tests

```bash
docker compose exec app php artisan test
```

---

## Endpoints

Todas las respuestas siguen un formato JSON estándar con `message` y `data`. Salvo el login, todos los endpoints requieren el token en la cabecera `Authorization: Bearer {token}`.

### 1. Login

```
POST /api/login
```
```json
{
  "email": "recepcionista@pruebasmulhacen.com",
  "password": "0dHGgfh49v"
}
```
Devuelve un token Sanctum. Credenciales incorrectas → `422`.

### 2. Crear paciente

```
POST /api/patients
```
```json
{
  "name": "Juan Pérez",
  "email": "juan.perez@example.com",
  "phone": "600123456",
  "note": "Alergia a la penicilina"
}
```

### 3. Crear cita

```
POST /api/appointments
```
```json
{
  "patient_id": 1,
  "dentist_id": 1,
  "starts_at": "2026-06-23 10:00",
  "duration_minutes": 60,
  "reason": "Revisión general",
  "treatment_ids": [1, 2]
}
```
El fin de la cita (`ends_at`) se calcula a partir del inicio y la duración.

**Respuestas de error:**
- `422` — datos inválidos (paciente/dentista inexistente, duración no positiva, fecha mal formada, etc.).
- `409` — el dentista ya tiene una cita que solapa con el horario solicitado.

### 4. Listar citas por día

```
GET /api/appointments?date=2026-06-23
```
Devuelve las citas de ese día con: id, inicio, fin, dentist_id, patient_id, treatment_ids y motivo.

### 5. Logout

```
POST /api/logout
```
Revoca el token actual.

### Ejemplo de llamada completa (curl)

```bash
# Login y captura del token
TOKEN=$(curl -s -X POST http://localhost:8080/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"recepcionista@pruebasmulhacen.com","password":"0dHGgfh49v"}' \
  | sed -E 's/.*"token":"([^"]+)".*/\1/')

# Crear cita
curl -X POST http://localhost:8080/api/appointments \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"patient_id":1,"dentist_id":1,"starts_at":"2026-06-23 10:00","duration_minutes":60,"reason":"Revisión general","treatment_ids":[1,2]}'

# Listar citas del día
curl "http://localhost:8080/api/appointments?date=2026-06-23" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

---

## Modelo de datos

- **users** — recepcionista (usuario de la aplicación que se autentica).
- **patients** — nombre, email (único), teléfono, nota.
- **specialities** — catálogo de especialidades (Ortodoncia, Prótesis, Cirugía, Diagnosis, General).
- **dentists** — nombre y apellidos. Relación muchos-a-muchos con especialidades (`dentist_speciality`, clave primaria compuesta).
- **treatments** — nombre, duración (minutos), precio en céntimos, y especialidad (relación 1:N: cada tratamiento pertenece a una especialidad).
- **appointments** — paciente, dentista, inicio, fin, duración, motivo (opcional).
- **appointment_treatment** — tabla pivote (muchos-a-muchos entre cita y tratamientos), con clave primaria compuesta.

> La relación dentista–tratamiento es **derivada** vía especialidad: un dentista puede aplicar los tratamientos de las especialidades que practica. No se modela una tabla directa dentista–tratamiento porque el enunciado relaciona ambos a través de la especialidad.
---

## Refactorización del código legacy (Tarea 1)

El componente que reemplaza la función legacy `crearCita` vive en `app/Domain/Scheduling/`
y es **PHP puro** (no importa nada de Laravel). Encapsula la validación y el cálculo de
la cita, separando la lógica de la persistencia.

El análisis detallado de los problemas del legacy y las decisiones de la refactorización
está en **[`docs/REFACTOR_LEGACY.md`](docs/REFACTOR_LEGACY.md)**.

Se prueba de forma aislada (sin base de datos) en `tests/Unit/AppointmentSchedulerTest.php`.

---

## Decisiones de arquitectura

- **Laravel 12 sobre PHP 8.2.** Se descartó la rama 11 por advisories de seguridad activos en sus versiones, y no se subió a 13 para no forzar PHP 8.3 sin necesidad para el alcance del ejercicio.

- **Recepcionista = tabla `users` nativa.** El enunciado lo describe como "usuario de la aplicación". Con un único actor que se autentica, montar un guard propio sería sobreingeniería. En un sistema con varios roles, se separarían usuarios de administración de actores de negocio.

- **Capa de servicio solo donde aporta.** La creación de citas usa un `AppointmentService` porque concentra lógica de negocio (validación de dominio, cálculo del fin, asociación de tratamientos, atomicidad). En cambio, crear un paciente es un CRUD puro y usa Eloquent directo desde un controlador fino: añadir capas ahí sería sobreingeniería.

- **Componente de dominio en PHP puro.** La lógica de creación de cita (refactor del legacy) está desacoplada del framework y es testeable sin base de datos. La persistencia se delega a la capa de aplicación (Eloquent).

- **Dinero en céntimos enteros.** El precio de los tratamientos se guarda como entero (`price_cents`), nunca como decimal/float, para evitar errores de redondeo. La conversión a euros es responsabilidad de la presentación.

- **`ends_at` calculado y persistido.** El fin de la cita se calcula al crear (inicio + duración) y se guarda, de modo que el listado lo sirve directamente y queda fijado tal como se calculó.

- **Tabla pivote con clave primaria compuesta.** Impide asociaciones duplicadas cita-tratamiento por diseño del esquema, no por código.

- **Índice compuesto `(dentist_id, starts_at)`** para optimizar el listado de citas por día.

- **Prevención de N+1.** El listado de citas usa eager loading (`with('treatments')`), evitando una consulta por cada cita.

- **Validación y normalización en el borde.** Cada entrada se valida con Form Requests; los datos de paciente se normalizan (trim, email a minúsculas) antes de validar.

- **Mensaje de login genérico.** Ante credenciales incorrectas no se revela si el email existe, para evitar enumeración de usuarios.

---

## Trabajo pendiente / fuera de alcance

Implementado tras la primera entrega:

- **Datos del enunciado en los seeders.** Recepcionista, dentistas, tratamientos y especialidades se cargan con los datos exactos de la especificación.
- **Especialidades modeladas** como entidad propia, con sus relaciones (dentista–especialidad M2M, tratamiento–especialidad 1:N).
- **Mapeo de excepciones de dominio a HTTP.** `InvalidAppointmentException` se traduce a un `422` con el formato de error estándar de la API, mediante un handler central en `bootstrap/app.php`.
- **Validación de solapamiento de citas.** Un dentista no puede tener dos citas que se solapen; se devuelve `409 Conflict`. Cubierto con tests de integración.

Quedan como posibles mejoras:

- **Condición de carrera en el solapamiento.** La comprobación se hace dentro de la transacción de creación, justo antes de insertar. Bajo concurrencia alta, dos peticiones simultáneas para el mismo hueco podrían pasar ambas la comprobación antes de insertar. Una solución robusta sería un bloqueo pesimista (`lockForUpdate`) sobre las citas del dentista, o una restricción de exclusión a nivel de base de datos.
- **Más feature tests.** Hay tests de integración del solapamiento; ampliarlos al resto de endpoints (login, alta de paciente, listado) sería el siguiente paso.
- **Colección Postman** como alternativa a los ejemplos curl.
