<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    creditLines: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const toast = useToast();
const confirm = useConfirm();
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || '');
const sortBy = ref(props.filters.sort_by || 'name');
const direction = ref(props.filters.direction || 'asc');
let searchTimer;

const canManage = computed(
    () => page.props.auth.permissions?.includes('collections.manage') ?? false,
);

const statusOptions = [
    { label: 'Todos', value: '' },
    { label: 'Sin uso', value: 'available' },
    { label: 'Pendiente', value: 'pending' },
    { label: 'Vencido', value: 'overdue' },
];

const formatCurrency = (value) =>
    new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatDate = (value) => {
    if (!value) return '—';
    const [year, month, day] = value.split('-');
    return `${day}-${month}-${year}`;
};

const daysLabel = (line) => {
    if (line.days_remaining === null) return 'Sin deuda';
    if (line.days_remaining === 0) return 'Vence hoy';
    if (line.days_remaining < 0) {
        const days = Math.abs(line.days_remaining);
        return `${days} ${days === 1 ? 'día vencido' : 'días vencidos'}`;
    }
    return `${line.days_remaining} ${line.days_remaining === 1 ? 'día' : 'días'}`;
};

const statusLabel = (value) => ({
    available: 'Sin uso',
    pending: 'Pendiente',
    overdue: 'Vencido',
}[value] || value);

const statusSeverity = (value) => ({
    available: 'success',
    pending: 'warn',
    overdue: 'danger',
}[value] || 'secondary');

const removeLine = (line) => {
    confirm.require({
        header: 'Eliminar línea de crédito',
        message: `¿Deseas eliminar la línea de crédito de ${line.name}?`,
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Sí, eliminar',
        rejectLabel: 'Cancelar',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('collections.destroy', line.id), {
                preserveScroll: true,
                onSuccess: () => {
                    const error = page.props.flash?.error;
                    toast.add({
                        severity: error ? 'error' : 'success',
                        summary: error ? 'No se pudo eliminar' : 'Línea eliminada',
                        detail: error || 'La línea de crédito fue eliminada.',
                        life: 4000,
                    });
                },
            });
        },
    });
};

