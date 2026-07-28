# PRODUCT DESIGN SYSTEM 1.0
## VitaHome Design Language

### Estado: 🟢 AUTORIZADO POR CTO

---

## 1. Filosofía
Todo componente visual en VitaHome deberá transmitir:
- **Confianza:** Uso de geometrías estables, elementos bien alineados y proporciones matemáticas.
- **Calma:** Espacios en blanco generosos, ausencia de ruidos visuales innecesarios.
- **Claridad:** Mensajes directos, contraste alto, un solo llamado a la acción principal por vista.
- **Rapidez:** Interacciones fluidas, respuestas inmediatas (feedback visual), micro-animaciones eficientes.
- **Profesionalismo:** Estética limpia, médica pero moderna, sin adornos superfluos.
- **Humanidad:** Bordes ligeramente redondeados, lenguaje cercano, micro-textos empáticos.

**Nunca transmitir:**
- Caos (elementos desalineados o flotantes sin contexto).
- Sobrecarga (demasiada información en la misma pantalla).
- Ansiedad (alertas agresivas injustificadas o temporizadores de pánico).
- Complejidad (esconder funciones críticas detrás de múltiples clics).

---

## 2. Principios Visuales Oficiales

### 2.1. Jerarquía
El ojo del usuario debe ser guiado sin esfuerzo:
1. **Punto focal principal:** La acción que debe tomar (ej. "Solicitar Servicio") o la información más crítica (ej. "Médico en puerta").
2. **Contexto:** Información de soporte (ej. "Tiempo estimado: 5 min").
3. **Acciones secundarias:** Opciones alternativas (ej. "Cancelar", "Ver historial").

### 2.2. Espaciado
- El espacio en blanco es un elemento activo, no un sobrante.
- Agrupar elementos relacionados reduciendo el espacio entre ellos (Ley de Proximidad).
- Separar drásticamente secciones conceptualmente distintas.

### 2.3. Consistencia
- Si un botón primario es de un color y radio de borde, **todos** los botones primarios en todas las plataformas (Patient, Professional, Admin) deben ser iguales.
- La interacción debe ser predecible.

### 2.4. Legibilidad y Escaneabilidad
- Los usuarios no leen, escanean.
- Usar listas, negritas para palabras clave y jerarquía tipográfica (H1, H2, H3) estricta.

### 2.5. Accesibilidad
- Diseño centrado en el humano, desde jóvenes hasta adultos mayores.
- Uso de componentes táctiles grandes.
- Contraste validado para baja visión.

---

## 3. Tipografía
- **Principios:** Escalabilidad y neutralidad.
- **Comportamiento:** La tipografía debe adaptarse al tamaño de pantalla. Los títulos deben ser pesados y asertivos para indicar sección; los cuerpos de texto regulares y con interlineado generoso (mínimo 1.5) para facilitar la lectura de instrucciones médicas o términos.

---

## 4. Colores Semánticos
No definimos HEX, sino propósitos:
- **Color Brand / Primario:** Representa la identidad de VitaHome. Usado para acciones principales y elementos seleccionados. Transmite salud y tecnología.
- **Color Secundario / Acento:** Para destacar elementos que requieren atención sin ser críticos (ej. insignias, chips).
- **Color Success (Éxito):** Representa que todo está bien. Confirmaciones, llegadas, tareas completadas.
- **Color Warning (Advertencia):** Requiere atención o precaución. ETA prolongados, esperas, acciones irreversibles pero no destructivas.
- **Color Danger / Error:** Acciones destructivas (cancelar cita) o problemas (fallo de pago, profesional retrasado gravemente).
- **Color Background:** Fondos de la aplicación. Debe ser un tono muy suave para reducir fatiga visual (ej. gris muy claro o tono off-white).
- **Color Surface:** Tarjetas y modales. Debe contrastar sutilmente con el fondo para crear sensación de profundidad (elevación).
- **Color Text (High, Medium, Low):** Jerarquía de texto. Texto principal alto contraste, texto secundario contraste medio, texto deshabilitado bajo contraste.

---

## 5. Iconografía
- **Filosofía:** Los íconos son un soporte semántico, no decoración.
- Deben tener trazos consistentes, ser reconocibles universalmente y estar acompañados de texto (etiqueta) cuando la acción sea ambigua.
- Estilo: Limpio, línea o sólido dependiendo del estado (activo/inactivo), pero nunca mezclados al azar.

---

## 6. Estados de Componentes (Global)
- **Hover:** Ligero cambio de opacidad o sombra para indicar interactividad (solo dispositivos con puntero).
- **Focus:** Anillo de contorno altamente visible para navegación por teclado (Accesibilidad obligatoria).
- **Disabled:** Reducción de opacidad al 50%, sin eventos de puntero. Indica que la acción existe pero no está disponible.
- **Loading:** Sustitución de la etiqueta por un indicador de carga (spinner), manteniendo las dimensiones del componente intactas.
- **Success:** Feedback temporal (animación o cambio a color de éxito) al completar una acción.
- **Warning:** Borde o color de advertencia cuando la acción requiere confirmación.
- **Danger:** Color destructivo, a menudo requiriendo doble confirmación.
- **Offline:** Componentes críticos se desactivan con un aviso global o badge indicando pérdida de conexión, guardando el estado local si es posible.

---

## 7. Componentes Oficiales y Comportamiento Funcional

### Botones
- **Botón Primario:** Para la acción más importante de la pantalla. Solo debe haber UNO por vista (salvo excepciones justificadas).
- **Botón Secundario:** Alternativas válidas pero no prioritarias. Estilo visual menos pesado (borde o texto plano).
- **Botón de Riesgo:** Para acciones destructivas (Cancelar servicio, Eliminar cuenta). Requiere confirmación secundaria (Modal).

