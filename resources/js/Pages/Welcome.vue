<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

const currentYear = new Date().getFullYear();
</script>

<template>
    <Head title="Acceso interno" />

    <main class="app-backdrop relative flex min-h-screen flex-col overflow-hidden bg-slate-50 dark:bg-slate-950">
        <div class="pointer-events-none absolute -left-40 top-1/4 h-96 w-96 rounded-full bg-lime-400/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-40 top-0 h-[30rem] w-[30rem] rounded-full bg-blue-500/10 blur-3xl"></div>

        <header class="relative border-b border-slate-200/80 bg-white/80 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/80">
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between px-5 py-4 sm:px-8">
                <div class="flex items-center gap-3">
                    <ApplicationLogo class="h-11 w-11 object-contain" />
                    <div>
                        <p class="font-extrabold tracking-tight text-slate-950 dark:text-white">FreshMarket</p>
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Sistema de gestión</p>
                    </div>
                </div>

                <div class="hidden items-center gap-2 text-xs font-semibold text-slate-500 sm:flex dark:text-slate-400">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Plataforma operativa
                </div>
            </div>
        </header>

        <section class="relative flex flex-1 items-center justify-center px-5 py-12 sm:px-8">
            <div class="w-full max-w-lg">
                <div class="surface-card overflow-hidden p-7 text-center sm:p-10">
                    <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-300">
                        <i class="pi pi-lock text-2xl"></i>
                    </div>

                    <div class="mt-6 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold uppercase tracking-[0.14em] text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                        Acceso restringido
                    </div>

                    <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl dark:text-white">
                        Portal interno FreshMarket
                    </h1>
                    <p class="mx-auto mt-4 max-w-md text-sm leading-6 text-slate-500 sm:text-base dark:text-slate-400">
                        Plataforma privada para la gestión de ventas, inventario, compras y reportes.
                        El acceso está disponible exclusivamente para personal autorizado.
                    </p>

                    <Link :href="route('login')" class="btn-primary mt-8 w-full py-3.5">
                        <i class="pi pi-sign-in"></i>
                        Iniciar sesión
                    </Link>

                    <div class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                        <i class="pi pi-shield"></i>
                        Las actividades de acceso pueden ser registradas
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-slate-400 dark:text-slate-600">
                    &copy; {{ currentYear }} FreshMarket · Uso interno
                </p>
            </div>
        </section>
    </main>
</template>
