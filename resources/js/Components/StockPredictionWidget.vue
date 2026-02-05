<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import ProgressBar from 'primevue/progressbar';

const props = defineProps({
    predictions: Array
});

const isRefreshing = ref(false);

const refreshAnalysis = () => {
    isRefreshing.value = true;
    router.post(route('ai.refresh-analysis'), {}, {
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        }
    });
};

const createOrder = (productId) => {
    console.log("Intentando crear orden para producto:", productId);
    // Usamos el nombre real de tu ruta: purchase-orders.create
    router.get(route('purchase-orders.create', { product_id: productId }));
};

const getSeverity = (days) => {
    if (days <= 2) return 'danger';
    if (days <= 5) return 'warning';
    return 'success';
};
</script>

<template>
    <div class="bg-[#1e293b] text-white shadow-sm rounded-lg p-6 border border-gray-700">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                🔮 Predicción de Inventario
            </h2>
            <Button 
                icon="pi pi-refresh" 
                label="Refrescar IA" 
                @click="refreshAnalysis" 
                :loading="isRefreshing"
                class="p-button-text p-button-sm"
            />
        </div>

        <DataTable :value="predictions" responsiveLayout="scroll" class="p-datatable-sm">
            <Column field="name" header="Producto"></Column>
            <Column header="Días Restantes">
                <template #body="slotProps">
                    <Tag :value="slotProps.data.analysis.dias_hasta_agotamiento + ' días'" 
                         :severity="getSeverity(slotProps.data.analysis.dias_hasta_agotamiento)" />
                </template>
            </Column>
            <Column header="Confianza">
                <template #body="slotProps">
                    <div class="flex items-center gap-2">
                        <ProgressBar :value="slotProps.data.analysis.confianza * 100" :showValue="false" class="w-16 h-2" />
                        <span class="text-xs">{{ (slotProps.data.analysis.confianza * 100).toFixed(0) }}%</span>
                    </div>
                </template>
            </Column>
            <Column header="Acción">
                <template #body="slotProps">
                    <Button 
                        icon="pi pi-cart-plus" 
                        @click="createOrder(slotProps.data.product_id)"
                        class="p-button-rounded p-button-success p-button-text" 
                        v-tooltip="'Crear Orden de Compra'"
                    />
                </template>
            </Column>
        </DataTable>
        
        <p class="text-[10px] text-gray-400 mt-4 italic text-right">
            * Basado en el historial de ventas de los últimos 90 días.
        </p>
    </div>
</template>