### Contenedores
- **Cards:** Agrupan información relacionada (ej. una cita). Son clicables solo si toda la tarjeta es una acción; de lo contrario, albergan botones.
- **KPI Cards:** Muestran un número grande y un título. Usadas en dashboards para métricas clave.

### Navegación y Progreso
- **Timeline:** Muestra el historial operativo cronológico. El nodo más reciente está destacado, los futuros están atenuados.
- **Stepper:** Guía flujos multi-paso (ej. solicitar servicio). Indica el paso actual, los completados y los pendientes. Permite regresar a pasos completados.
- **Tabs:** Alterna entre vistas hermanas (ej. "Hoy" vs "Historial"). No recargan la página entera estructuralmente.
- **Drawer:** Menú lateral o panel inferior. Usado para opciones de navegación (lateral) o acciones rápidas en móvil (bottom sheet).

### Indicadores de Estado
- **Estado de Atención:** Un indicador especializado (híbrido de ícono y texto) que siempre está visible durante un servicio activo, mostrando la fase actual (Asignando, En camino, En atención).
- **Badge:** Pequeño círculo numérico o punto, usado sobre íconos para indicar novedades (ej. notificaciones no leídas).
- **Chips:** Etiquetas compactas para categorías (ej. Especialidades) o filtros seleccionados. Pueden ser descartables (tienen una 'X').

### Feedback y Alertas
- **Toast:** Mensaje efímero de confirmación (ej. "Guardado correctamente"). Aparece y desaparece solo. No interrumpe.
- **Alertas:** Cajas de mensaje estáticas (Success, Info, Warning, Error) que permanecen en pantalla hasta que el usuario las descarta o resuelve el problema.
- **Modal:** Interrumpe el flujo crítico. Oscurece el fondo. Obliga al usuario a tomar una decisión (ej. confirmar cancelación) antes de continuar.

### Estados de Carga y Vacíos
- **Loader:** Spinner o barra de progreso indeterminada para acciones puntuales (botones, tablas).
- **Skeleton:** Marcadores de posición grises con la forma del contenido que va a cargar. Reduce la percepción de lentitud.
- **Empty States:** Pantallas amigables cuando no hay datos (ej. "No tienes citas"). Deben explicar por qué está vacío y proveer una acción primaria (ej. "Solicitar mi primera cita").
- **Error States:** Pantallas para fallos (404, 500, Offline). Jamás mostrar jerga técnica al usuario final. Incluir un botón de reintento o regreso al inicio.

### Datos y Formularios
- **Search:** Campo de entrada con ícono de lupa. Preferiblemente reactivo (búsqueda mientras escribe, con debounce).
- **Filters:** Controles (chips, dropdowns) que refinan una vista (Tablas o Listas). Deben indicar claramente cuándo están activos.
- **Tables:** Exclusivas para pantallas grandes o vistas administrativas. Deben tener columnas ordenables y paginación clara.
- **Maps:** Para tracking (Profesional en camino). Requieren controles de zoom, pin central identificable, y tarjeta flotante superpuesta con ETA.
- **Formularios:** Etiquetas (labels) siempre visibles, texto de ayuda (hint) debajo del input, validación en tiempo real (al perder el foco o escribir).

### Representación de Entidades
- **Avatar:** Foto de perfil circular o iniciales si no hay foto.
- **Professional Card:** Muestra foto, nombre, especialidad y calificación. Optimizado para transmitir autoridad médica.
- **Patient Card:** Muestra nombre, edad y un resumen clínico muy breve o motivo de atención. Optimizado para lectura rápida del médico.
- **Coordinator Card:** Tarjeta interna para asignar o ver responsables en el panel de operaciones.

### Experiencia del Servicio
- **Rating (Calificación):** Sistema de 5 estrellas o emojis. Debe ser táctil e inmediato.
- **Encuestas:** Formularios post-atención de 1 a 3 preguntas máximo, con saltos lógicos.

---

## 8. Responsive Design y Roles
- **Patient (Paciente):** Enfoque "Mobile-First" estricto. La experiencia es casi al 100% en smartphones. Botones muy grandes, navegación inferior (Bottom Navigation) preferida sobre barras laterales.
- **Professional (Profesional):** Híbrido Mobile/Tablet. El médico usa el móvil en la calle y la tablet/laptop para la Historia Clínica. Los formularios clínicos deben adaptarse fluidamente al ancho de pantalla.
- **Operations (Coordinador):** Enfoque "Desktop-First". Dashboards, múltiples tarjetas simultáneas, grillas complejas. Requiere ver mucha información de un vistazo sin hacer scroll infinito.
- **Enterprise (SuperAdmin):** Tablas de datos amplias, gráficos extensos y reportes. Optimizado para resoluciones grandes (1080p+).

---

## 9. Accesibilidad Obligatoria
- **Contraste:** Los colores de texto principal contra fondo deben superar el ratio 4.5:1 (WCAG AA).
- **Adulto mayor:** Tamaños de fuente base nunca inferiores a 16px (idealmente adaptables a preferencias del sistema operativo).
- **Lectura rápida:** Líneas de texto no mayores a 60-75 caracteres de ancho en pantallas grandes.
- **Tamaño táctil:** Cualquier elemento interactivo en móvil debe tener un área "clickeable" mínima de 44x44 pt/px.
- **Lenguaje claro:** Sin abreviaturas médicas oscuras para el paciente. Sin voz pasiva excesiva.
