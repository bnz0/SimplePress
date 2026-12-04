=== SimplePress Admin ===
Contributors: simplepress
Tags: admin, dashboard, minimalist, ui, simplify, ux
Requires at least: 6.4
Tested up to: 6.5
Requires PHP: 8.2
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Una interfaz de administración moderna y minimalista para WordPress, pensada para dueños de negocio.

== Description ==

SimplePress Admin reemplaza parcialmente la experiencia del administrador tradicional mediante una interfaz moderna, minimalista y enfocada exclusivamente en usuarios finales (dueños de negocio), ocultando la complejidad propia de WordPress.

El plugin no modifica WordPress, sino que crea una nueva capa de administración donde:
* WordPress continúa funcionando normalmente en segundo plano.
* Toda opción innecesaria queda eliminada.
* La experiencia de usuario se simplifica enormemente, reduciendo la carga cognitiva.
* Es ideal para clientes que no tienen conocimientos técnicos y solo necesitan gestionar su contenido.

### Características Principales

*   **Dashboard Moderno**: Un resumen claro del estado del sitio, con tarjetas y estadísticas clave.
*   **Gestión de Contenido Simplificada**: Una vista en forma de tarjetas para publicaciones, páginas y Custom Post Types, con búsqueda y filtros rápidos.
*   **Editor Limpio**: Se utiliza el editor de bloques nativo de WordPress, pero con una interfaz sumamente depurada donde se ocultan todos los meta boxes, pestañas y opciones avanzadas que pueden confundir al usuario.
*   **Información del Sitio Centralizada**: Modifica fácilmente el logo, nombre, descripción y datos de contacto/redes sociales desde un solo lugar.
*   **Configuración de Accesos y CPTs**: El administrador puede decidir qué roles de usuario ven la interfaz de SimplePress y qué Custom Post Types estarán disponibles.
*   **Diseño Accesible**: Navegación por teclado, contraste adecuado y foco visible, siguiendo estándares WCAG AA.
*   **Rápido y Ligero**: No carga librerías pesadas en el frontend ni afecta el rendimiento de la web pública.

== Installation ==

1. Sube los archivos del plugin al directorio `/wp-content/plugins/simplepress-admin`, o instálalo directamente a través de la pantalla de plugins de WordPress.
2. Activa el plugin a través de la pantalla de 'Plugins' en WordPress.
3. Al ser administrador, serás redirigido automáticamente a la nueva interfaz.
4. Para ajustar qué roles pueden acceder o qué Custom Post Types son visibles, ve a la sección "Configuración" en la barra lateral de SimplePress.

== Frequently Asked Questions ==

= ¿Qué pasa con los Custom Post Types (CPT) de otros plugins? =

SimplePress detecta automáticamente todos los Custom Post Types públicos de tu instalación. Puedes habilitarlos y asignarles un ícono o color desde la sección "Configuración" del plugin.

= ¿Puedo usar el administrador clásico de WordPress? =

Sí. El acceso a SimplePress se basa en el rol del usuario. Por defecto, solo los administradores ven SimplePress, pero puedes configurar que los "Editores" vean SimplePress y los "Administradores" vean la interfaz clásica de WordPress, según necesites.

= ¿Requiere algún tema en especial? =

No. SimplePress Admin es completamente independiente del tema de tu sitio web.

== Screenshots ==

1. Dashboard principal.
2. Listado de contenido en tarjetas.
3. Formulario de información del sitio.

== Changelog ==

= 1.0.2 =
* Nuevo: pantalla de inicio de sesión con el estilo de SimplePress (usa el logo de Info del sitio).

= 1.0.1 =
* Versión de producción: sincronización de versiones y empaquetado limpio.

= 1.0.0 =
* Lanzamiento inicial. Implementación del MVP con soporte para páginas, publicaciones, CPTs, y configuración básica del sitio.
