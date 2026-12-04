# Arquitectura — Camiglobo (demo estilo Laravel)

## Aviso

Este repositorio es una **demo de arquitectura**. No es el código desplegado en Hostinger.  
Producción: [camiglobo.com](https://camiglobo.com) (document root `public_html` en el hosting).

## Visión

Separar responsabilidades como en un framework PHP moderno:

| Capa | Ruta | Rol |
|---|---|---|
| Entrypoint | `public/` | Único punto HTTP documentado |
| Bootstrap | `bootstrap/app.php` | Carga de la app (stub) |
| Rutas | `routes/web.php` | Mapa URL → controlador |
| Controllers | `app/Http/Controllers/{Dominio}` | Orquestación por dominio |
| Models | `app/Models/` | Acceso a datos (stubs) |
| Services | `app/Services/` | Reglas de negocio / email / precios |
| Views | `resources/views/` | Layouts y plantillas |
| Config | `config/` | Ajustes y `.env-example` |
| Storage | `storage/app/uploads/` | Ficheros de usuario |

## Dominios de controladores

- **Shop** — catálogo, carrito, checkout, personalizador, legales, sitemaps
- **Auth** — login, registro, recuperación, Google OAuth
- **Account** — perfil y pedidos del cliente
- **Admin** — productos, pedidos, pagos, biblioteca, newsletter
- **Api** — endpoints AJAX, pago, uploads, recursos

## Flujo de una petición (conceptual)

```mermaid
flowchart LR
  Browser --> PublicIndex[public/index.php]
  PublicIndex --> Bootstrap[bootstrap/app.php]
  Bootstrap --> Router[routes/web.php]
  Router --> Controller[app/Http/Controllers]
  Controller --> Model[app/Models]
  Controller --> Service[app/Services]
  Controller --> View[resources/views]
```

## Qué es stub y qué es código real

El [controlador del personalizador](app/Http/Controllers/Shop/personalizar.php) prepara la página y los datos iniciales. La demo conserva la lógica de Fabric.js en [public/js/personalizar.js](public/js/personalizar.js) y la presentación en [public/css/personalizar.css](public/css/personalizar.css). Las llamadas del editor a productos, biblioteca, guardado de diseño y carrito siguen el [mapa de rutas de la demo](routes/web.php). El flujo de edición y compra de la tienda se describe en la [guía técnica de producción](docs/documentacion-camiglobo.html).

En la prueba de navegador del 04/12/2026 se renderizó la vista PHP de forma aislada y se cargó un catálogo ficticio. Al escribir texto y pulsar Intro, Fabric.js lo añadió al lienzo. Ctrl+S guardó el texto dentro del borrador local del navegador.

- **Código real movido:** páginas PHP del e-commerce agrupadas en `app/Http/Controllers/*`, layouts en `resources/views/layouts/`, config y PHPMailer.
- **Stubs de framework:** `Models/*`, `Services/*Service.php`, `public/index.php`, `bootstrap/app.php`, `routes/web.php`.
- **No incluido:** autoload Composer completo, migraciones con datos, ni un kernel HTTP ejecutable.

## Seguridad

- No versionar `.env` real (ver `.gitignore`).
- Uploads de usuario bajo `storage/` (ignorados salvo `.gitkeep`).
- Credenciales y dumps sensibles fuera del repo.
