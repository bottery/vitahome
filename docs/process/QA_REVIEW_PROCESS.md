# 🧪 Proceso de Revisión QA (Gates 7 y 8)

En VitaHome MVP, las certificaciones de calidad se fragmentan en dos frentes especializados para brindar la mayor cobertura de seguridad y experiencia.

## 1. QA Funcional (Gate 7)
Valida que el software se comporte según lo descrito y exigido en la fase de Planificación y Políticas de UX.

**Qué valida QA Funcional:**
- **Casos Felices:** Ejecución secuencial exitosa de un flujo.
- **Casos Negativos Estándar:** Respuesta del frontend ante inputs de error (vacíos, tipos incorrectos).
- **Consistencia Visual:** Certificar que componentes Mobile nunca presenten tablas densas y que en Office existan herramientas apropiadas de ordenamiento. Empty States y mensajes de error correctos.

---

## 2. QA Arquitectura (Gate 8)
Valida la coraza y confiabilidad de los datos ante ataques, dobles clics o manipulaciones asíncronas no documentadas.

**Qué valida QA Arquitectura:**
- **Protección de Rutas por Rol:** Intento explícito de romper el middleware para consumir recursos de otro actor (Escalada de permisos, IDOR). Debe retornar código de estado 403 Forbidden.
- **Control de Concurrencia:** Saturar mediante *Postman* un endpoint con colisión (`FOR UPDATE`). Verifica que un doble intento simultáneo arroja conflicto sin crear duplicados.
- **CSRF Token Spoofing:** Alterar, remover o inyectar un CSRF inválido en peticiones de alteración. Debe rechazar rotundamente.
- **Test de Auditoría:** Validar retrospectivamente mediante la tabla `auditoria` que las acciones perpetradas generaron logs estables y honestos (User agent, IP, Acción).
