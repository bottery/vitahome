# Política de Validación de Contratos (Contract Validation Policy)

Esta política define el estándar innegociable de comunicación de datos entre las distintas capas de la arquitectura MVC de VitaHome.

## Flujo de Datos Oficial

El flujo de información debe respetar la siguiente cascada direccional estricta:
**Service ➔ Controller ➔ View**

### 1. Service ➔ Controller
El **Service** es la única capa autorizada para orquestar la lógica de negocio y ensamblar estructuras de datos.
- **Formato Obligatorio:** Los métodos del Service deben retornar objetos `stdClass`, arrays asociativos predecibles, o lanzar Excepciones (`BusinessException`, `ValidationException`).
- **Prohibido:** Retornar HTML, vistas renderizadas, o variables superglobales.

### 2. Controller ➔ View
El **Controller** actúa exclusivamente como puente de transporte.
- **Responsabilidad:** Recibe el contrato del Service y lo inyecta intacto en la vista.
- **Formato Obligatorio:** Debe pasar un array asociativo limpio al método `View::render()`.
- **Prohibido:** Mutar los datos devueltos por el Service antes de pasarlos a la Vista (e.g., calcular insignias HTML, concatenar strings para presentación). Si un dato necesita formato de presentación, debe venir formateado desde el Service o manejarse en la Vista mediante Helpers puros.

## Mecanismos de Validación

1. **Tipado Estricto (Strict Typing):** Todo método en el Service debe declarar su tipo de retorno (e.g., `array`, `stdClass`, `void`).
2. **Validación de Estructura (Integration Gate):** Durante la revisión de código, se debe verificar que el array asociativo devuelto por el Service coincida exactamente con lo esperado en la firma del método.
3. **Prohibición de Variables Reservadas:** Validado por el `ViewNamingConvention` y el Core. El Controller no puede usar claves como `data` o `layout` al enviar información a la Vista.
