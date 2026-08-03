<script setup>
import { computed, ref } from 'vue';
import Dialog from 'primevue/dialog';
import Button from 'primevue/button';
import SelectButton from 'primevue/selectbutton';

const props = defineProps({
    visible: { type: Boolean, default: false },
    title: { type: String, default: 'Vista previa' },
    // URL base del documento (sin parámetros)
    url: { type: String, default: null },
    // 'pdf' → previsualiza el PDF del navegador; 'ticket' → HTML térmico
    mode: { type: String, default: 'pdf' },
});

const emit = defineEmits(['update:visible']);

const iframeEl = ref(null);
const ticketWidth = ref(80);
const widthOptions = [
    { label: '80 mm', value: 80 },
    { label: '58 mm', value: 58 },
];

const previewUrl = computed(() => {
    if (!props.url) return null;
    return props.mode === 'ticket'
        ? `${props.url}?width=${ticketWidth.value}`
        : props.url;
});

const print = () => {
    // Imprime el contenido del iframe: en tickets abre el diálogo de
    // impresión del navegador, donde se elige la impresora térmica.
    iframeEl.value?.contentWindow?.print();
};

const download = () => {
    window.open(`${props.url}?download=1`, '_blank');
};

const close = () => emit('update:visible', false);
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        :header="title"
        :style="{ width: mode === 'ticket' ? '460px' : '900px', maxWidth: '95vw' }"
        :dismissableMask="true"
        @update:visible="close"
    >
        <div v-if="mode === 'ticket'" class="mb-3 flex items-center justify-between">
            <span class="text-sm text-gray-600 dark:text-gray-400">Ancho del papel</span>
            <SelectButton
                v-model="ticketWidth"
                :options="widthOptions"
                optionLabel="label"
                optionValue="value"
                :allowEmpty="false"
            />
        </div>

        <iframe
            v-if="previewUrl"
            ref="iframeEl"
            :src="previewUrl"
            class="w-full rounded-md border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-900"
            :style="{ height: '65vh' }"
        />

        <template #footer>
            <div class="flex w-full items-center justify-between">
                <Button
                    v-if="mode === 'pdf'"
                    label="Descargar"
                    icon="pi pi-download"
                    severity="secondary"
                    outlined
                    @click="download"
                />
                <span v-else />
                <div class="flex gap-2">
                    <Button label="Cerrar" severity="secondary" text @click="close" />
                    <Button label="Imprimir" icon="pi pi-print" @click="print" />
                </div>
            </div>
        </template>
    </Dialog>
</template>
