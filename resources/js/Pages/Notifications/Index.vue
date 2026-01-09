<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    notifications: Object
});

const notifications = ref(props.notifications.data);
const currentPage = ref(props.notifications.current_page);
const lastPage = ref(props.notifications.last_page);

// Marcar como leída
const markAsRead = async (notificationId) => {
    try {
        await axios.post(`/notifications/${notificationId}/read`);
        
        // Actualizar UI
        const index = notifications.value.findIndex(n => n.id === notificationId);
        if (index !== -1) {
            notifications.value[index].read_at = new Date().toISOString();
        }
    } catch (error) {
        console.error('Error al marcar como leída:', error);
    }
};

// Marcar todas como leídas
const markAllAsRead = async () => {
    try {
        await axios.post('/notifications/read-all');
        
        // Actualizar todas en la UI
        notifications.value.forEach(n => {
            n.read_at = new Date().toISOString();
        });
    } catch (error) {
        console.error('Error al marcar todas:', error);
    }
};

// Eliminar notificación
const deleteNotification = async (notificationId) => {
    if (!confirm('¿Estás seguro de eliminar esta notificación?')) return;
    
    try {
        await axios.delete(`/notifications/${notificationId}`);
        
        // Eliminar de UI
        const index = notifications.value.findIndex(n => n.id === notificationId);
        if (index !== -1) {
            notifications.value.splice(index, 1);
        }
    } catch (error) {
        console.error('Error al eliminar:', error);
    }
};

// Cambiar página
const goToPage = (page) => {
    router.visit(`/notifications?page=${page}`, {
        preserveState: true,
        preserveScroll: true
    });
};

// Formatear fecha
const formatDate = (date) => {
    const now = new Date();
    const notifDate = new Date(date);
    const diff = Math.floor((now - notifDate) / 1000); // segundos
    
    if (diff < 60) return 'Justo ahora';
    if (diff < 3600) return `Hace ${Math.floor(diff / 60)} min`;
    if (diff < 86400) return `Hace ${Math.floor(diff / 3600)} horas`;
    if (diff < 2592000) return `Hace ${Math.floor(diff / 86400)} días`;
    return notifDate.toLocaleDateString();
};

// Contar no leídas
const unreadCount = computed(() => {
    return notifications.value.filter(n => !n.read_at).length;
});
</script>

<template>
    <Head title="Notificaciones" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Notificaciones
                </h2>
                <button
                    v-if="unreadCount > 0"
                    @click="markAllAsRead"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm"
                >
                    Marcar todas como leídas ({{ unreadCount }})
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <!-- Stats Card -->
                <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total</div>
                        <div class="mt-1 text-3xl font-semibold text-gray-900 dark:text-white">
                            {{ props.notifications.total }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">No leídas</div>
                        <div class="mt-1 text-3xl font-semibold text-blue-600">
                            {{ unreadCount }}
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Esta semana</div>
                        <div class="mt-1 text-3xl font-semibold text-gray-900 dark:text-white">
                            {{ notifications.filter(n => new Date(n.created_at) > new Date(Date.now() - 7 * 24 * 60 * 60 * 1000)).length }}
                        </div>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Empty State -->
                        <div 
                            v-if="notifications.length === 0"
                            class="text-center py-12"
                        >
                            <i class="pi pi-inbox text-6xl text-gray-400 mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">
                                No tienes notificaciones
                            </h3>
                            <p class="text-gray-500 dark:text-gray-400">
                                Las notificaciones aparecerán aquí cuando ocurran eventos importantes
                            </p>
                        </div>

                        <!-- Notification Items -->
                        <div class="space-y-4">
                            <div
                                v-for="notification in notifications"
                                :key="notification.id"
                                class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                :class="{ 'bg-blue-50 dark:bg-blue-900/20 border-blue-200': !notification.read_at }"
                            >
                                <div class="flex items-start gap-4">
                                    <!-- Icon -->
                                    <div 
                                        class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center text-lg"
                                        :class="{
                                            'bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400': notification.data.color === 'danger',
                                            'bg-yellow-100 text-yellow-600 dark:bg-yellow-900/30 dark:text-yellow-400': notification.data.color === 'warning',
                                            'bg-green-100 text-green-600 dark:bg-green-900/30 dark:text-green-400': notification.data.color === 'success',
                                            'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400': !notification.data.color
                                        }"
                                    >
                                        <i :class="notification.data.icon || 'pi pi-info-circle'"></i>
                                    </div>

                                    <!-- Content -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="flex-1">
                                                <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                                                    {{ notification.data.title }}
                                                    <span 
                                                        v-if="!notification.read_at"
                                                        class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                                                    >
                                                        Nuevo
                                                    </span>
                                                </h3>
                                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                                    {{ notification.data.message }}
                                                </p>
                                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                    <i class="pi pi-clock mr-1"></i>
                                                    {{ formatDate(notification.created_at) }}
                                                </p>
                                            </div>

                                            <!-- Actions -->
                                            <div class="flex items-center gap-2">
                                                <button
                                                    v-if="!notification.read_at"
                                                    @click="markAsRead(notification.id)"
                                                    class="p-2 text-blue-600 hover:bg-blue-100 dark:hover:bg-blue-900/30 rounded-lg transition-colors"
                                                    title="Marcar como leída"
                                                >
                                                    <i class="pi pi-check text-sm"></i>
                                                </button>
                                                <button
                                                    @click="deleteNotification(notification.id)"
                                                    class="p-2 text-red-600 hover:bg-red-100 dark:hover:bg-red-900/30 rounded-lg transition-colors"
                                                    title="Eliminar"
                                                >
                                                    <i class="pi pi-trash text-sm"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div 
                            v-if="lastPage > 1"
                            class="mt-6 flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-4"
                        >
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                Página {{ currentPage }} de {{ lastPage }}
                            </div>
                            <div class="flex gap-2">
                                <button
                                    @click="goToPage(currentPage - 1)"
                                    :disabled="currentPage === 1"
                                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <i class="pi pi-chevron-left mr-1"></i>
                                    Anterior
                                </button>
                                <button
                                    @click="goToPage(currentPage + 1)"
                                    :disabled="currentPage === lastPage"
                                    class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    Siguiente
                                    <i class="pi pi-chevron-right ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
