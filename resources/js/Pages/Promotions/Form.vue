<script setup>
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const props = defineProps({
    promotion: {
        type: Object,
        default: null,
    },
    submitUrl: String,
    method: {
        type: String,
        default: 'post',
    },
})

const form = useForm({
    nombre: props.promotion?.nombre ?? '',
    descripcion: props.promotion?.descripcion ?? '',
    tipo: props.promotion?.tipo ?? 'porcentaje',
    descuento: props.promotion?.descuento ?? null,
    fecha_inicio: props.promotion?.fecha_inicio ?? '',
    fecha_fin: props.promotion?.fecha_fin ?? '',
})

const normalizeNumber = (value) => {
    if (value === null || value === undefined || value === '') return null

    const cleaned = String(value).replace(/,/g, '').trim()
    if (cleaned === '') return null

    const parsed = Number(cleaned)
    if (Number.isNaN(parsed)) return value

    return parsed.toLocaleString('en-US', {
        useGrouping: false,
        maximumFractionDigits: 20,
    })
}

const normalizeDiscount = () => {
    form.descuento = normalizeNumber(form.descuento)
}

watch(
    () => form.tipo,
    (tipo) => {
        if (tipo === '2x1') {
            form.descuento = null
        }
    }
)

const submit = () => {
    normalizeDiscount()
    form.submit(props.method, props.submitUrl)
}
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4">
        <div>
            <label class="block text-sm font-medium">Nombre</label>
            <input v-model="form.nombre" class="input" required />
            <p v-if="form.errors.nombre" class="text-sm text-red-600 mt-1">
                {{ form.errors.nombre }}
            </p>
        </div>

        <div>
            <label class="block text-sm font-medium">Descripción</label>
            <textarea v-model="form.descripcion" class="input"></textarea>
            <p v-if="form.errors.descripcion" class="text-sm text-red-600 mt-1">
                {{ form.errors.descripcion }}
            </p>
        </div>

        <div>
            <label class="block text-sm font-medium">Tipo</label>
            <select v-model="form.tipo" class="input" required>
                <option value="porcentaje">Porcentaje</option>
                <option value="monto_fijo">Monto fijo</option>
                <option value="2x1">2x1</option>
            </select>
            <p v-if="form.errors.tipo" class="text-sm text-red-600 mt-1">
                {{ form.errors.tipo }}
            </p>
        </div>

        <div v-if="form.tipo !== '2x1'">
            <label class="block text-sm font-medium">Descuento</label>
            <input
                type="number"
                step="0.01"
                :min="form.tipo === 'porcentaje' ? 0 : 1"
                :max="form.tipo === 'porcentaje' ? 100 : null"
                v-model="form.descuento"
                @blur="normalizeDiscount"
                class="input"
                required
            />
            <p v-if="form.errors.descuento" class="text-sm text-red-600 mt-1">
                {{ form.errors.descuento }}
            </p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Fecha inicio</label>
                <input type="date" v-model="form.fecha_inicio" class="input" required />
                <p v-if="form.errors.fecha_inicio" class="text-sm text-red-600 mt-1">
                    {{ form.errors.fecha_inicio }}
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium">Fecha fin</label>
                <input type="date" v-model="form.fecha_fin" class="input" required />
                <p v-if="form.errors.fecha_fin" class="text-sm text-red-600 mt-1">
                    {{ form.errors.fecha_fin }}
                </p>
            </div>
        </div>

        <div class="flex justify-end">
            <button
                class="bg-blue-600 text-white px-4 py-2 rounded"
                :disabled="form.processing"
            >
                Guardar
            </button>
        </div>
    </form>
</template>
