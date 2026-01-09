<script setup>
import { ref, onMounted, computed } from 'vue';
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
            unreadCount.value--;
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
            class="relative p-2 text-gray-600 hover:text-gray-900 focus:outline-none transition-colors"
            title="Notificaciones"
        >
            <i class="pi pi-bell text-xl"></i>
            
            <!-- Badge contador -->
            <span 
                v-if="unreadCount > 0"
                class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full animate-pulse"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>

        <!-- Dropdown -->
        <div 
            v-if="showDropdown"
            class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl z-50 border border-gray-200"
        >
            <!-- Header -->
            <div class="px-4 py-3 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-sm font-semibold text-gray-900">
                    Notificaciones
                </h3>
                <button 
                    v-if="unreadCount > 0"
                    @click="markAllAsRead"
                    class="text-xs text-blue-600 hover:text-blue-800 transition-colors"
                >
                    Marcar todas como leídas
                </button>
            </div>

            <!-- Lista de notificaciones -->
            <div class="max-h-96 overflow-y-auto">
                <div 
                    v-if="notifications.length === 0"
                    class="px-4 py-8 text-center text-gray-500"
                >
                    <i class="pi pi-inbox text-4xl mb-2"></i>
                    <p class="text-sm">No tienes notificaciones</p>
                </div>

                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    class="px-4 py-3 hover:bg-gray-50 cursor-pointer border-b border-gray-100 transition-colors"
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
