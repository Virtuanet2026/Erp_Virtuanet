# ERP Virtuanet

Sistema ERP completo desarrollado con Laravel 12 y Vue 3 para la gestión integral de empresas.

## 🚀 Características

- **Ventas y Cotizaciones**: Control completo del ciclo de ventas y documentación
- **Compras**: Órdenes de compra, recepciones y cuentas por pagar
- **Inventario**: Gestión de stock multi-almacén con movimientos automatizados
- **CRM**: Gestión de clientes y proveedores con historial
- **Reportes**: Dashboard con KPIs, gráficos y exportación a Excel
- **Multi-empresa**: Soporte para múltiples compañías
- **Roles y Permisos**: Control de acceso granular

## 🛠️ Stack Tecnológico

**Backend**: Laravel 12 + Inertia.js + Spatie Permission  
**Frontend**: Vue 3 + PrimeVue 4 + Tailwind CSS 4 + ApexCharts  
**Base de Datos**: MySQL/PostgreSQL

## 📋 Requisitos

- PHP >= 8.2
- Composer >= 2.0
- Node.js >= 18.x
- MySQL >= 8.0 o PostgreSQL >= 13

## 📥 Instalación

```bash
# 1. Clonar repositorio
git clone <url-del-repositorio>
cd erp-virtuanet

# 2. Instalar dependencias
composer install
npm install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate

# 4. Configurar base de datos en .env
DB_CONNECTION=mysql
DB_DATABASE=erp_virtuanet
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña

# 5. Ejecutar migraciones
php artisan migrate --seed
php artisan storage:link

# 6. Compilar assets
npm run dev
```

## 🚀 Uso

**Terminal 1:**
```bash
php artisan serve
```

**Terminal 2:**
```bash
npm run dev
```

Acceso: `http://localhost:8000`  
Usuario: `admin@example.com` | Contraseña: `password`

## 📚 Estructura del Proyecto

```
erp-virtuanet/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Controladores (Dashboard, Sales, Products, etc.)
│   │   ├── Middleware/           # Middleware personalizados
│   │   └── Requests/             # Validaciones de formularios
│   ├── Models/                   # Modelos Eloquent (User, Product, Sale, etc.)
│   └── Providers/                # Service Providers
│
├── database/
│   ├── migrations/               # Esquema de base de datos
│   └── seeders/                  # Datos iniciales (roles, permisos, admin)
│
├── resources/
│   ├── js/
│   │   ├── Components/           # Componentes Vue reutilizables
│   │   ├── Layouts/              # Layouts principales (Authenticated, Guest)
│   │   ├── Pages/                # Páginas Inertia (Dashboard, Products, Sales)
│   │   └── composables/          # Composables Vue (useTheme, etc.)
│   ├── css/                      # Estilos Tailwind
│   └── views/                    # Vistas Blade base
│
├── routes/
│   ├── web.php                   # Rutas principales del sistema
│   └── auth.php                  # Rutas de autenticación
│
└── public/                       # Assets compilados y públicos
```

### Modelos Principales

- **User**: Usuarios del sistema con roles y permisos
- **Company**: Empresas (multi-tenancy)
- **Customer / Supplier**: CRM de clientes y proveedores
- **Product**: Catálogo de productos
- **ProductStock**: Stock por almacén
- **Sale / SaleItem**: Ventas y sus items
- **PurchaseOrder / PurchaseOrderItem**: Órdenes de compra
- **Reception / ReceptionItem**: Recepciones de mercancía
- **Payment / AccountPayable**: Pagos y cuentas por pagar
- **InventoryMovement**: Movimientos de inventario
- **ActivityLog**: Registro de actividades del sistema

### Controladores Clave

- **DashboardController**: KPIs, gráficos y estadísticas generales
- **SaleController**: Gestión completa de ventas y pagos
- **PurchaseOrderController**: Órdenes de compra y aprobaciones
- **ProductController**: CRUD de productos y control de stock
- **InventoryController**: Movimientos, ajustes y transferencias
- **ReportController**: Reportes con filtros y exportación

## 🔐 Roles y Permisos

### Roles Predefinidos
- **Super Admin**: Acceso total
- **Admin**: Administrador de empresa
- **Vendedor**: Módulo de ventas
- **Comprador**: Módulo de compras
- **Almacenero**: Gestión de inventario

### Permisos por Módulo
`sales.*` | `purchases.*` | `products.*` | `customers.*` | `suppliers.*` | `users.*` | `reports.view`

## 📝 Comandos Útiles

```bash
# Limpiar cachés
php artisan optimize:clear

# Ver rutas
php artisan route:list

# Refrescar BD
php artisan migrate:fresh --seed

# Producción
npm run build
php artisan optimize
```

## 📄 Licencia

Este proyecto es propiedad de **Virtuanet**. Todos los derechos reservados.

---

**Desarrollado con ❤️ por Virtuanet**

