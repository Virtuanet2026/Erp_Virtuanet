# Script de Instalación ERP Teknobyte
# Este script automatiza la instalación inicial del sistema

Write-Host "==================================" -ForegroundColor Cyan
Write-Host "  ERP TEKNOBYTE - INSTALACIÓN" -ForegroundColor Cyan
Write-Host "==================================" -ForegroundColor Cyan
Write-Host ""

# Paso 1: Verificar requisitos
Write-Host "[1/6] Verificando requisitos..." -ForegroundColor Yellow

# Verificar PHP
try {
    $phpVersion = php -v
    Write-Host "✓ PHP instalado" -ForegroundColor Green
} catch {
    Write-Host "✗ PHP no encontrado. Por favor instala PHP." -ForegroundColor Red
    exit
}

# Verificar Composer
try {
    $composerVersion = composer -V
    Write-Host "✓ Composer instalado" -ForegroundColor Green
} catch {
    Write-Host "✗ Composer no encontrado. Por favor instala Composer." -ForegroundColor Red
    exit
}

# Verificar Node
try {
    $nodeVersion = node -v
    Write-Host "✓ Node.js instalado" -ForegroundColor Green
} catch {
    Write-Host "✗ Node.js no encontrado. Por favor instala Node.js." -ForegroundColor Red
    exit
}

Write-Host ""

# Paso 2: Recordatorio de base de datos
Write-Host "[2/6] Configuración de Base de Datos" -ForegroundColor Yellow
Write-Host ""
Write-Host "IMPORTANTE: Antes de continuar, asegúrate de:" -ForegroundColor Red
Write-Host "1. Tener XAMPP iniciado (Apache y MySQL)" -ForegroundColor White
Write-Host "2. Crear la base de datos 'erp_teknobyte' en phpMyAdmin" -ForegroundColor White
Write-Host "   URL: http://localhost/phpmyadmin" -ForegroundColor White
Write-Host ""
$continue = Read-Host "¿Has creado la base de datos? (S/N)"

if ($continue -ne "S" -and $continue -ne "s") {
    Write-Host "Por favor crea la base de datos primero y vuelve a ejecutar este script." -ForegroundColor Yellow
    exit
}

Write-Host ""

# Paso 3: Ejecutar migraciones
Write-Host "[3/6] Ejecutando migraciones..." -ForegroundColor Yellow
php artisan migrate

if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Error al ejecutar migraciones. Verifica tu conexión a la base de datos." -ForegroundColor Red
    exit
}

Write-Host "✓ Migraciones ejecutadas exitosamente" -ForegroundColor Green
Write-Host ""

# Paso 4: Ejecutar seeders
Write-Host "[4/6] Creando roles y permisos..." -ForegroundColor Yellow
php artisan db:seed --class=RolePermissionSeeder

if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Error al crear roles y permisos." -ForegroundColor Red
    exit
}

Write-Host "✓ Roles y permisos creados exitosamente" -ForegroundColor Green
Write-Host ""

# Paso 5: Crear usuario administrador
Write-Host "[5/6] Creando usuario administrador..." -ForegroundColor Yellow

$tinkerScript = @"
`$user = \App\Models\User::create([
    'name' => 'Super Admin',
    'email' => 'admin@teknobyte.com',
    'password' => bcrypt('password'),
    'is_active' => true,
]);
`$user->assignRole('Super Admin');
echo 'Usuario administrador creado exitosamente';
"@

$tinkerScript | php artisan tinker

Write-Host "✓ Usuario administrador creado" -ForegroundColor Green
Write-Host ""

# Paso 6: Compilar assets
Write-Host "[6/6] Compilando assets de frontend..." -ForegroundColor Yellow
npm run build

if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Error al compilar assets." -ForegroundColor Red
    exit
}

Write-Host "✓ Assets compilados exitosamente" -ForegroundColor Green
Write-Host ""

# Finalización
Write-Host "==================================" -ForegroundColor Green
Write-Host "  ¡INSTALACIÓN COMPLETADA!" -ForegroundColor Green
Write-Host "==================================" -ForegroundColor Green
Write-Host ""
Write-Host "Credenciales de acceso:" -ForegroundColor Cyan
Write-Host "  Email: admin@teknobyte.com" -ForegroundColor White
Write-Host "  Password: password" -ForegroundColor White
Write-Host ""
Write-Host "Para iniciar el servidor ejecuta:" -ForegroundColor Cyan
Write-Host "  php artisan serve" -ForegroundColor White
Write-Host ""
Write-Host "Luego abre en tu navegador:" -ForegroundColor Cyan
Write-Host "  http://127.0.0.1:8000" -ForegroundColor White
Write-Host ""

$startServer = Read-Host "¿Deseas iniciar el servidor ahora? (S/N)"

if ($startServer -eq "S" -or $startServer -eq "s") {
    Write-Host ""
    Write-Host "Iniciando servidor..." -ForegroundColor Yellow
    Write-Host "Presiona Ctrl+C para detener el servidor" -ForegroundColor Yellow
    Write-Host ""
    php artisan serve
}
