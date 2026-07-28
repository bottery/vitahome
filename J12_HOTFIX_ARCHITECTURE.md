# HOTFIX PRECHECK — J1.2

**Contexto:** Resolución del Fatal Error `Cannot instantiate abstract class App\Models\BaseModel` en `SolicitudController::showCreateForm()`.
**Rol Ejecutor:** Architecture Master

---

## Validación Arquitectónica

### 1. ¿Por qué el Controller intenta instanciar BaseModel?
El desarrollador intentó ejecutar consultas SQL puras (`$base->query(...)`) de forma rápida para obtener las listas de los catálogos (especialidades, modalidades, profesionales, direcciones) necesarios para poblar los selectores (*dropdowns*) del formulario web. Al necesitar acceso al motor de base de datos, intentó instanciar la clase padre `BaseModel`, olvidando que por diseño del *Framework Core* esta clase es `abstract` y no puede ser instanciada directamente.

### 2. ¿Qué clase concreta debería utilizar?
A nivel estrictamente técnico (PHP), cualquier clase hija concreta (ej. `Paciente`) le habría permitido usar el método heredado `query()`. Sin embargo, a nivel arquitectónico, **ninguna**. El Controlador no debe instanciar modelos para ejecutar sentencias SQL.

### 3. ¿Debe utilizar un Service? ¿Un Repository? ¿Un Model específico?
**Debe utilizar un Service.** 
El Controlador ya tiene inyectado el `SolicitudService`. La solución correcta es solicitar los catálogos al servicio (ej. `$this->solicitudService->getCatalogosParaFormulario($pacienteId)`). Posteriormente, el *Service* se encargará de delegar la obtención de datos a un `CatalogoRepository` unificado o a modelos específicos (`EspecialidadModel`, `ModalidadModel`), centralizando la lógica de negocio y retornando un arreglo limpio al Controlador.

### 4. ¿Existen otros Controllers con el mismo patrón?
**No.** Tras ejecutar una auditoría profunda sobre todo el directorio `app/controllers/`, `SolicitudController.php` es el único archivo en todo el proyecto que incurre en el error de instanciar explícitamente `new BaseModel()`.

### 5. ¿La solución afecta únicamente al Controller? ¿O revela un problema de arquitectura mayor?
La solución **no afecta únicamente al Controller**. Afecta a tres capas:
- **Controller:** Debe limpiarse de sentencias SQL.
- **Service:** Debe ampliarse para orquestar la recopilación de los catálogos.
- **Models/Repositories:** Deben crearse o habilitarse los repositorios concretos para leer las tablas `especialidades`, `modalidades`, etc.

No obstante, **no revela un problema sistémico de arquitectura mayor**, sino un anti-patrón aislado (código espagueti) introducido por un desarrollador por conveniencia en un único archivo, violando el patrón *Fat Models, Thin Controllers* que el resto del sistema sí respeta.

---

## Dictamen Arquitectónico Oficial

Dado que el defecto está completamente contenido (aislado en el módulo de Solicitudes) y no exige alterar el Framework, la capa de enrutamiento ni el ORM base, la reparación es quirúrgica y delimitada.

# 🟢 HOTFIX LOCAL
