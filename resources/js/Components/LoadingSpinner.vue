<script setup>
import ProgressSpinner from 'primevue/progressspinner';

defineProps({
    show: {
        type: Boolean,
        default: false
    },
    message: {
        type: String,
        default: 'Procesando operación...'
    },
    overlay: {
        type: Boolean,
        default: false
    }
});
</script>

<template>
    <Transition name="fade">
        <div v-if="show" :class="[
            'flex flex-col items-center justify-center gap-4',
            overlay 
                ? 'fixed inset-0 z-[9999] bg-gray-900/40 dark:bg-black/60 backdrop-blur-sm' 
                : 'p-8 w-full'
        ]">
            <div :class="[
                'flex flex-col items-center gap-4',
                overlay ? 'bg-white dark:bg-gray-800 p-10 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700' : ''
            ]">
                <ProgressSpinner 
                    style="width: 50px; height: 50px" 
                    strokeWidth="4" 
                    animationDuration=".5s" 
                />
                <p v-if="message" class="text-gray-700 dark:text-gray-200 font-semibold text-lg animate-pulse">
                    {{ message }}
                </p>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
    opacity: 0;
}
</style>