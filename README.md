# DeskPRO

Dashboard de productividad desarrollado con JavaScript vanilla y Vite en el frontend, y un backend propio en PHP 8.4 con PostgreSQL. Incluye autenticación por sesión, sincronización de notas, favoritos y textos generados, y persistencia local para la configuración de la interfaz.

## Demo

- Demo en vivo: <https://vjuanestevez.github.io/2_DeskPRO/>
- Desarrollo local (frontend): <http://localhost:5174/> al ejecutar `pnpm dev`.
- API local: <http://localhost:8000/> al servir `api/public`.

## Features

- Panel modular con once aplicaciones: calendario, Pomodoro, clima, tareas, bloc de notas, reproductor, favoritos, contraseñas, tipografía, color y generador de textos.
- Widgets en vivo dentro de cada tarjeta del panel, con accesos directos a cada aplicación.
- Panel configurable de 2 × 2 a 4 × 4, con selección, ocultación y reordenación de aplicaciones.
- Calendario mensual con eventos por día, hora opcional y navegación por teclado.
- Pomodoro con fases de foco y descanso, alarma sonora, contador de sesiones y tiempo restante en el título de la pestaña.
- Clima con geolocalización o ciudad por defecto, resumen actual, previsión de siete días y consulta rápida de varias ciudades mediante Open-Meteo.
- Lista de tareas con filtros, bloc de notas con búsqueda y autoguardado, y favoritos con favicons.
- Reproductor de YouTube con cola, controles de reproducción y búsqueda de títulos mediante oEmbed.
- Generador de contraseñas con Web Crypto, longitud configurable, conjuntos de caracteres, exclusión de caracteres ambiguos y estimación de entropía.
- Laboratorio de tipografía con parejas de fuentes, tamaños, interlineado y exportación de variables CSS.
- Laboratorio de color con armonías, escala de neutros y comprobación de contraste WCAG AA.
- Generador de textos por temáticas con copia al portapapeles.
- Tema claro, oscuro o según el sistema, saludo personalizado, reloj y fecha.
- Aplicación web instalable (PWA) con manifest, iconos y service worker.
- Autenticación con sesión en servidor y registro cerrado (usuarios creados por CLI).
- Sincronización en servidor de notas, favoritos (URLs) y textos generados, todos con etiquetas.
- Persistencia local mediante `localStorage` para Pomodoro, tema, configuración del panel, orden de aplicaciones y ajustes de la interfaz.

## Tech Stack

Frontend:

- HTML5 semántico.
- CSS nativo con nesting, variables CSS y medidas `rem`.
- JavaScript vanilla mediante módulos ESM.
- Vite como servidor de desarrollo y empaquetador.
- `localStorage` para la configuración y los datos locales de la interfaz.
- Web Crypto API para la generación segura de contraseñas.
- Open-Meteo para el clima.
- YouTube IFrame Player API y oEmbed para el reproductor.
- PWA: manifest, service worker y almacenamiento en caché.
- pnpm, oxlint, stylelint y oxfmt para el flujo de trabajo.

Backend:

- PHP 8.4 con MVC propio (sin frameworks).
- PDO con driver `pgsql` y sentencias preparadas.
- Sesiones de servidor con cookie `HttpOnly`, `Secure` y `SameSite=Lax`.
- Contraseñas con `password_hash()` (Argon2id si está disponible) y `password_verify()`.
- Límite de intentos de login por IP y por usuario.

Base de datos:

- PostgreSQL.
- Esquema en `database/schema.sql` (usuarios, intentos de login, etiquetas, notas, favoritos, textos generados).

## Architecture

La aplicación es una SPA con rutas por hash y un registro central de aplicaciones, respaldada por una API REST en PHP.

```
.
├─ src/                    Frontend (Vite, raíz de build)
│  ├─ index.html           Shell, ajustes y sprite de iconos SVG
│  ├─ main.js              Punto de entrada, auth y registro del service worker
│  ├─ modules/
│  │  ├─ registry.js       Catálogo de aplicaciones disponibles
│  │  ├─ router.js         Router por hash y montaje de vistas
│  │  ├─ dashboard.js      Panel con tarjetas y widgets en vivo
│  │  ├─ settings.js       Preferencias, tema y orden de aplicaciones
│  │  ├─ widgets.js        Versiones resumidas de cada aplicación
│  │  ├─ store.js          Persistencia namespaced en localStorage
│  │  ├─ auth.js           Cliente de autenticación (me/login/logout)
│  │  ├─ api/client.js     Cliente HTTP hacia la API (credentials: include)
│  │  ├─ apps/             Una vista por aplicación
│  │  ├─ api/              Clima y YouTube
│  │  └─ data/             Ciudades, fuentes y temáticas de texto
│  ├─ css/                 Estilos globales y por aplicación
│  └─ public/              Manifest, iconos y service worker
├─ api/                    Backend PHP
│  ├─ bootstrap.php        Carga de .env, config y autoloader PSR-4
│  ├─ public/index.php     Front controller
│  ├─ config/              Configuración y rutas
│  └─ src/
│     ├─ Core/             Router, Request, Response, Database, Session
│     ├─ Middleware/       CORS y autenticación
│     ├─ Models/           User, Tag
│     └─ Controllers/      Auth, Note, Favorite, Text, Tag
├─ database/schema.sql     Esquema PostgreSQL
├─ bin/create-user.php     Creación de usuarios desde CLI
├─ .env.example            Variables de entorno de ejemplo
└─ vite.config.js          Configuración de Vite
```

