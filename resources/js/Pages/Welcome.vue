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

        <section class="relative isolate flex flex-1 items-center justify-center overflow-hidden px-5 py-12 sm:px-8">
            <div class="absolute inset-0 -z-20 overflow-hidden" aria-hidden="true">
                <img
                    src="/images/banner.png"
                    alt=""
                    class="block h-full w-full object-cover object-center"
                />
            </div>
            <div
                class="absolute inset-0 -z-10 bg-slate-950/10 dark:bg-slate-950/25"
                aria-hidden="true"
            ></div>

            <div class="relative flex w-full justify-center lg:justify-end lg:pr-2 xl:pr-4">
                <div class="surface-card w-full max-w-lg overflow-hidden border border-white/70 !bg-white/75 p-7 text-center shadow-2xl shadow-emerald-950/45 backdrop-blur-md sm:p-10 dark:border-emerald-900/50 dark:!bg-slate-900/75">
                    <div class="mt-6 inline-flex items-center gap-2 rounded-full border border-slate-300/90 bg-white/90 px-3 py-1.5 text-xs font-extrabold uppercase tracking-[0.14em] text-slate-700 shadow-sm dark:border-slate-600 dark:bg-slate-800/90 dark:text-slate-100">
                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                        Acceso restringido
                    </div>

                    <h1 class="mt-5 text-3xl font-black tracking-tight text-emerald-950 drop-shadow-[0_1px_0_rgba(255,255,255,0.8)] sm:text-4xl dark:text-white dark:drop-shadow-none">
                        Portal interno FreshMarket
                    </h1>
                    <p class="mx-auto mt-4 max-w-md text-sm font-semibold leading-6 text-slate-700 drop-shadow-[0_1px_0_rgba(255,255,255,0.75)] sm:text-base dark:text-slate-200 dark:drop-shadow-none">
                        Plataforma privada para la gestión de ventas, inventario, compras y reportes.
                        El acceso está disponible exclusivamente para personal autorizado.
                    </p>

                    <Link :href="route('login')" class="btn-primary mt-8 w-full bg-emerald-700 py-3.5 shadow-lg shadow-emerald-900/20 hover:bg-emerald-800 focus:ring-emerald-500">
                        <i class="pi pi-sign-in"></i>
                        Iniciar sesión
                    </Link>

                    <div class="mt-6 flex items-center justify-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <i class="pi pi-shield"></i>
                        Las actividades de acceso pueden ser registradas
                    </div>

                    <p class="mt-5 border-t border-slate-300/80 pt-4 text-center text-xs font-semibold text-slate-600 dark:border-slate-600/80 dark:text-slate-300">
                        &copy; {{ currentYear }} FreshMarket · Uso interno
                    </p>
                </div>
            </div>
        </section>
    </main>
</template>
