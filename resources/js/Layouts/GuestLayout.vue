<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

const props = defineProps({
    backgroundImage: {
        type: String,
        default: null,
    },
});

const appName = 'FreshMarket';
const currentYear = new Date().getFullYear();
</script>

<template>
    <div class="app-backdrop relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-slate-50 px-4 py-10 dark:bg-slate-950">
        <template v-if="props.backgroundImage">
            <div class="absolute inset-0 overflow-hidden bg-[#efe6da]" aria-hidden="true">
                <img
                    :src="props.backgroundImage"
                    alt=""
                    class="h-full w-full scale-105 object-cover blur-xl"
                />
            </div>
            <div class="absolute inset-0 flex items-center justify-center overflow-hidden" aria-hidden="true">
                <img
                    :src="props.backgroundImage"
                    alt=""
                    class="h-full w-full object-contain object-center blur-[1.5px]"
                />
            </div>
            <div class="absolute inset-0 bg-white/10 dark:bg-slate-950/25" aria-hidden="true"></div>
        </template>
        <template v-else>
            <div class="pointer-events-none absolute -left-32 top-1/4 h-80 w-80 rounded-full bg-blue-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -right-24 bottom-10 h-72 w-72 rounded-full bg-lime-500/10 blur-3xl"></div>
        </template>

        <div class="relative w-full max-w-md">
            <!-- Encabezado -->
            <div class="mb-7 flex flex-col items-center">
                <Link
                    href="/"
                    class="flex items-center gap-3 rounded-2xl text-slate-800 dark:text-slate-100"
                    :class="props.backgroundImage ? 'border border-white/70 bg-white/80 px-4 py-3 shadow-lg backdrop-blur-md dark:border-slate-700 dark:bg-slate-900/80' : ''"
                >
                    <ApplicationLogo class="h-16 w-16 object-contain drop-shadow-md" />
                    <div>
                        <span class="block text-xl font-extrabold tracking-tight">{{ appName }}</span>
                        <span class="block text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">Fresh Market</span>
                    </div>
                </Link>
            </div>

            <!-- Tarjeta -->
            <div
                class="rounded-3xl border border-white/80 p-7 shadow-panel backdrop-blur-md sm:p-8 dark:border-slate-800"
                :class="props.backgroundImage ? 'bg-white/80 dark:bg-slate-900/80' : 'bg-white/90 dark:bg-slate-900/90'"
            >
                <slot />

                <p
                    v-if="props.backgroundImage"
                    class="mt-6 border-t border-slate-300/80 pt-4 text-center text-xs font-semibold text-slate-600 dark:border-slate-600/80 dark:text-slate-300"
                >
                    &copy; {{ currentYear }} {{ appName }}
                </p>
            </div>

            <p v-if="!props.backgroundImage" class="mt-7 text-center text-xs text-slate-400 dark:text-slate-500">
                &copy; {{ currentYear }} {{ appName }}
            </p>
        </div>
    </div>
</template>
