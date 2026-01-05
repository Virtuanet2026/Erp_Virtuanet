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
