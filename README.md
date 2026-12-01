# Todo Viajes

Sitio web y panel de administración (PHP + MySQL + Tailwind) de Todo Viajes: paquetes, blog, revista digital, flyers, afiliados, contacto y geolocalización de agencias.

## Estructura
- `admin/` panel de administración (paquetes, blog, revista, banners, usuarios, afiliados…)
- `afiliados/` registro, login y verificación por correo de afiliados
- `core/` clases base (conexión, CRUD, helpers, traits de seguridad/auth)
- `elements/` componentes reutilizables (nav, footer, tarjetas, slider)
- `assets/` CSS y JS propios
- `ajax/` endpoints (contacto, agencia más cercana)

## Configuración
1. Copia `.env.example` a `.env` y llena tus valores (base de datos, SMTP, `JWT_SECRET_KEY`).
2. `cd core && composer install`
3. Apunta el servidor web a esta carpeta.

> Este repositorio no incluye credenciales ni datos reales; los dominios y correos son de ejemplo.
