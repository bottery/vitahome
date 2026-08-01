# 📲 Guía: instalar VitaHome como app

VitaHome es una **PWA (Progressive Web App)**: se instala directamente
desde el navegador, sin tiendas de aplicaciones. Al instalarla obtienes
ícono en la pantalla de inicio, pantalla completa (sin barra del
navegador), arranque instantáneo y página de "sin conexión" propia.

---

## Requisito previo (importante)

Los navegadores **solo permiten instalar una PWA desde una conexión
segura**:

| Dónde está la app | ¿Se puede instalar? |
|---|---|
| `http://localhost/...` (el mismo PC del XAMPP) | ✅ Sí — localhost es contexto seguro |
| `http://192.168.x.x/...` (celular en la misma red WiFi) | ❌ No — HTTP plano no es seguro |
| `https://tudominio.com/...` (hosting con certificado SSL) | ✅ Sí — el escenario real de producción |

> **Para probar en el celular hoy**, sin hosting, hay dos caminos:
> túnel HTTPS temporal (p. ej. `ngrok http 80`, que da una URL
> `https://...` pública apuntando a tu XAMPP), o desplegar en un
> hosting con SSL (Let's Encrypt es gratis en casi todos).

La URL de la app es siempre:

```
http://localhost/VitaHome/public/index.php?route=auth/login
```

(en producción cambia el dominio, el resto es igual).

---

## 1. Android (Chrome / Edge / Brave)

1. Abre la URL de VitaHome en Chrome.
2. Espera a que cargue el login — el service worker se registra solo.
3. Verás una de estas dos opciones:
   - Un aviso del navegador **"Agregar VitaHome a la pantalla principal"** → tócalo.
   - O el menú **⋮ → "Instalar app"** (o "Agregar a pantalla principal").
4. Confirma. El ícono azul con la cruz blanca aparece en tu pantalla
   de inicio.
5. Ábrela desde el ícono: corre en pantalla completa, como app nativa.

> Dentro de VitaHome, en **Mi Cuenta** (menú de usuario → Seguridad y
> sesiones) también aparece la tarjeta **"Instalar app"** con un botón
> directo cuando el navegador ofrece la instalación.

## 2. iPhone / iPad (Safari)

Safari no muestra aviso automático — es manual:

1. Abre la URL de VitaHome en **Safari** (no Chrome de iOS).
2. Toca el botón **Compartir** (el cuadrado con flecha hacia arriba).
3. Baja y toca **"Añadir a pantalla de inicio"**.
4. Confirma el nombre "VitaHome" → **Añadir**.
5. El ícono queda en la pantalla de inicio y abre a pantalla completa.

## 3. Computador (Chrome / Edge en Windows, Mac o Linux)

1. Abre la URL de VitaHome.
2. En la barra de direcciones aparece un **ícono de instalación**
   (un monitor con flecha, a la derecha de la URL) → clic.
3. O menú **⋮ → "Guardar y compartir" → "Instalar VitaHome"**
   (en Edge: **⋯ → Aplicaciones → Instalar este sitio como aplicación**).
4. La app se abre en su propia ventana, sin pestañas, y queda en el
   menú Inicio / Launchpad como cualquier programa.

---

## ¿Qué gana el usuario instalada?

- **Ícono propio** en la pantalla de inicio (azul con cruz blanca).
- **Pantalla completa** sin la barra del navegador (modo standalone).
- **Arranque instantáneo**: el esqueleto de la app (estilos, íconos)
  está precacheado en el dispositivo.
- **Página "Sin conexión"** propia con botón de reintento si se cae
  el internet — los datos de salud nunca se guardan en el dispositivo
  (las páginas con información van siempre a la red).

## Solución de problemas

| Síntoma | Causa probable | Solución |
|---|---|---|
| No aparece la opción "Instalar" | La URL no es `localhost` ni `https` | Usa localhost en el PC, o un túnel/hosting HTTPS para el celular |
| No aparece "Instalar" en Chrome | Ya está instalada, o el navegador aún no lo ofrece | Revisa la pantalla de apps; recarga un par de veces; verifica ⋮ → "Instalar app" |
| Cambios de estilo no se ven tras un despliegue | El shell viejo sigue en caché | El equipo debe subir la constante `VERSION` de `public/sw.js` en cada despliegue — invalida el caché viejo automáticamente |
| "Sin conexión" apareciendo con internet | Apache/XAMPP detenido | Levanta Apache; la app volverá al primer reintento |
| La tarjeta "Instalar app" no sale en Mi Cuenta | El navegador no disparó la oferta de instalación (Safari nunca la dispara) | Usa la vía manual del navegador (secciones 1–3) |

## Nota técnica (para el equipo)

- El service worker vive en `public/sw.js` con caché versionado
  (`vitahome-shell-vX.Y.Z`). **Subir `VERSION` en cada despliegue.**
- Los íconos se regeneran con
  `C:\xampp\php\php.exe scripts\generar_iconos.php`.
- El manifest es `public/manifest.json` (standalone, portrait,
  íconos 192/512 + maskable).
- Notificaciones push: pendientes (necesitan VAPID/proveedor — ver
  [TAREAS.md](../TAREAS.md) §2).
