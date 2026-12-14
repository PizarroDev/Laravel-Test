# Práctica Laravel + Vue + Inertia

Proyecto de práctica hecho con **Laravel 13**, **Vue 3** e **Inertia**. Es una aplicación web donde los usuarios publican posts y un administrador gestiona las cuentas y sus roles. Toda la interfaz está en español.

## Tecnologías

- **Backend:** Laravel 13, PHP 8.3
- **Frontend:** Vue 3 + TypeScript, Inertia.js, Tailwind CSS 4, componentes shadcn-vue (Reka UI)
- **Autenticación:** Laravel Fortify (registro, autenticación en dos pasos y passkeys)
- **Roles y permisos:** spatie/laravel-permission
- **Registro de actividad:** spatie/laravel-activitylog
- **Rutas tipadas en el frontend:** Laravel Wayfinder
- **Tests:** Pest

## Funcionalidades

### Usuarios
- Registro e inicio de sesión con **nombre de usuario** (el email es opcional).
- Autenticación en dos pasos (2FA) y passkeys.
- Configuración de perfil, seguridad y apariencia (modo claro/oscuro).

### Posts
- Cada usuario crea, edita y elimina sus propios posts (nombre, descripción e imagen opcional).
- Se pueden eliminar varios posts a la vez.
- Un usuario solo puede ver y modificar sus propios posts (controlado con Gates).

### Panel de administración
- Listado de usuarios con **búsqueda** por nombre o email y **paginación**.
- Asignación de roles (`admin` / `user`) desde la tabla.
- Eliminación de usuarios (un administrador no puede eliminarse a sí mismo ni quitarse su propio rol de administrador).
- **Modal de detalle de usuario**: muestra datos de la cuenta, roles, permisos y posts sin salir de la página ni perder la paginación.

### Otros
- Páginas de error personalizadas en español (401, 403, 404, 419, 429, 500, 503…).
- Seeders con datos de prueba: roles, permisos, administradores y varios usuarios con posts (incluido uno sin posts para probar consultas con `has` / `doesntHave`).

## Instalación

```bash
git clone https://github.com/PizarroDev/Laravel-Test.git
cd Laravel-Test

composer install
npm install

cp .env.example .env
php artisan key:generate

php artisan migrate --seed
php artisan storage:link

npm run dev
```

Si usas Laravel Herd, el proyecto queda disponible en `http://laravel-test.test`. Si no, ejecuta `php artisan serve`.

## Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| `admin` | `admin1234` | Administrador |
| `administrador` | `password` | Administrador |
| `usuario` | `usuario1234` | Usuario |
| `maria.gonzalez`, `juan.perez`, `valentina.munoz`, `tomas.araya`, … | `password` | Usuario |
| `sin.posts` | `password` | Usuario sin posts |

## Tests

```bash
php artisan test
```

## Autor

Desarrollado por **PizarroDev** como proyecto de práctica.
