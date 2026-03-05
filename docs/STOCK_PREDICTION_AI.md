# Sistema de Predicción de Stock con IA

## 🎯 Descripción

Este sistema utiliza la API de **DeepSeek** para analizar patrones de venta de los últimos 90 días y predecir riesgo de quiebre de stock. Cuando se detecta que un producto se agotará en menos de 7 días, se envía una notificación automática a los gerentes de compras.

## ✨ Características

- ✅ Análisis predictivo de stock con IA (DeepSeek)
- ✅ Notificaciones automáticas cuando riesgo es inminente (< 7 días)
- ✅ Prevención de alertas duplicadas (no repeater en 48 horas)
- ✅ Sugerencia automática de cantidad a comprar
- ✅ Log de historial de alertas
- ✅ Link directo a crear orden de compra desde la notificación
- ✅ Caché de análisis por 24 horas

## 🔧 Configuración

### 1. Variables de Entorno (.env)

```env
# DeepSeek API Configuration
DEEPSEEK_API_KEY=tu_clave_api_aqui
DEEPSEEK_API_URL=https://api.deepseek.com/v1
```

### 2. Registrar el Proveedor de Servicios (si no está)

En `config/services.php`, agregar:
```php
'deepseek' => [
    'key' => env('DEEPSEEK_API_KEY'),
    'url' => env('DEEPSEEK_API_URL'),
],
```

### 3. Ejecutar las Migraciones

```bash
php artisan migrate
# Esto creará la tabla stock_alert_logs para rastrear alertas
```

## 📋 Uso

### Ejecutar Análisis Manual

**Opción 1: Todas los productos**
```bash
php artisan ai:analyze-stock
```

**Opción 2: Producto específico (para testing)**
```bash
php artisan ai:analyze-stock --product=5
```

**Opción 3: Por empresa**
```bash
php artisan ai:analyze-stock --company=1
```

### Programar Análisis Automático (Scheduler)

En `app/Console/Kernel.php`:
```php
protected function schedule(Schedule $schedule)
{
    // Ejecutar análisis de IA cada día a las 6 AM
    $schedule->command('ai:analyze-stock')
        ->daily()
        ->at('06:00')
        ->timezone('America/Lima');
}
```

Luego ejecutar el scheduler:
```bash
# En desarrollo
php artisan schedule:work

# En producción (agregar al crontab)
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## 📊 Archivos Afectados

### Creados:
- `app/Models/StockAlertLog.php` - Modelo para rastrear alertas
- `app/Console/Commands/AnalyzeStock.php` - Comando mejorado
- `database/migrations/2026_03_03_000001_create_stock_alerts_tracking_table.php` - Tabla de logs

### Modificados:
- `app/Services/StockPredictionService.php` - Lógica completa de análisis y notificaciones
- `app/Notifications/PredictedStockAlertNotification.php` - Mejorada con links y datos detallados

## 🔔 Notificaciones

### Recipients Automáticos

Las alertas se envían a usuarios que cumplen UNA de estas condiciones:
- Tienen rol `admin`, `gerente_compras`, o `administrador`
- Tienen permiso `purchases.create`
- Pertenecen a la empresa del producto analizado

### Contenido de la Notificación

```json
{
  "type": "predicted_stock_alert",
  "title": "Alerta de Stock Predicho",
  "product_name": "Laptop Dell XPS 15",
  "product_sku": "DELL-XPS-15-001",
  "current_stock": 3,
  "days_until_stockout": 5,
  "suggested_quantity": 25,
  "confidence_level": "92%",
  "action_url": "/purchase-orders/create?product_id=5&quantity=25",
  "channels": ["database", "broadcast"]
}
```

## 📈 Lógica de Análisis

### Pasos:

1. **Recopilación de datos**: Obtiene ventas confirmadas de los últimos 90 días
2. **Envío a IA**: Envía datos a DeepSeek con prompt especializado
3. **Análisis**: IA calcula:
   - Días estimados hasta agotamiento
   - Cantidad sugerida a comprar
   - Nivel de confianza (0-1)
4. **Evaluación de riesgo**: Si días < 7:
   - Verifica que no haya alerta reciente (< 48 horas)
   - Envía notificación a usuarios autorizados
   - Registra en tabla `stock_alert_logs`

### Caché

- Análisis cacheados por **24 horas**
- Control de duplicados en **48 horas**

## 🧪 Testing Manual

### Test de Análisis:

```bash
# Ejecutar para producto con ID 5
php artisan ai:analyze-stock --product=5

# Output esperado:
# 📦 Analizando producto: Laptop Dell XPS 15 (SKU: DELL-XPS-15-001)...
# 
# 📈 RESULTADOS DEL ANÁLISIS
# ──────────────────────────────────
# Días hasta agotamiento: 5 días
# Cantidad sugerida a comprar: 25 unidades
# Nivel de confianza: 92%
```

### Ver Alertas Enviadas:

```bash
# En la base de datos
SELECT * FROM stock_alert_logs 
WHERE status = 'sent' 
ORDER BY sent_at DESC;
```

### Prueba en Base de Datos:

```php
artisan tinker

// Ver última alerta para el producto 5
$alert = \App\Models\StockAlertLog::lastAlertForProduct(5);
$alert->toArray();

// Ver todas las alertas no resueltas
$alerts = \App\Models\StockAlertLog::where('status', 'sent')->get();
```

## 🐛 Solución de Problemas

### "Error en API DeepSeek"
- Verificar que `DEEPSEEK_API_KEY` está correcta
- Verificar conexión a internet
- Revisar logs: `storage/logs/laravel.log`

### "No se pudo analizar el producto"
- Producto sin ventas en últimos 90 días
- Datos insuficientes para el análisis
- Revisar logs

### "Alertas no se envían"
- Verificar que los usuarios tienen rol o permiso correcto
- Verificar que la tabla `stock_alert_logs` existe
- Revisar tabla de notificaciones (`notifications`)

## 📝 Notas Importantes

- Las alertas se cachean por **24 horas** para evitar exceso de solicitudes a IA
- Las notificaciones no se repiten en menos de **48 horas** para el mismo producto
- La IA requiere historial de ventas consistente (mínimo 7-10 días de datos)
- El sistema solo analiza productos con `track_stock = true`

## 👥 Roles/Permisos Requeridos

Para recibir notificaciones, el usuario debe tener:
- Rol: `admin`, `gerente_compras`, o `administrador`
- O Permiso: `purchases.create`

## 📞 Soporte

En caso de dudas, revisar:
- `app/Services/StockPredictionService.php` - Lógica principal
- `app/Notifications/PredictedStockAlertNotification.php` - Contenido de notificaciones
- `app/Console/Commands/AnalyzeStock.php` - Comando de ejecución
