# GO LIVE BLOCKERS
## Bloqueantes Críticos (P0)

1. **[BLOCKER-001] Carencia Total de Lógica JavaScript en Producción**
   - No existe un bundle o archivos JS en `public/js`. Impide AJAX, Modales, Validaciones UI y Experiencia Single Page o reactiva parcial.

2. **[BLOCKER-002] Funciones Administrativas Incompletas (Mocks/Placeholders)**
   - El dashboard de administrador muestra secciones falsas ("Próximamente") y carece de separación de responsabilidades (Repository pattern faltante).

3. **[BLOCKER-003] Manejo de Pagos Incompleto**
   - El Checkout tiene flujos donde se asignan métodos por defecto (ID 5) sin integraciones de pasarela operativas.

4. **[BLOCKER-004] Interfaz Propensa a Atrapamientos (Error Pages)**
   - Las vistas de error utilizan `javascript:history.back()`, lo cual puede atrapar al usuario en un loop si el historial no existe o redirige al mismo error.
