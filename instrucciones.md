# SimplePress Admin - MVP

## Objetivo

Desarrollar un plugin para WordPress que reemplace parcialmente la experiencia del administrador tradicional mediante una interfaz moderna, minimalista y enfocada exclusivamente en usuarios finales (dueños de negocio), ocultando la complejidad propia de WordPress.

El plugin NO modifica WordPress.

El plugin crea una nueva capa de administración.

WordPress continúa funcionando normalmente en segundo plano.

---

# Filosofía

El usuario nunca debería necesitar aprender WordPress.

Cada pantalla debe responder una sola pregunta:

> ¿Qué necesita hacer el usuario ahora?

Toda opción innecesaria debe eliminarse.

---

# Principios UX

Seguir principios de:

- Nielsen Norman Group
- Material Design
- Apple Human Interface Guidelines
- GOV.UK Design System
- WCAG AA

Priorizar:

- simplicidad
- legibilidad
- claridad
- consistencia
- accesibilidad
- baja carga cognitiva

---

# Tecnología

PHP 8.2+

WordPress Coding Standards

Bootstrap 5.3

Bootstrap Icons

AlpineJS

Chart.js

CSS Variables

Sin jQuery para el código nuevo.

Sin React.

Sin Vue.

No depender de librerías pesadas.

---

# Arquitectura

Aplicar principios SOLID.

Separar claramente:

/Admin

/Views

/Controllers

/Services

/Repositories

/Assets

/CSS

/JS

/Templates

Utilizar namespaces.

Evitar funciones globales.

Todo el código documentado.

Preparado para internacionalización.

---

# Roles

El plugin debe permitir seleccionar qué roles utilizan esta nueva interfaz.

Por ejemplo:

Administrador

Dueño

Editor

Autor

Cada rol podrá usar la interfaz clásica o la nueva.

---

# Dashboard

Pantalla inicial.

Debe mostrar tarjetas.

Ejemplo:

Buenos días.

Último acceso.

Actividad reciente.

Cantidad de publicaciones.

Cantidad de páginas.

Cantidad de formularios recibidos.

Cantidad de comentarios pendientes.

Espacio utilizado.

Actualizaciones disponibles.

Widgets completamente modulares.

Cada widget puede activarse o desactivarse.

---

# Gestión de contenido

Crear un explorador minimalista.

No utilizar la tabla clásica de WordPress.

Mostrar tarjetas.

Cada tarjeta contiene:

Imagen

Título

Estado

Fecha

Botón Editar

Botón Duplicar

Botón Eliminar

Buscador superior.

Filtros simples.

---

# Editor

El editor debe ser extremadamente limpio.

Campos:

Título

Contenido

Imagen destacada

Categoría

Estado

Guardar

No mostrar:

Slug

Extracto

Campos personalizados

Autor

Comentarios

Trackbacks

Discusión

Pantallas

Opciones avanzadas

Todo eso queda oculto.

---

# Compatibilidad CPT

Detectar automáticamente todos los Custom Post Types públicos.

Mostrar únicamente aquellos habilitados desde la configuración del plugin.

Cada CPT debe poder personalizar:

Icono

Nombre visible

Color

Orden

---

# Información General

Crear una pantalla exclusiva.

Datos:

Logo

Nombre del sitio

Descripción

Correo

Teléfono

WhatsApp

Dirección

Redes sociales

Todos los datos deben utilizar la API Settings de WordPress.

No crear tablas innecesarias.

---

# Diseño

Aspecto moderno.

Mucho espacio.

Tarjetas.

Bordes suaves.

Sombras muy sutiles.

Tipografía clara.

Colores neutros.

Modo claro inicialmente.

Preparar soporte Dark Mode.

Responsive desde 360px.

---

# Accesibilidad

Todo navegable con teclado.

Focus visible.

Contraste WCAG AA.

Etiquetas ARIA.

No depender únicamente del color.

---

# Rendimiento

No cargar recursos en páginas donde el plugin no se utiliza.

No cargar Bootstrap completo si no es necesario.

Minificar CSS y JS.

Utilizar lazy loading.

No realizar consultas repetidas.

Cachear cuando sea posible.

---

# Seguridad

Escapar toda salida.

Sanitizar toda entrada.

Verificar Nonces.

Verificar Capacidades.

No confiar en datos enviados por el navegador.

Seguir las recomendaciones OWASP.

---

# Extensibilidad

Toda funcionalidad debe exponer Hooks.

Actions.

Filters.

Preparado para módulos futuros.

---

# Futuras versiones

WooCommerce

Dashboard comercial

Reservas

Analytics

IA

Copilot

Backups

Cloud Sync

Servicios SaaS

Integraciones externas

---

# Objetivo del MVP

El usuario debe ser capaz de:

Entrar.

Ver información importante.

Crear publicaciones.

Editar publicaciones.

Administrar páginas.

Administrar CPT.

Modificar la información general del sitio.

Salir.

Todo ello sin entrar nunca al wp-admin tradicional.

---

# Criterio de éxito

Un usuario sin conocimientos de WordPress debe poder aprender a utilizar el sistema en menos de cinco minutos, sin documentación y sin ayuda externa.

Cada decisión de diseño y desarrollo debe evaluarse preguntando:

> ¿Esto simplifica o complica la experiencia del usuario?

Si la respuesta es "complica", debe replantearse.