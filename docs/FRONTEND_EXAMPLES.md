# Ejemplos de Implementación en Frontend

## 📱 Mostrar Notificaciones en Vue 3 / Inertia

### 1. Componente para Mostrar Alerta de Stock (Vue 3)

```vue
<template>
  <div class="space-y-4">
    <!-- Alertas de Stock Predicho -->
    <div 
      v-for="notification in stockAlerts" 
      :key="notification.id"
      class="p-4 border-l-4 rounded-lg shadow-md"
      :class="alertClass(notification.data.color)"
    >
      <div class="flex items-start justify-between">
        <div class="flex items-start flex-1">
          <!-- Icono de urgencia -->
          <i :class="['pi', notificationIcon(notification.data.color), 'text-2xl mr-4']"></i>
          
          <div class="flex-1">
            <!-- Título -->
            <h4 class="font-bold text-lg mb-2">
              {{ notification.data.title }}
            </h4>
            
            <!-- Mensaje principal -->
            <p class="text-sm mb-3">
              {{ notification.data.message }}
            </p>
            
            <!-- Detalles en grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-3">
              <div class="bg-gray-50 p-2 rounded">
                <span class="text-xs text-gray-600">SKU</span>
                <p class="font-semibold">{{ notification.data.product_sku }}</p>
              </div>
              <div class="bg-gray-50 p-2 rounded">
                <span class="text-xs text-gray-600">Stock Actual</span>
                <p class="font-semibold">{{ notification.data.current_stock }} un</p>
              </div>
              <div class="bg-gray-50 p-2 rounded">
                <span class="text-xs text-gray-600">Días Riesgo</span>
                <p class="font-bold text-red-600">{{ notification.data.days_until_stockout }} días</p>
              </div>
              <div class="bg-gray-50 p-2 rounded">
                <span class="text-xs text-gray-600">Confianza IA</span>
                <p class="font-semibold">{{ notification.data.confidence_level }}</p>
              </div>
            </div>
            
            <!-- Recomendación -->
            <div class="bg-blue-50 p-3 rounded-lg mb-3 border-l-4 border-blue-500">
              <p class="text-sm">
                <strong>💡 Recomendación:</strong> {{ notification.data.readable_message }}
              </p>
            </div>
            
            <!-- Botones de acción -->
            <div class="flex gap-2">
              <a
                :href="notification.data.action_url"
                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"
              >
                📋 Crear Orden de Compra
              </a>
              <button
                @click="dismissNotification(notification.id)"
                class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400 transition"
              >
                Descartar
              </button>
            </div>
          </div>
        </div>
        
        <!-- Botón cerrar -->
        <button
          @click="dismissNotification(notification.id)"
          class="ml-4 text-gray-400 hover:text-gray-600"
        >
          <i class="pi pi-times"></i>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const stockAlerts = computed(() => {
  return page.props.auth.user.unreadNotifications?.filter(
    n => n.data.type === 'predicted_stock_alert'
  ) || []
})

const alertClass = (color) => {
  const classes = {
    danger: 'border-red-500 bg-red-50',
    warning: 'border-orange-500 bg-orange-50',
    info: 'border-blue-500 bg-blue-50',
  }
  return classes[color] || classes.info
}

const notificationIcon = (color) => {
  const icons = {
    danger: 'pi-exclamation-circle text-red-600',
    warning: 'pi-exclamation-triangle text-orange-600',
    info: 'pi-info-circle text-blue-600',
  }
  return icons[color] || icons.info
}

const dismissNotification = (notificationId) => {
  // Llamada a API para marcar como leída
  fetch(`/api/notifications/${notificationId}/read`, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
  })
}
</script>
```

### 2. Widget de Dashboard (Todos los Alerts)

```vue
<template>
  <PCard class="col-12 lg:col-6">
    <template #header>
      <div class="flex justify-between items-center w-full p-4">
        <h3 class="font-bold text-xl">⚠️ Alertas de Stock (IA)</h3>
        <Tag 
          :value="alertCount" 
          severity="danger" 
          v-if="alertCount > 0"
        />
      </div>
    </template>

    <div v-if="alertCount === 0" class="text-center py-8">
      <i class="pi pi-check-circle text-4xl text-green-600 mb-3"></i>
      <p class="text-gray-600">No hay alertas de stock en este momento ✅</p>
    </div>

    <div v-else class="space-y-3">
      <div 
        v-for="alert in alerts" 
        :key="alert.id"
        class="p-3 border rounded-lg hover:shadow-md transition"
        :class="alertBgClass(alert.data.color)"
      >
        <div class="flex justify-between items-start">
          <div>
            <h5 class="font-semibold mb-1">{{ alert.data.product_name }}</h5>
            <div class="text-sm space-y-1">
              <p>📊 Stock: {{ alert.data.current_stock }} un</p>
              <p class="font-bold" :class="alertTextClass(alert.data.color)">
                ⏱️ {{ alert.data.days_until_stockout }} días para agotar
              </p>
              <p>🛒 Comprar: {{ alert.data.suggested_quantity }} un</p>
            </div>
          </div>
          <a
            :href="alert.data.action_url"
            class="px-3 py-1 bg-blue-600 text-white text-xs rounded whitespace-nowrap hover:bg-blue-700"
          >
            Comprar
          </a>
        </div>
      </div>
    </div>
  </PCard>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const alerts = computed(() => {
  return page.props.auth.user.unreadNotifications?.filter(
    n => n.data.type === 'predicted_stock_alert'
  ) || []
})

const alertCount = computed(() => alerts.value.length)

const alertBgClass = (color) => {
  const classes = {
    danger: 'bg-red-50 border-red-300',
    warning: 'bg-orange-50 border-orange-300',
    info: 'bg-blue-50 border-blue-300',
  }
  return classes[color] || classes.info
}

const alertTextClass = (color) => {
  const classes = {
    danger: 'text-red-700',
    warning: 'text-orange-700',
    info: 'text-blue-700',
  }
  return classes[color] || classes.info
}
</script>
```

