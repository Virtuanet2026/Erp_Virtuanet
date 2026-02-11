<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import ConfirmDialog from 'primevue/confirmdialog'
import { useDeletePromotion } from '@/composables/useDeletePromotion'

const props = defineProps({
    promotions: Object,
    can: Object,
    filters: Object,
})

const filters = ref({
    search: props.filters?.search || '',
    tipo: props.filters?.tipo || '',
    activa: props.filters?.activa || '',
    desde: props.filters?.desde || '',
    hasta: props.filters?.hasta || '',
})

const applyFilters = () => {
    router.get('/promotions', filters.value, { preserveState: true })
}

const clearFilters = () => {
    filters.value = {
        search: '',
        tipo: '',
        activa: '',
        desde: '',
        hasta: '',
    }
    router.get('/promotions', {})
}

const { deletePromotion } = useDeletePromotion()
</script>

<template>
    <Head title="Promociones" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Promociones
                </h2>
                <Link
                    v-if="can.create"
                    href="/promotions/create"
                    class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
                >
                    Nueva promoción
                </Link>
            </div>
        </template>

        <ConfirmDialog />

        <div class="p-6">

        <!-- Filtros -->
        <div class="bg-white shadow rounded p-4 mb-6">
            <form @submit.prevent="applyFilters" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Buscar</label>
                        <input
                            v-model="filters.search"
                            type="text"
                            placeholder="Nombre o descripción..."
                            class="w-full px-3 py-2 border rounded focus:outline-none focus:ring focus:ring-blue-300"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Tipo</label>
                        <select
                            v-model="filters.tipo"
                            class="w-full px-3 py-2 border rounded focus:outline-none focus:ring focus:ring-blue-300"
                        >
                            <option value="">Todos</option>
                            <option value="porcentaje">Porcentaje</option>
                            <option value="monto_fijo">Monto Fijo</option>
                            <option value="2x1">2x1</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Estado</label>
                        <select
                            v-model="filters.activa"
                            class="w-full px-3 py-2 border rounded focus:outline-none focus:ring focus:ring-blue-300"
                        >
                            <option value="">Todas</option>
                            <option value="1">Activas</option>
                            <option value="0">Inactivas</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Desde</label>
                        <input
                            v-model="filters.desde"
                            type="date"
                            class="w-full px-3 py-2 border rounded focus:outline-none focus:ring focus:ring-blue-300"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Hasta</label>
                        <input
                            v-model="filters.hasta"
                            type="date"
                            class="w-full px-3 py-2 border rounded focus:outline-none focus:ring focus:ring-blue-300"
                        />
                    </div>
                </div>
                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
                    >
                        Filtrar
                    </button>
                    <button
                        type="button"
                        @click="clearFilters"
                        class="bg-gray-400 text-white px-4 py-2 rounded hover:bg-gray-500"
                    >
                        Limpiar
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white shadow rounded overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 text-left">
                    <tr>
                        <th class="p-3">Nombre</th>
                        <th class="p-3">Tipo</th>
                        <th class="p-3">Descuento</th>
                        <th class="p-3">Vigencia</th>
                        <th class="p-3">Estado</th>
                        <th class="p-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="promotion in promotions.data"
                        :key="promotion.id"
                        class="border-t"
                    >
                        <td class="p-3">{{ promotion.nombre }}</td>
                        <td class="p-3 capitalize">{{ promotion.tipo }}</td>
                        <td class="p-3">
                            {{ promotion.tipo === 'porcentaje'
                                ? promotion.descuento + '%'
                                : '$' + promotion.descuento }}
                        </td>
                        <td class="p-3">
                            {{ promotion.fecha_inicio }} → {{ promotion.fecha_fin }}
                        </td>
                        <td class="p-3">
                            <span
                                :class="promotion.activa
                                    ? 'text-green-600'
                                    : 'text-red-600'"
                            >
                                {{ promotion.activa ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        <td class="p-3 text-right space-x-2">
                            <Link
                                v-if="can.edit"
                                :href="`/promotions/${promotion.id}/edit`"
                                class="text-blue-600 hover:underline"
                            >
                                Editar
                            </Link>

                            <Link
                                v-if="can.toggle"
                                method="patch"
                                as="button"
                                :href="`/promotions/${promotion.id}/toggle`"
                                class="text-yellow-600 hover:underline"
                            >
                                {{ promotion.activa ? 'Desactivar' : 'Activar' }}
                            </Link>

                            <button
                                v-if="can.delete"
                                type="button"
                                class="text-red-600 hover:underline"
                                @click="deletePromotion(promotion)"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>

                    <tr v-if="promotions.data.length === 0">
                        <td colspan="6" class="p-6 text-center text-gray-500">
                            No hay promociones registradas
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="promotions.last_page > 1" class="mt-4 flex justify-between items-center">
            <div class="text-sm text-gray-600">
                Mostrando {{ promotions.from }} a {{ promotions.to }} de {{ promotions.total }} resultados
            </div>
            <div class="flex gap-2">
                <template v-for="link in promotions.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'px-3 py-2 rounded-md text-sm',
                            link.active
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-200 text-gray-700 hover:bg-gray-300'
                        ]"
                        v-html="link.label"
                    ></Link>
                    <span
                        v-else
                        class="px-3 py-2 rounded-md text-sm bg-gray-200 text-gray-700 opacity-50 cursor-not-allowed"
                        v-html="link.label"
                    ></span>
                </template>
            </div>
        </div>
        </div>
    </AuthenticatedLayout>
</template>
