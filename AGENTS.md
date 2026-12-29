- Stack:
* Frontend: HTML5 semántico, CSS nativo (nesting, variables CSS, `rem`) y JavaScript Vanilla con módulos ESM, empaquetado con Vite.
* Backend: PHP 8.4 con MVC propio y PDO. Sin frameworks.
* Base de datos: PostgreSQL, accedida exclusivamente con PDO (`pgsql`) y sentencias preparadas.
* Se sincronizan en servidor: notas, URLs y textos, con etiquetas en todos ellos.
* Se quedan en `localStorage`: Pomodoro, tema, configuración del panel, orden de aplicaciones y ajustes de la interfaz.
- Estilos: Prohibido usar Tailwind CSS. Los estilos deben ser puramente nativos y limpios.
- Accesibilidad: Cumplimiento riguroso de WCAG AA. No uses atributos ARIA si existe un elemento HTML semántico nativo que cumpla la función.
- Gestor de paquetes: Utiliza exclusivamente pnpm en lugar de npm.
- Idioma de código: Todos los nombres de clases, identificadores (IDs) y funciones deben estar estrictamente en inglés.
-Autenticacion:
* Sesión en servidor con `session_regenerate_id()` tras el login.
* Cookie `HttpOnly`, `Secure` y `SameSite=Lax`. El token JavaScript nunca accede a la sesión.
* Contraseñas con `password_hash()` (Argon2id si está disponible) y `password_verify()`.
* Límite de intentos de login por IP y por usuario.
* Registro cerrado: los usuarios se crean desde la línea de comandos o un script de administración.
* Cada consulta filtra por el usuario autenticado. Un usuario nunca accede a datos de otro.
* Todas las rutas de datos requieren sesión, excepto login.
- Control y ejecución:
* No ejecutes linters ni formateadores (los ejecuto yo manualmente).
* No hagas build ni levantes servidores de desarrollo automáticamente.
* No utilices frameworks ni instales dependencias.
- Metodología: Si tienes cualquier duda o necesitas tomar una decisión de diseño/arquitectura, pregúntame primero.