## Búsqueda avanzada de productos e implementación de filtros
**Autor:** Rodrigo Martínez  
**Fecha:** 21-01-2026

- Se implementaron filtros de búsqueda en el módulo de productos utilizando Eloquent, sin uso de Full-Text ni Laravel Scout. Opté por Eloquent estándar en lugar de full-text o Scout para mantener el sistema simple y compatible con MariaDB, esto permite futuras mejoras si el volumen de datos aumenta.

- Se agregaron filtros por nombre/código, categoría, rango de precios, estado (activo/inactivo) y stock bajo (incluyendo productos sin stock).

- Se ajustó el controlador para normalizar los datos enviados al frontend (precio, stock, estado).

- Se incorporaron filtros reactivos en el componente Products/Index.vue usando Vue 3 e Inertia.

- Se añadió un resumen visual con tarjetas (stats cards) para mostrar totales, productos activos, stock bajo y sin stock.

- Se optimizaron las consultas mediante el uso de índices en columnas utilizadas frecuentemente en los filtros.

Como resultado:

- Los filtros funcionan correctamente y mantienen el estado en la URL.

- El listado de productos es más claro y rápido.

- El resumen visual facilita la interpretación del estado del inventario.

## Optimización en la funcion de editar y eliminar productos 
**Autor:** Rodrigo Martínez  
**Fecha:** 22-01-2026

- Para la mejora en el botón de editar se creó la vista:

    📄 resources/js/Pages/Products/Edit.vue

    Incluye opción de eliminar producto desde la pantalla de edición.

-  Para el botón de eliminar se implementó un flujo de confirmación con PrimeVue ConfirmDialog, reemplazando el confirm() nativo.

- Se centralizó la lógica de eliminación en un composable reutilizable:

    📁 resources/js/composables/useDeleteProducts.js

## Cambios en Promociones y ajustes en Ventas
**Autor:** Rodrigo Martínez  
**Fecha:** 05-02-2026

Resumen de lo que se hizo:

- **Promociones (CRUD)**: se agregó el flujo completo para crear, editar, listar y eliminar promociones.
- **Validaciones de promociones**: el porcentaje se limita a 0–100 y el monto fijo empieza desde 1.
- **Paginación en promociones**: se agregó el bloque de paginación en el listado.
- **Ventas**: se ajustaron los cálculos para evitar montos negativos y se mejoró el uso de descuentos y stock.
- **Stock en ventas**: se valida el stock cuando corresponde y se descuenta correctamente.
- **Mensajes visibles**: cuando hay errores, ahora se muestran en la pantalla de ventas.

Archivos creados en esta pasada:

- [database/migrations/2026_01_26_192914_create_promotions_table.php](database/migrations/2026_01_26_192914_create_promotions_table.php)
- [database/migrations/2026_02_03_190750_rename_promociones_to_promotions.php](database/migrations/2026_02_03_190750_rename_promociones_to_promotions.php)
- [database/migrations/2026_02_05_120000_add_deleted_at_to_promotions_table.php](database/migrations/2026_02_05_120000_add_deleted_at_to_promotions_table.php)
- [database/migrations/2026_02_05_120000_drop_product_stocks_table.php](database/migrations/2026_02_05_120000_drop_product_stocks_table.php)
- [app/Http/Controllers/PromotionController.php](app/Http/Controllers/PromotionController.php)
- [app/Models/Promotion.php](app/Models/Promotion.php)
- [app/Services/PromotionService.php](app/Services/PromotionService.php)
- [resources/js/Pages/Promotions/Create.vue](resources/js/Pages/Promotions/Create.vue)
- [resources/js/Pages/Promotions/Edit.vue](resources/js/Pages/Promotions/Edit.vue)
- [resources/js/Pages/Promotions/Form.vue](resources/js/Pages/Promotions/Form.vue)
- [resources/js/Pages/Promotions/Index.vue](resources/js/Pages/Promotions/Index.vue)
- [resources/js/composables/useDeleteProduct.js](resources/js/composables/useDeleteProduct.js)
- [resources/js/composables/useDeletePromotion.js](resources/js/composables/useDeletePromotion.js)
- [resources/lang/es/validation.php](resources/lang/es/validation.php)
- [resources/lang/es/pagination.php](resources/lang/es/pagination.php)

    - Se crearon y ejecutaron 4 nuevas migraciones:
        - La primera para crear la tabla promociones, la cual en la segunda migracion renombré a 'promotions', para que esté alineada con las demás tablas nombradas en inglés.
        - La tercera para agregar el deleted_at en la tabla promotions, esto para que al eliminarse un registro de las promociones no se pierda definitivamente y pueda recuperarse en caso de ser necesario.
        - La cuarta para eliminar la tabla product_stocks, que era una tabla redundante ya que la tabla original y verdaderamente funcional es la tabla product_stock.
    - Se renombró el archivo useDeleteProducts.js a useDeleteProduct.js para conectar algunas partes del codigo que llamaban a este archivo y se creó el archivo useDeletePromotion.js para reutilizar el mismo mensaje y lógica de eliminación tanto en index.vue como en edit.vue para los productos y las promociones respectivamente.
    - Se creó el archivo lang para agregar el idioma español en los mensajes de advertencias o error que genera Laravel, ahí dentro de la carpeta "es" se encuentran validation.php que aplica y modifica algunos mensajes y pagination.php que agrega el idioma español al estilo de la paginación.

