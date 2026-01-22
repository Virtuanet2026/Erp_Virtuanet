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

## Búsqueda avanzada de productos e implementación de filtros (Rodrigo Martínez)
## Fecha: 21-01-2026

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

## Optimización en la funcion de editar y eliminar productos (Rodrigo Martínez)
## Fecha: 22-01-2026

- Para la mejora en el botón de editar se creó la vista:

    📄 resources/js/Pages/Products/Edit.vue

    Incluye opción de eliminar producto desde la pantalla de edición.

-  Para el botón de eliminar se implementó un flujo de confirmación con PrimeVue ConfirmDialog, reemplazando el confirm() nativo.

- Se centralizó la lógica de eliminación en un composable reutilizable:

    📁 resources/js/composables/useDeleteProducts.js

    Permite reutilizar el mismo mensaje y lógica tanto en index.vue como en edit.vue.

- Se creó un mensaje de advertencia al eliminar que informa que el hacer esta accion no estará disponible para ventas, compras o reportes.

- Se utilizó Soft Deletes (deleted_at) para:

    - Evitar pérdida de información

    - Permitir auditoría y trazabilidad

    - Habilitar reutilización futura de nombres/SKU si se requiere