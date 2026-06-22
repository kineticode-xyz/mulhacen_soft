# Tarea 1 — Refactorización del código legacy (`crearCita`)

> Documento de análisis del componente PHP puro que reemplaza la función legacy.
> Pensado para explicar **qué estaba mal**, **qué decisiones tomé** y **por qué**.

---

## 1. El código legacy original

```php
function crearCita($datos)
{
    $db = mysqli_connect('localhost', 'root', '', 'clinica');
    if (!$datos['paciente_id'] || !$datos['dentista_id']) return 'ERROR';
    $inicio = $datos['fecha'] . ' ' . $datos['hora'];
    $fin = date('Y-m-d H:i:s', strtotime($inicio) + ($datos['duracion'] ?: '30') * 60);
    $sql = "INSERT INTO citas (paciente_id, dentista_id, inicio, fin, motivo) VALUES (" .
        $datos['paciente_id'] . "," . $datos['dentista_id'] . ",'" . $inicio . "','" . $fin . "','" . $datos['motivo'] . "')";
    mysqli_query($db, $sql);
    $id = mysqli_insert_id($db);

    return $id ? "OK" : "ERROR";
}
```

---

## 2. Problemas detectados

| # | Problema | Riesgo | Cómo lo resuelvo |
|---|----------|--------|------------------|
| 1 | **Inyección SQL.** Los valores se concatenan directamente en el `INSERT`. Un `motivo` con comillas o un `paciente_id` manipulado puede alterar la consulta. | Crítico (seguridad). | El componente no construye SQL. La persistencia se delega a una capa que usa Eloquent / sentencias preparadas. |
| 2 | **Credenciales y conexión hardcodeadas** dentro de la función (`mysqli_connect('localhost','root','',...)`). | Acoplamiento total, imposible de testear, secreto en código. | El componente no conoce la base de datos. Recibe datos y devuelve un resultado; no abre conexiones. |
| 3 | **Mezcla de responsabilidades.** La misma función valida, calcula fechas, construye SQL y persiste. | Imposible de mantener, testear o reutilizar. | Separo: la **lógica** (validar + calcular) vive en el componente puro; la **persistencia** vive fuera (servicio Laravel / repositorio). |
| 4 | **Aritmética de fechas frágil.** `strtotime($inicio) + ($datos['duracion'] ?: '30') * 60` opera sobre timestamps en segundos y mezcla string (`'30'`) con número. | Errores sutiles (cambios horarios, formatos), difícil de leer. | Uso `DateTimeImmutable` y `modify("+N minutes")`: manejo correcto y legible de fechas. |
| 5 | **Validación pobre.** Solo comprueba `!$paciente_id`. No valida duración, ni formato de fecha, ni nada más. | Datos inválidos llegan a la BD. | Validación explícita y temprana, con excepciones tipadas y mensajes claros. |
| 6 | **Devuelve strings `'OK'` / `'ERROR'`.** El llamante no sabe qué falló ni puede reaccionar. | Manejo de errores imposible. | Devuelve un objeto tipado (`ScheduledAppointment`) o lanza `InvalidAppointmentException`. |
| 7 | **Sin tipado.** `function crearCita($datos)` recibe un array opaco. | Errores en tiempo de ejecución, no de compilación. | Firma totalmente tipada (`int`, `string`, `?string`, `array`) + `declare(strict_types=1)`. |

---

## 3. Diseño de la solución

El componente vive en `app/Domain/Scheduling/` y es **PHP puro**: no importa nada de
Laravel. Su pureza se comprueba en los `use` (solo SPL: `DateTimeImmutable`,
`DomainException`), no en la ubicación física de la carpeta.

```
app/Domain/Scheduling/
├── AppointmentScheduler.php          # La lógica: valida + calcula el fin
├── ScheduledAppointment.php          # Resultado inmutable (cita ya calculada)
└── Exceptions/
    └── InvalidAppointmentException.php  # Error de dominio tipado
```

### Responsabilidades

- **`AppointmentScheduler`**: recibe los datos crudos, los valida, calcula el fin
  (`inicio + duración`) y produce un `ScheduledAppointment`. Si algo es inválido,
  lanza `InvalidAppointmentException`. No persiste, no toca la BD.
- **`ScheduledAppointment`**: objeto de resultado inmutable (`readonly`). Representa
  una cita válida con el fin ya calculado. Es el "contrato de salida".
- **`InvalidAppointmentException`**: extiende `\DomainException` (SPL nativa), no una
  excepción de Laravel, para no acoplar el dominio al framework. Usa *named
  constructors* (`missingPatient()`, `invalidDuration()`...) que documentan qué falló.

### Cómo se integra en la API (no es un ejercicio muerto)

El endpoint de creación de citas de Laravel **usa** este componente: el servicio de
aplicación llama a `AppointmentScheduler::schedule(...)` para obtener la cita validada
y calculada, y luego la persiste con Eloquent (incluida la relación con tratamientos).
Así la lógica de creación es pura y testeable sin base de datos, y la persistencia
queda en la capa de infraestructura, donde corresponde.

---

## 4. Principios aplicados

- **Separación de responsabilidades (SRP):** lógica de creación ≠ persistencia.
- **Inversión de dependencias:** el dominio no depende de infraestructura; los datos
  se le entregan y devuelve un resultado.
- **Estado inválido imposible de construir:** la validación ocurre antes de crear el
  `ScheduledAppointment`; si llega a existir, es válido.
- **Inmutabilidad:** `ScheduledAppointment` y las fechas (`DateTimeImmutable`) no mutan.
- **Tipado estricto y explícito:** `declare(strict_types=1)` + firma tipada.
- **Errores como excepciones tipadas**, no como valores de retorno mágicos.

---

## 5. Frase resumen para la entrevista

> "El problema del legacy no era solo el SQL inseguro. Era que **una sola función
> hacía de todo**: validaba, calculaba fechas, construía consultas y persistía. Lo
> separé en un componente de dominio puro que solo valida y calcula —testeable sin
> base de datos— y dejé la persistencia en la capa de Laravel. El SQL injection
> desaparece de raíz porque el componente ni siquiera conoce la base de datos."