- Para las promociones se implementó un mensaje de advertencia al eliminar que informa que el hacer esta accion no estará disponible para ventas, compras o reportes.

Respecto a lo que se hizo especificamente en el apartado de crear ventas:

- Se mejoró el buscador de productos que no estaba funcionando y se eliminaron los inputs de descuento y de precio unitario, los cuales aparecian al lado del buscador y no aportaban en nada.
- Se mejoró el cálculo de descuentos para que no queden montos negativos.
- Se utilizó Soft Deletes (deleted_at) para:

    - Evitar pérdida de información.

    - Permitir auditoría y trazabilidad.

    - Habilitar reutilización futura de nombres/SKU si se requiere.

## Implementación de breadcrumbs de navegación 
**Autor:** Rodrigo Martínez  
**Fecha:** 11-02-2026

Resumen de lo que se hizo:

- **Componente Breadcrumb reutilizable** para navegación consistente en el sistema.
- **Integración con rutas de Inertia** para generar migas automáticamente cuando no se envían manualmente. 
- **Render en el layout principal** para que aparezcan en todas las vistas autenticadas.

Archivo creado:

- [resources/js/Components/Breadcrumb.vue](resources/js/Components/Breadcrumb.vue)

Archivos actualizados:

- [resources/js/Layouts/AuthenticatedLayout.vue](resources/js/Layouts/AuthenticatedLayout.vue): se renderiza el componente y se consume `$page.props.breadcrumbs`.
- [app/Http/Controllers/PromotionController.php](app/Http/Controllers/PromotionController.php): se agregaron breadcrumbs explícitos en `index`, `create` y `edit` para promociones.

- Se implementaron breadcrumbs en todas las páginas autenticadas, cada vista incluye un enlace al Dashboard (Inicio) y, en el caso de vistas dependientes (ej: Crear o Editar), se agrega otro enlace que apunta a la vista anterior correspondiente.

Breadcrumbs agregados en la sección promociones:

- **Promociones / Listado**: Inicio → Promociones
- **Promociones / Crear**: Inicio → Promociones → Crear
- **Promociones / Editar**: Inicio → Promociones → Editar

Ajustes de navegación:

- Para rutas de inventario (`inventory.movements`, `inventory.adjust`, `inventory.transfer`), el crumb **Inventario** apunta a `inventory.movements`.

## Módulo de Proveedores (Suppliers) y breadcrumbs en Compras
**Autor:** Rodrigo Martínez  
**Fecha:** 11-02-2026

Resumen de lo que se hizo:

- **Completación del módulo de Proveedores** con todas las vistas necesarias para el CRUD (Create, Read, Update, Delete).
- **Página de detalle de proveedores** con información del proveedor y estadísticas clave.
- **Breadcrumbs de navegación** integrados en la sección de Compras/Proveedores.
- **Validaciones y manejo de errores** en formularios con PrimeVue.

Archivos creados:

- [resources/js/Pages/Suppliers/Form.vue](resources/js/Pages/Suppliers/Form.vue): componente de formulario reutilizable para crear y editar proveedores.
- [resources/js/Pages/Suppliers/Create.vue](resources/js/Pages/Suppliers/Create.vue): vista para crear nuevo proveedor.
- [resources/js/Pages/Suppliers/Edit.vue](resources/js/Pages/Suppliers/Edit.vue): vista para editar proveedor existente.
- [resources/js/Pages/Suppliers/Show.vue](resources/js/Pages/Suppliers/Show.vue): vista de detalle del proveedor con estadísticas.

Archivos actualizados:

- [app/Http/Controllers/SupplierController.php](app/Http/Controllers/SupplierController.php): se agregaron breadcrumbs explícitos en `index`, `create`, `edit` y `show`.
- [resources/js/Layouts/AuthenticatedLayout.vue](resources/js/Layouts/AuthenticatedLayout.vue): se hicieron modificaciones para que se renderizen los nuevos breadcrumbs.

- La vista de detalle (Show) incluye tarjetas de estadísticas que muestran:
    - Total de compras realizadas al proveedor
    - Cantidad de órdenes de compra pendientes
    - Deuda actual del proveedor

Breadcrumbs agregados en la sección Compras/Proveedores:

- **Proveedores / Listado**: Inicio → Compras
- **Proveedores / Crear**: Inicio → Compras → Nuevo Proveedor
- **Proveedores / Editar**: Inicio → Compras → Editar
- **Proveedores / Detalle**: Inicio → Compras → Detalle