const applyFilters = () => {
    router.get(
        route('collections.index'),
        {
            search: search.value,
            status: status.value,
            sort_by: sortBy.value,
            direction: direction.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const sort = (column) => {
    if (sortBy.value === column) {
        direction.value = direction.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortBy.value = column;
        direction.value = 'asc';
    }

    applyFilters();
};

const sortIcon = (column) => {
    if (sortBy.value !== column) return 'pi pi-sort-alt';
    return direction.value === 'asc'
        ? 'pi pi-sort-amount-up-alt'
        : 'pi pi-sort-amount-down';
};

const ariaSort = (column) => {
    if (sortBy.value !== column) return 'none';
    return direction.value === 'asc' ? 'ascending' : 'descending';
};

const scheduleSearch = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
};

const clearFilters = () => {
    search.value = '';
    status.value = '';
    applyFilters();
};

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<template>
    <Head title="Cobranza" />

    <AuthenticatedLayout>
        <div class="page-shell">
            <section class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="eyebrow">Gestión financiera</p>
                    <h1 class="page-title mt-1">Cobranza · Líneas de crédito</h1>
                    <p class="page-description">
                        Gestiona los límites, saldos utilizados y vencimientos de tus clientes.
                    </p>
                </div>

                <Link
                    v-if="canManage"
                    :href="route('collections.create')"
                    class="btn-primary shrink-0 px-5 py-3"
                >
                    <i class="pi pi-plus" />
                    Registrar crédito
                </Link>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="surface-card p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="stat-label">
                                Total líneas de crédito
                            </p>
                            <p class="stat-value mt-3">
                                {{ formatCurrency(stats.total_credit) }}
                            </p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300">
                            <i class="pi pi-dollar text-xl" />
                        </span>
                    </div>
                </article>

                <article class="surface-card p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="stat-label">
                                Monto usado
                            </p>
                            <p class="stat-value mt-3">
                                {{ formatCurrency(stats.used_amount) }}
                            </p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-300">
                            <i class="pi pi-chart-pie text-xl" />
                        </span>
                    </div>
                </article>

                <article class="surface-card p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="stat-label">
                                Saldo disponible
                            </p>
                            <p class="stat-value mt-3">
                                {{ formatCurrency(stats.available_amount) }}
                            </p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <i class="pi pi-check text-xl" />
                        </span>
                    </div>
                </article>

                <article class="surface-card p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="stat-label">
                                Líneas vencidas
                            </p>
                            <p class="stat-value mt-3">
                                {{ stats.overdue_count }}
                            </p>
                            <p class="mt-1 text-sm font-semibold text-red-600 dark:text-red-400">
                                {{ stats.overdue_count }} clientes vencidos
                            </p>
                        </div>
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-red-50 text-red-600 dark:bg-red-950/60 dark:text-red-300">
                            <i class="pi pi-exclamation-triangle text-xl" />
                        </span>
                    </div>
                </article>
            </section>

            <section class="surface-card p-5">
                <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(220px,1fr)_auto] lg:items-end">
                    <div>
                        <label for="collection-search" class="field-label">
                            Buscar cliente
                        </label>
                        <InputText
                            id="collection-search"
                            v-model="search"
                            class="w-full"
                            placeholder="Nombre, RUT o documento..."
                            @input="scheduleSearch"
                        />
                    </div>

                    <div>
                        <label for="collection-status" class="field-label">
                            Estado
                        </label>
                        <Select
                            id="collection-status"
                            v-model="status"
                            :options="statusOptions"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                            @change="applyFilters"
                        />
                    </div>

                    <Button
                        label="Limpiar"
                        icon="pi pi-filter-slash"
                        severity="secondary"
                        class="w-full lg:w-auto"
                        @click="clearFilters"
                    />
                </div>
            </section>

            <section class="surface-card overflow-hidden">
                <div v-if="creditLines.data.length" class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[1100px] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950/60">
                                <th
                                    v-for="column in [
                                        { key: 'name', label: 'Cliente' },
                                        { key: 'credit_limit', label: 'Línea de crédito' },
                                        { key: 'used_amount', label: 'Monto usado' },
                                        { key: 'available_amount', label: 'Saldo disponible' },
                                        { key: 'days_remaining', label: 'Días' },
                                        { key: 'due_date', label: 'Vencimiento' },
                                        { key: 'status', label: 'Estado' },
                                    ]"
                                    :key="column.key"
                                    :aria-sort="ariaSort(column.key)"
                                    class="px-5 py-4"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500 transition hover:text-slate-700 dark:hover:text-slate-300"
                                        @click="sort(column.key)"
                                    >
                                        {{ column.label }}
                                        <i
                                            :class="[
                                                sortIcon(column.key),
                                                sortBy === column.key ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400',
                                            ]"
                                        />
                                    </button>
                                </th>
                                <th class="px-5 py-4 text-xs font-bold uppercase tracking-wider text-slate-500">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="line in creditLines.data"
                                :key="line.id"
                                class="border-b border-slate-100 transition even:bg-slate-50/60 last:border-0 hover:bg-slate-100/70 dark:border-slate-800 dark:even:bg-slate-800/30 dark:hover:bg-slate-800/60"
                            >
                                <td class="px-5 py-5">
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">{{ line.name }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ line.document_type || 'Documento' }}: {{ line.document_number || 'Sin registrar' }}
                                    </p>
                                </td>
                                <td class="px-5 py-5 font-semibold text-slate-700 dark:text-slate-200">
                                    {{ formatCurrency(line.credit_limit) }}
                                </td>
                                <td class="px-5 py-5 font-semibold text-slate-700 dark:text-slate-200">
                                    {{ formatCurrency(line.used_amount) }}
                                </td>
                                <td class="px-5 py-5 font-semibold text-slate-700 dark:text-slate-200">
                                    {{ formatCurrency(line.available_amount) }}
                                </td>
                                <td
                                    class="px-5 py-5 font-semibold"
                                    :class="line.status === 'overdue' ? 'text-red-600 dark:text-red-400' : line.status === 'pending' ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500'"
                                >
                                    {{ daysLabel(line) }}
                                </td>
                                <td class="px-5 py-5 text-sm font-medium text-slate-700 dark:text-slate-300">
                                    {{ formatDate(line.due_date) }}
                                </td>
                                <td class="px-5 py-5">
                                    <Tag :value="statusLabel(line.status)" :severity="statusSeverity(line.status)" />
                                </td>
                                <td class="px-5 py-5">
                                    <div class="flex items-center gap-1">
                                        <Link :href="route('collections.show', line.id)">
                                            <Button v-tooltip.top="'Ver cliente'" icon="pi pi-file" severity="info" text rounded />
                                        </Link>
                                        <Link
                                            v-if="canManage"
                                            :href="route('collections.edit', line.id)"
                                        >
                                            <Button
                                                v-tooltip.top="'Editar crédito'"
                                                icon="pi pi-pencil"
                                                severity="warn"
                                                text
                                                rounded
                                            />
                                        </Link>
                                        <Button
                                            v-if="canManage"
                                            v-tooltip.top="'Eliminar crédito'"
                                            icon="pi pi-trash"
                                            severity="danger"
                                            text
                                            rounded
                                            @click="removeLine(line)"
                                        />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="creditLines.data.length" class="divide-y divide-slate-100 md:hidden dark:divide-slate-800">
                    <article v-for="line in creditLines.data" :key="line.id" class="space-y-4 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold text-slate-700 dark:text-slate-200">{{ line.name }}</h2>
                                <p class="text-xs text-slate-500">
                                    {{ line.document_type }}: {{ line.document_number || 'Sin registrar' }}
                                </p>
                            </div>
                            <Tag :value="statusLabel(line.status)" :severity="statusSeverity(line.status)" />
                        </div>
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-slate-500">Línea de crédito</dt>
                                <dd class="mt-1 font-semibold text-slate-700 dark:text-slate-200">{{ formatCurrency(line.credit_limit) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Monto usado</dt>
                                <dd class="mt-1 font-semibold text-slate-700 dark:text-slate-200">{{ formatCurrency(line.used_amount) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Disponible</dt>
                                <dd class="mt-1 font-semibold text-slate-700 dark:text-slate-200">{{ formatCurrency(line.available_amount) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Vencimiento</dt>
                                <dd class="mt-1 font-semibold text-slate-700 dark:text-slate-200">{{ formatDate(line.due_date) }}</dd>
                            </div>
                        </dl>
                        <div class="flex items-center justify-between">
                            <p :class="line.status === 'overdue' ? 'font-semibold text-red-600' : 'text-sm text-slate-500'">
                                {{ daysLabel(line) }}
                            </p>
                            <div class="flex gap-1">
                                <Link :href="route('collections.show', line.id)">
                                    <Button icon="pi pi-file" severity="info" text rounded />
                                </Link>
                                <Link v-if="canManage" :href="route('collections.edit', line.id)">
                                    <Button icon="pi pi-pencil" severity="warn" text rounded />
                                </Link>
                                <Button v-if="canManage" icon="pi pi-trash" severity="danger" text rounded @click="removeLine(line)" />
                            </div>
                        </div>
                    </article>
                </div>

                <div v-else class="px-6 py-16 text-center">
                    <span class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300">
                        <i class="pi pi-wallet text-2xl" />
                    </span>
                    <h2 class="mt-4 text-lg font-semibold text-slate-700 dark:text-slate-200">
                        No hay líneas de crédito
                    </h2>
                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                        Registra el crédito de un cliente para comenzar a controlar su cupo y vencimientos.
                    </p>
                    <Link v-if="canManage" :href="route('collections.create')" class="btn-primary mt-5">
                        <i class="pi pi-plus" />
                        Registrar crédito
                    </Link>
                </div>

                <div
                    v-if="creditLines.last_page > 1"
                    class="flex items-center justify-between border-t border-slate-200 px-5 py-4 dark:border-slate-800"
                >
                    <p class="text-sm text-slate-500">
                        Página {{ creditLines.current_page }} de {{ creditLines.last_page }}
                    </p>
                    <div class="flex gap-2">
                        <Link
                            v-if="creditLines.prev_page_url"
                            :href="creditLines.prev_page_url"
                            class="btn-secondary px-3 py-2"
                            preserve-state
                            preserve-scroll
                        >
                            <i class="pi pi-chevron-left" />
                        </Link>
                        <Link
                            v-if="creditLines.next_page_url"
                            :href="creditLines.next_page_url"
                            class="btn-secondary px-3 py-2"
                            preserve-state
                            preserve-scroll
                        >
                            <i class="pi pi-chevron-right" />
                        </Link>
                    </div>
                </div>
            </section>
        </div>

    </AuthenticatedLayout>
</template>
