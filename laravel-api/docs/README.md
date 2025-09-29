# Documentación Backend (Laravel Multi‑Tenant)

Este directorio recoge la documentación funcional y técnica del backend multitenant.

## Índice

-   [Visión General](#visión-general)
-   [Arquitectura de Multitenancy](#arquitectura-de-multitenancy)
-   [Rutas y Endpoints](#rutas-y-endpoints)
-   [Autenticación (Sanctum)](#autenticación-sanctum)
-   [Modelos Principales](#modelos-principales)
-   [Comandos Artisan Personalizados](#comandos-artisan-personalizados)
-   [Migraciones y Esquema](#migraciones-y-esquema)
-   [Flujo Operativo Local](#flujo-operativo-local)
-   [Exportación de Tareas](#exportación-de-tareas)
-   [Errores y Códigos](#errores-y-códigos)
-   [Checklist de Despliegue](#checklist-de-despliegue)
-   [Comandos Adicionales y Tips](#comandos-adicionales-y-tips)

## Visión General

API en **Laravel 10** con **stancl/tenancy v3** para aislar datos por subdominio y **Sanctum** para autenticación por token. Cada tenant posee su propia base de datos (nomenclatura `tenant<id>`), creada al momento de provisión.

## Arquitectura de Multitenancy

-   Middlewares clave en rutas tenant: `InitializeTenancyBySubdomain`, `PreventAccessFromCentralDomains`.
-   En la tabla `domains` se almacena solo el subdominio (ej: `empresa1`).
-   Conexión central definida por `.env`. Al crear un tenant se genera la BD específica y se corren migraciones de `database/tenant_migrations`.
-   Los tokens de Sanctum residen en la BD del tenant, evitando contaminación en la base central.

## Rutas y Endpoints

Archivo: `routes/tenant.php`

### Autenticación

| Método | Ruta          | Descripción                                     | Auth |
| ------ | ------------- | ----------------------------------------------- | ---- |
| POST   | `/api/login`  | Emite token si credenciales válidas             | No   |
| POST   | `/api/logout` | Revoca todos los tokens del usuario autenticado | Sí   |
| GET    | `/api/user`   | Devuelve usuario autenticado                    | Sí   |

### Usuarios (prefijo `/api/usuarios`) – Requiere `Authorization: Bearer <token>`

| Método | Ruta               | Descripción                          |
| ------ | ------------------ | ------------------------------------ |
| GET    | `/listUsers`       | Listado completo                     |
| POST   | `/addUser`         | Crear nuevo usuario                  |
| GET    | `/getUser/{id}`    | Obtener usuario por ID               |
| PUT    | `/updateUser/{id}` | Actualizar (con validaciones de rol) |
| DELETE | `/deleteUser/{id}` | Eliminar (protección último admin)   |

### Tareas (prefijo `/api/tareas`) – Requiere token

| Método | Ruta                 | Descripción                        |
| ------ | -------------------- | ---------------------------------- |
| GET    | `/`                  | Listado tareas con info de usuario |
| POST   | `/`                  | Crear tarea                        |
| GET    | `/export/pendientes` | Exportar CSV de tareas pendientes  |

## Autenticación (Sanctum)

-   Generación de tokens con `createToken('api-token')` en `AuthController`.
-   Todos los tokens existentes del usuario se revocan en logout (`$request->user()->tokens()->delete()`).
-   Respuestas de error a credenciales inválidas: 422 (ValidationException) con mensaje en campo `email`.

## Modelos Principales

### `Usuario`

-   Tabla: `usuarios`
-   Fillable: nombre, email, rol, password
-   Oculta: password
-   Usa: `HasApiTokens`

### `Tarea`

-   Tabla: `tareas`
-   Fillable: usuario_id, titulo, descripcion, estado, fecha_vencimiento
-   Relación: `belongsTo(Usuario)`
-   Exportación CSV de pendientes en `TareaController@exportPendientes` (encoding UTF-8 con BOM, separador `;`).

## Comandos Artisan Personalizados

| Comando                                                                            | Descripción                                                  |
| ---------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| `tenant:create {name} {--id=} {--seed}`                                            | Crea tenant, subdominio y ejecuta migraciones específicas.   |
| `tenant:user:create {tenant_id} [--name=] [--email=] [--password=] [--role=admin]` | Crea usuario dentro del tenant.                              |
| `tenant:user:reset-password {tenant_id} {email} [--password=]`                     | Resetea password de un usuario.                              |
| `tenant:normalize-domains`                                                         | Normaliza dominios guardados (subdominios limpios).          |
| `tenant:list-tables {tenant_id}`                                                   | Lista tablas existentes en la BD del tenant.                 |
| `provision:all-tenants`                                                            | (Si se usa) reprovisiona migraciones para todos los tenants. |

## Migraciones y Esquema

-   Centrales en `database/migrations` (estructura base, usuarios globales si existieran, etc.).
-   Propias de tenants en `database/tenant_migrations` (usuarios, tareas, tokens, etc.).
-   Prefijo DB tenant: `tenant` + `{id}` (definido en config tenancy).

## Flujo Operativo Local

1. `php artisan migrate` (migraciones centrales)
2. `php artisan tenant:create empresa1`
3. `php artisan tenant:user:create empresa1 --email=admin@empresa1.test --password=Password123!`
4. `php artisan serve` → acceder: `http://empresa1.localhost:8000/api/login`
5. Usar token devuelto para consumir endpoints protegidos.

## Exportación de Tareas

`GET /api/tareas/export/pendientes` retorna un CSV (cabeceras adecuadas para descarga). Cada fila: ID;Titulo;Descripcion;Estado;Usuario;Email Usuario;Fecha Vencimiento;Creada.

## Errores y Códigos

| Caso                          | Código    | Notas                           |
| ----------------------------- | --------- | ------------------------------- |
| Credenciales inválidas login  | 422       | ValidationException campo email |
| Falta token / token inválido  | 401       | Middleware `auth:sanctum`       |
| Usuario no encontrado         | 404       | UsuarioController show/destroy  |
| Último admin intento eliminar | 422       | Protección en destroy           |
| Rol inválido                  | 400 / 422 | Según create/update             |

## Checklist de Despliegue

1. Copiar código y ejecutar `composer install --no-dev --optimize-autoloader`.
2. Configurar `.env` (APP_URL, SESSION_DOMAIN, SANCTUM_STATEFUL_DOMAINS, credenciales DB central).
3. `php artisan key:generate`.
4. Migraciones centrales: `php artisan migrate`.
5. Crear tenants y usuarios: comandos artisan arriba.
6. (Opcional) `php artisan config:cache && route:cache && view:cache`.
7. Construir frontend (`vue-web`) y publicar estáticos (o servirlo aparte).

## Comandos Adicionales y Tips

```bash
# Generar clave (solo una vez tras clonar / nuevo entorno)
php artisan key:generate

# Limpiar cachés (útil tras cambios en config/rutas)
php artisan optimize:clear

# Re-generar cachés para producción
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Provisionar nuevamente todos los tenants después de agregar migraciones tenant nuevas
php artisan provision:all-tenants

# Crear tenant + usuario admin (ejemplo rápido)
php artisan tenant:create demo && php artisan tenant:user:create demo --email=admin@demo.test --password=Password123!

# Ver tablas existentes de un tenant para diagnóstico
php artisan tenant:list-tables demo

# Resetear contraseña de usuario de un tenant
php artisan tenant:user:reset-password demo admin@demo.test --password='NuevoPass123!'

# Normalizar dominios guardados (en caso de haber insertado datos manualmente)
php artisan tenant:normalize-domains
```

Tips:

-   Al modificar middlewares o rutas tenant, limpiar caché: `php artisan route:clear` (o `optimize:clear`).
-   Para debugging de conexión tenant, revisar el nombre de la BD generada coincide con prefijo esperado (tenant + id).
-   Evita ejecutar `route:cache` en desarrollo; dificulta detectar cambios.
