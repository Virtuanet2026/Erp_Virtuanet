<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

// Estado reactivo
const notifications = ref([]);
const unreadCount = ref(0);
const showDropdown = ref(false);

// Usuario actual
const user = computed(() => usePage().props.auth.user);

// Cargar notificaciones no leídas
const fetchNotifications = async () => {
    try {
        const response = await axios.get('/notifications/unread');
        notifications.value = response.data.notifications;
        unreadCount.value = response.data.count;
    } catch (error) {
        console.error('Error al cargar notificaciones:', error);
    }
};

// Marcar como leída
const markAsRead = async (notificationId) => {
    try {
        await axios.post(`/notifications/${notificationId}/read`);
        
        // Actualizar UI
        const index = notifications.value.findIndex(n => n.id === notificationId);
        if (index !== -1) {
            notifications.value.splice(index, 1);
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        }
    } catch (error) {
        console.error('Error al marcar como leída:', error);
    }
};

// Marcar todas como leídas
const markAllAsRead = async () => {
    try {
        await axios.post('/notifications/read-all');
        notifications.value = [];
        unreadCount.value = 0;
        showDropdown.value = false;
    } catch (error) {
        console.error('Error al marcar todas:', error);
    }
};

// Toggle dropdown
const toggleDropdown = () => {
    showDropdown.value = !showDropdown.value;
};

// Cerrar dropdown al hacer click fuera
const closeDropdown = (e) => {
    if (!e.target.closest('.notification-center')) {
        showDropdown.value = false;
    }
};

// Escuchar notificaciones en tiempo real
const listenForNotifications = () => {
    if (user.value && window.Echo) {
        window.Echo.private(`App.Models.User.${user.value.id}`)
            .notification((notification) => {
                console.log('✅ Nueva notificación recibida:', notification);
                
                // Agregar al inicio del array
                notifications.value.unshift(notification);
                unreadCount.value++;
            });
    }
};

// Al montar el componente
onMounted(() => {
    fetchNotifications();
    listenForNotifications();
    document.addEventListener('click', closeDropdown);
});

onUnmounted(() => {
    document.removeEventListener('click', closeDropdown);
    if (user.value && window.Echo) {
        window.Echo.leave(`App.Models.User.${user.value.id}`);
    }
});

// Formatear fecha
const formatDate = (date) => {
    const now = new Date();
    const notifDate = new Date(date);
    const diff = Math.floor((now - notifDate) / 1000); // segundos
    
    if (diff < 60) return 'Justo ahora';
    if (diff < 3600) return `Hace ${Math.floor(diff / 60)} min`;
    if (diff < 86400) return `Hace ${Math.floor(diff / 3600)} horas`;
    return `Hace ${Math.floor(diff / 86400)} días`;
};
</script>

<template>
    <div class="notification-center relative">
        <!-- Botón campana -->
        <button 
            @click="toggleDropdown"
            class="relative grid h-10 w-10 place-items-center rounded-xl border border-transparent text-slate-500 transition hover:border-slate-200 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
            title="Notificaciones"
            aria-label="Abrir notificaciones"
            :aria-expanded="showDropdown"
        >
            <i class="pi pi-bell text-xl"></i>
            
            <!-- Badge contador -->
            <span 
                v-if="unreadCount > 0"
                class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white dark:ring-slate-950"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown -->
        <div 
            v-if="showDropdown"
            class="absolute right-0 z-50 mt-3 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-panel dark:border-slate-700 dark:bg-slate-900"
        >
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Notificaciones
                </h3>
                <button 
                    v-if="unreadCount > 0"
                    @click="markAllAsRead"
                    class="text-xs font-semibold text-blue-600 transition-colors hover:text-blue-800 dark:text-blue-400"
                >
                    Marcar todas como leídas
                </button>
            </div>

            <!-- Lista de notificaciones -->
            <div class="max-h-96 overflow-y-auto">
                <div 
                    v-if="notifications.length === 0"
                    class="px-4 py-10 text-center text-slate-500 dark:text-slate-400"
                >
                    <i class="pi pi-inbox text-4xl mb-2"></i>
                    <p class="text-sm">No tienes notificaciones</p>
                </div>

                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    class="cursor-pointer border-b border-slate-100 px-4 py-3 transition-colors last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/70"
                    @click="markAsRead(notification.id)"
                >
                    <div class="flex items-start">
                        <!-- Icono -->
                        <div 
                            class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center"
                            :class="{
                                'bg-red-100 text-red-600': notification.data.color === 'danger',
                                'bg-yellow-100 text-yellow-600': notification.data.color === 'warning',
                                'bg-green-100 text-green-600': notification.data.color === 'success',
                                'bg-blue-100 text-blue-600': !notification.data.color
                            }"
                        >
                            <i :class="notification.data.icon || 'pi pi-info-circle'"></i>
                        </div>

                        <!-- Contenido -->
                        <div class="ml-3 flex-1">
                            <p class="text-sm font-medium text-gray-900">
                                {{ notification.data.title }}
                            </p>
                            <p class="text-sm text-gray-600 mt-1">
                                {{ notification.data.message }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ formatDate(notification.created_at) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-4 py-3 border-t border-gray-200 text-center">
                <a 
                    href="/notifications"
                    class="text-sm text-blue-600 hover:text-blue-800 transition-colors"
                >
                    Ver todas las notificaciones
                </a>
            </div>
        </div>
    </div>
</template>

<style scoped>
.notification-center {
    display: inline-block;
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: .5;
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>