Cada aplicación exporta un objeto con `meta` y `render(root)`. El router limpia la vista anterior, monta la nueva y mueve el foco al encabezado. Los datos sincronizados se obtienen de la API bajo `/api/...` y se filtran por el usuario autenticado; los datos locales se guardan bajo el prefijo `deskpro:v1:`. Los widgets se suscriben a los cambios para mantenerse sincronizados.

## API

Autenticación:

- `POST /api/auth/login` — iniciar sesión.
- `POST /api/auth/logout` — cerrar sesión (requiere sesión).
- `GET /api/auth/me` — usuario actual (requiere sesión).

Notas (requieren sesión):

- `GET /api/notes` (filtros `q`, `tag`)
- `POST /api/notes`
- `GET /api/notes/{id}`
- `PUT /api/notes/{id}`
- `DELETE /api/notes/{id}`

Favoritos (requieren sesión):

- `GET /api/favorites` (filtro `tag`)
- `POST /api/favorites`
- `PUT /api/favorites/{id}`
- `DELETE /api/favorites/{id}`

Textos generados (requieren sesión):

- `GET /api/texts` (filtro `tag`)
- `POST /api/texts`
- `PUT /api/texts/{id}`
- `DELETE /api/texts/{id}`

Etiquetas (requieren sesión):

- `GET /api/tags`

## Authentication

- Sesión en servidor con `session_regenerate_id()` tras el login.
- Cookie `HttpOnly`, `Secure` y `SameSite=Lax`. El token JavaScript nunca accede a la sesión.
- Contraseñas con `password_hash()` (Argon2id si está disponible) y `password_verify()`.
- Límite de intentos de login por IP y por usuario (5 intentos en 15 minutos).
- Registro cerrado: los usuarios se crean desde la línea de comandos con `bin/create-user.php`.
- Cada consulta filtra por el usuario autenticado. Un usuario nunca accede a datos de otro.
- Todas las rutas de datos requieren sesión, excepto login.
- CORS restringido al origen del frontend (`FRONTEND_ORIGIN`).

## Persistence

- Servidor (PostgreSQL): usuarios, notas, favoritos, textos generados y etiquetas, asociados al usuario autenticado.
- `localStorage` (prefijo `deskpro:v1:`): Pomodoro, tema, configuración del panel, orden de aplicaciones y ajustes de la interfaz.

## Accessibility

- HTML semántico, landmarks y un enlace para saltar al contenido principal.
- Diálogos nativos (`<dialog>`) para ajustes y confirmaciones.
- Gestión del foco al cambiar de ruta y al abrir o cerrar diálogos.
- Región `aria-live` para anuncios y toasts.
- Navegación completa por teclado en el calendario y controles de formulario etiquetados.
- Foco visible, contraste WCAG AA y soporte de `prefers-reduced-motion`.
- Iconos SVG decorativos con `aria-hidden` y etiquetas accesibles en los botones.

## Installation

Requiere Node.js, pnpm, PHP 8.4 y PostgreSQL (o una base de datos PostgreSQL compatible, como Neon).

1. Clonar el repositorio e instalar dependencias del frontend:

```bash
pnpm install
```

2. Crear la base de datos y aplicar el esquema:

```bash
psql -U postgres -d deskpro -f database/schema.sql
```

3. Configurar el entorno:

```bash
cp .env.example .env
# Editar .env con los datos de conexión y FRONTEND_ORIGIN
```

También se puede usar `DATABASE_URL` (PostgreSQL) en lugar de las variables `DB_*`.

4. Crear un usuario:

```bash
php bin/create-user.php --username=admin --password=secret --role=admin
```

5. Levantar la API y el frontend en terminales separadas:

```bash
# Terminal 1 (API)
php -S 127.0.0.1:8000 -t api/public

# Terminal 2 (Frontend)
pnpm dev
```

La app se sirve en <http://localhost:5174/> y la API en <http://localhost:8000/>.

```bash
pnpm build     # genera dist/
pnpm deploy    # compila y publica dist/ en GitHub Pages
```

## Testing

Actualmente no hay una suite de pruebas automatizadas. El control de calidad se apoya en:

```bash
pnpm check   # oxlint + stylelint + comprobación de formato
pnpm fix     # corrige lint y formato
```

La verificación manual cubre el login, la sincronización de notas/favoritos/textos, el cambio de tema, la persistencia tras recargar, la navegación por teclado del calendario, el temporizador en segundo plano, la geolocalización y la instalación como PWA.

## Performance

- Empaquetado con Vite y módulos ESM con carga bajo demanda.
- Service worker con precarga del app shell y cachés separadas para recursos locales y externos.
- La API de YouTube se carga solo al abrir el reproductor.
- El temporizador del Pomodoro se calcula con marcas de tiempo para no desincronizarse en pestañas en segundo plano.
- Consultas de clima con caché en memoria y descarte de respuestas obsoletas.
- Widgets que se destruyen y se vuelven a montar al cambiar la configuración, evitando listeners duplicados.
- La preferencia de tema se aplica antes del primer pintado para evitar parpadeos.
- Consultas a la base de datos filtradas por usuario y con índices en las claves de búsqueda.

## Future improvements

- Sincronización opcional entre dispositivos (ya parcialmente cubierta por el backend).
- Notificaciones del navegador para eventos y fases del Pomodoro.
- Reordenación de aplicaciones mediante arrastrar y soltar.
- Exportación e importación de todos los datos del dashboard.
- Caché offline de la previsión meteorológica.
- Pruebas unitarias para el store, el router y el generador de contraseñas.
- Pruebas de integración para la API PHP.