### 3. Tabla de Histórico de Alertas

```vue
<template>
  <PCard>
    <template #header>
      <div class="flex justify-between items-center p-4">
        <h3 class="font-bold">Histórico de Alertas de Stock</h3>
        <PButton 
          icon="pi pi-refresh" 
          rounded 
          text 
          @click="loadAlerts"
        />
      </div>
    </template>

    <PDataTable
      :value="alertLogs"
      responsive-layout="scroll"
      paginator
      :rows="10"
      dataKey="id"
      loading-icon="pi pi-spinner"
      striped-rows
    >
      <PColumn header="Producto" field="product.name"></PColumn>
      <PColumn header="SKU" field="product.sku"></PColumn>
      <PColumn header="Días Riesgo">
        <template #body="{ data }">
          <Tag 
            :value="`${data.days_until_stockout} días`"
            :severity="severityTag(data.days_until_stockout)"
          />
        </template>
      </PColumn>
      <PColumn header="Cantidad Sugerida">
        <template #body="{ data }">
          <Badge :value="data.suggested_quantity" severity="info"></Badge>
        </template>
      </PColumn>
      <PColumn header="Confianza">
        <template #body="{ data }">
          <ProgressBar 
            :value="Math.round(data.confidence_level * 100)" 
            :show-value="true"
          ></ProgressBar>
        </template>
      </PColumn>
      <PColumn header="Estado">
        <template #body="{ data }">
          <Tag 
            :value="statusLabel(data.status)"
            :severity="statusSeverity(data.status)"
          />
        </template>
      </PColumn>
      <PColumn header="Fecha">
        <template #body="{ data }">
          {{ formatDate(data.sent_at) }}
        </template>
      </PColumn>
    </PDataTable>
  </PCard>
</template>

<script setup>
import { ref, onMounted } from 'vue'

const alertLogs = ref([])
const loading = ref(false)

const loadAlerts = async () => {
  loading.value = true
  try {
    const response = await fetch('/api/stock-alerts')
    alertLogs.value = await response.json()
  } finally {
    loading.value = false
  }
}

const severityTag = (days) => {
  if (days <= 3) return 'danger'
  if (days <= 7) return 'warning'
  return 'info'
}

const statusLabel = (status) => {
  const labels = {
    sent: 'Enviada',
    acknowledged: 'Confirmada',
    resolved: 'Resuelta'
  }
  return labels[status] || status
}

const statusSeverity = (status) => {
  const severities = {
    sent: 'warning',
    acknowledged: 'info',
    resolved: 'success'
  }
  return severities[status] || 'info'
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('es-PE')
}

onMounted(() => loadAlerts())
</script>
```

## 🔌 Backend - API Endpoints (Opcionales)

```php
// En routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    // Obtener notificaciones sin leer
    Route::get('/notifications', function () {
        return auth()->user()->unreadNotifications;
    });
    
    // Marcar notificación como leída
    Route::post('/notifications/{id}/read', function ($id) {
        auth()->user()->notifications()
            ->where('id', $id)
            ->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    });
    
    // Obtener histórico de alertas de stock
    Route::get('/stock-alerts', function () {
        return \App\Models\StockAlertLog::with('product')
            ->where('company_id', auth()->user()->company_id)
            ->latest('sent_at')
            ->limit(50)
            ->get();
    });
    
    // Marcar alerta como reconocida
    Route::post('/stock-alerts/{id}/acknowledge', function ($id) {
        $alert = \App\Models\StockAlertLog::findOrFail($id);
        $alert->update(['status' => 'acknowledged', 'acknowledged_at' => now()]);
        return response()->json(['success' => true]);
    });
});
```

## 🎨 Estilos Tailwind (Opcionales)

```html
<!-- Alertas con colores por severidad -->
<style>
.alert-danger { @apply border-l-4 border-red-500 bg-red-50 p-4 rounded; }
.alert-warning { @apply border-l-4 border-yellow-500 bg-yellow-50 p-4 rounded; }
.alert-info { @apply border-l-4 border-blue-500 bg-blue-50 p-4 rounded; }

.severity-high { @apply text-red-700 font-bold; }
.severity-medium { @apply text-yellow-700 font-bold; }
.severity-low { @apply text-blue-700; }
</style>
```

## 🔔 Broadcast en Tiempo Real (Pusher/WebSockets)

Las notificaciones se envían automáticamente con `broadcast` mediante:

```javascript
// En browser
Echo.private(`user.${userId}`)
    .notification((notification) => {
        if (notification.type === 'predicted_stock_alert') {
            console.log('Nueva alerta de stock:', notification.data);
            // Actualizar UI en tiempo real
        }
    });
```

---

**Estas implementaciones garantizan que los usuarios reciban alertas visuales claras y puedan tomar acciones inmediatas** ✅
