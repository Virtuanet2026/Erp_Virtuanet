<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import NotificationCenter from '@/Components/NotificationCenter.vue';
import { Link, usePage } from '@inertiajs/vue3';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import { useTheme } from '@/composables/useTheme';

const showingNavigationDropdown = ref(false);
const { isDark, toggleTheme } = useTheme();

const page = usePage();
const can = (permission) => page.props.auth.permissions?.includes(permission) ?? false;
</script>

<template>
    <div>
        <!-- PrimeVue Global Components -->
        <Toast position="top-right" />
        <ConfirmDialog />

        <div class="market-app-theme min-h-screen bg-slate-50 transition-colors duration-200 dark:bg-slate-950">
            <nav
                class="customer-market-nav sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 shadow-sm backdrop-blur-xl dark:border-slate-800 dark:bg-slate-950/90"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-[1600px] px-4 sm:px-6 lg:px-8">
                    <div class="flex h-[4.5rem] justify-between gap-4">
                        <div class="flex min-w-0 items-center">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')" class="flex items-center gap-3 rounded-xl">
                                    <ApplicationLogo
                                        class="block h-11 w-11 object-contain drop-shadow-sm"
                                    />
                                    <div class="hidden 2xl:block">
                                        <p class="brand-name text-sm font-extrabold leading-none tracking-tight text-slate-950 dark:text-white">Fresh Market</p>
                                        <p class="brand-caption mt-1 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Gestión ERP</p>
                                    </div>
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div class="customer-primary-links ms-5 hidden items-center gap-1 xl:flex 2xl:ms-8">
                                <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                                    Dashboard
                                </NavLink>

                                <NavLink :href="route('customers.index')" :active="route().current('customers.*')">
                                    Clientes
                                </NavLink>

                                <NavLink
                                    v-if="can('collections.view')"
                                    :href="route('collections.index')"
                                    :active="route().current('collections.*')"
                                >
                                    Cobranza
                                </NavLink>

                                <NavLink :href="route('products.index')" :active="route().current('products.*')">
                                    Productos
                                </NavLink>

                                <NavLink :href="route('inventory.movements')" :active="route().current('inventory.*')">
                                    Inventario
                                </NavLink>

                                <NavLink
                                    :href="route('sales.index')"
                                    :active="route().current('sales.*') || route().current('quotations.*')"
                                >
                                    Ventas
                                </NavLink>

                                <NavLink
                                    v-if="can('cash_closures.view')"
                                    :href="route('cash-closures.index')"
                                    :active="route().current('cash-closures.*')"
                                >
                                    Caja
                                </NavLink>

                                <NavLink
                                    :href="route('suppliers.index')"
                                    :active="
                                        route().current('suppliers.*') ||
                                        route().current('purchase-orders.*') ||
                                        route().current('receptions.*') ||
                                        route().current('expenses.*') ||
                                        route().current('accounts-payable.*')
                                    "
                                >
                                    Compras
                                </NavLink>

                                <NavLink :href="route('reports.index')" :active="route().current('reports.*')">
                                    Reportes
                                </NavLink>

                                <NavLink
                                    v-if="can('users.view')"
                                    :href="route('users.index')"
                                    :active="route().current('users.*')"
                                >
                                    Usuarios
                                </NavLink>
                            </div>
                        </div>

                        <!-- Right Section -->
                        <div class="customer-nav-actions hidden shrink-0 items-center gap-2 xl:flex">
                            <!-- Notification Center -->
                            <NotificationCenter />
                            
                            <!-- Theme Toggle -->
                            <button
                                @click="toggleTheme"
                                class="grid h-10 w-10 place-items-center rounded-xl border border-transparent text-slate-500 transition hover:border-slate-200 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                                title="Cambiar tema"
                            >
                                <svg
                                    v-if="!isDark"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M20.354 15.354A9 9 0 018.646 3.646
                                           9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
                                    />
                                </svg>

                                <svg
                                    v-else
                                    class="h-5 w-5 text-amber-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 3v1m0 16v1m9-9h-1M4 12H3
                                           m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707
                                           m12.728 0l-.707.707M6.343 17.657l-.707.707
                                           M16 12a4 4 0 11-8 0 4 4 0 018 0z"
                                    />
                                </svg>
                            </button>

                            <!-- User Dropdown -->
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button
                                        type="button"
                                        class="customer-user-trigger inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                                    >
                                        <img
                                            v-if="$page.props.auth.user.avatar_url"
                                            :src="$page.props.auth.user.avatar_url"
                                            alt=""
                                            class="h-8 w-8 rounded-lg object-cover"
                                        />
                                        <span v-else class="customer-avatar grid h-8 w-8 place-items-center rounded-lg bg-gradient-to-br from-blue-600 to-blue-700 text-xs font-bold text-white">
                                            {{ $page.props.auth.user.name?.charAt(0)?.toUpperCase() }}
                                        </span>
                                        <span class="max-w-32 truncate">{{ $page.props.auth.user.name }}</span>
                                        <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                            <path
                                                fill-rule="evenodd"
                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586
                                                   l3.293-3.293a1 1 0 111.414 1.414l-4 4
                                                   a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </button>
                                </template>

                                <template #content>
                                    <DropdownLink :href="route('profile.edit')">Mi Perfil</DropdownLink>
                                    <DropdownLink :href="route('settings.index')">Configuración</DropdownLink>
                                    <DropdownLink :href="route('logout')" method="post" as="button">
                                        Cerrar Sesión
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center xl:hidden">
                            <button
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                                class="customer-menu-toggle inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                            >
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path
                                        :class="{ hidden: showingNavigationDropdown }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{ hidden: !showingNavigationDropdown }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{ block: showingNavigationDropdown, hidden: !showingNavigationDropdown }"
                    class="customer-responsive-menu border-t border-slate-200/80 bg-white px-4 py-3 shadow-lg xl:hidden dark:border-slate-800 dark:bg-slate-950"
                >
                    <div class="grid gap-1 pb-3 sm:grid-cols-2 lg:grid-cols-3">
                        <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                            Dashboard
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('customers.index')" :active="route().current('customers.*')">
                            Clientes
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="can('collections.view')"
                            :href="route('collections.index')"
                            :active="route().current('collections.*')"
                        >
                            Cobranza
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('products.index')" :active="route().current('products.*')">
                            Productos
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('inventory.movements')" :active="route().current('inventory.*')">
                            Inventario
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('sales.index')"
                            :active="route().current('sales.*') || route().current('quotations.*')"
                        >
                            Ventas
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="can('cash_closures.view')"
                            :href="route('cash-closures.index')"
                            :active="route().current('cash-closures.*')"
                        >
                            Cierre de caja
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('suppliers.index')"
                            :active="
                                route().current('suppliers.*') ||
                                route().current('purchase-orders.*') ||
                                route().current('receptions.*') ||
                                route().current('expenses.*') ||
                                route().current('accounts-payable.*')
                            "
                        >
                            Compras
                        </ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('reports.index')" :active="route().current('reports.*')">
                            Reportes
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="can('users.view')"
                            :href="route('users.index')"
                            :active="route().current('users.*')"
                        >
                            Usuarios
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div class="border-t border-slate-200 pb-1 pt-4 dark:border-slate-800">
                        <div class="px-4">
                            <div class="text-base font-semibold text-slate-900 dark:text-white">
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm text-slate-500 dark:text-slate-400">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 grid gap-1 sm:grid-cols-2">
                            <ResponsiveNavLink :href="route('profile.edit')">Mi Perfil</ResponsiveNavLink>
                            <ResponsiveNavLink :href="route('settings.index')">Configuración</ResponsiveNavLink>
                            <button
                                type="button"
                                class="block w-full rounded-xl px-4 py-3 text-start text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="toggleTheme"
                            >
                                {{ isDark ? 'Tema claro' : 'Tema oscuro' }}
                            </button>
                            <ResponsiveNavLink :href="route('logout')" method="post" as="button">
                                Cerrar Sesión
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page heading and content share one continuous visual surface. -->
            <main class="app-backdrop min-h-[calc(100vh-4.5rem)]">
                <header
                    v-if="$slots.header"
                    class="market-page-heading"
                >
                    <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8 lg:pt-8">
                        <slot name="header" />
                    </div>
                </header>

                <slot />
            </main>
        </div>
    </div>
</template>

<style scoped>
.customer-market-nav {
    border-color: rgba(251, 248, 241, 0.14);
    background: rgba(13, 61, 46, 0.98);
    box-shadow: 0 10px 30px -22px rgba(13, 61, 46, 0.9);
}

.customer-market-nav .brand-name {
    color: #fbf8f1;
    letter-spacing: 0.04em;
}

.customer-market-nav .brand-caption {
    color: rgba(251, 248, 241, 0.62);
}

.customer-market-nav :deep(.customer-primary-links > a) {
    position: relative;
    border-radius: 0.65rem;
    background: transparent;
    color: rgba(251, 248, 241, 0.7);
}

.customer-market-nav :deep(.customer-primary-links > a:hover) {
    background: rgba(251, 248, 241, 0.08);
    color: #fbf8f1;
}

.customer-market-nav :deep(.customer-primary-links > a.bg-blue-50) {
    background: rgba(251, 248, 241, 0.1);
    color: #fbf8f1;
    box-shadow: inset 0 -3px 0 #d85a30;
}

.customer-market-nav :deep(.customer-nav-actions > button),
.customer-market-nav :deep(.notification-center > button) {
    color: rgba(251, 248, 241, 0.76);
}

.customer-market-nav :deep(.customer-nav-actions > button:hover),
.customer-market-nav :deep(.notification-center > button:hover) {
    border-color: rgba(251, 248, 241, 0.18);
    background: rgba(251, 248, 241, 0.08);
    color: #fbf8f1;
}

.customer-market-nav .customer-user-trigger {
    border-color: rgba(251, 248, 241, 0.2);
    background: rgba(251, 248, 241, 0.1);
    color: #fbf8f1;
    box-shadow: none;
}

.customer-market-nav .customer-user-trigger:hover {
    border-color: rgba(251, 248, 241, 0.32);
    background: rgba(251, 248, 241, 0.16);
    color: #fffdf9;
}

.customer-market-nav .customer-user-trigger > img {
    border: 1px solid rgba(251, 248, 241, 0.2);
    background: #fbf8f1;
}

.customer-market-nav .customer-user-trigger > svg {
    color: rgba(251, 248, 241, 0.6);
}

.customer-market-nav .customer-avatar {
    background: #d85a30;
}

.customer-market-nav .customer-menu-toggle {
    color: rgba(251, 248, 241, 0.8);
}

.customer-market-nav .customer-menu-toggle:hover {
    background: rgba(251, 248, 241, 0.08);
    color: #fbf8f1;
}

.customer-market-nav .customer-responsive-menu {
    border-color: rgba(251, 248, 241, 0.14);
    background: #0d3d2e;
}

.customer-market-nav :deep(.customer-responsive-menu a),
.customer-market-nav :deep(.customer-responsive-menu button) {
    color: rgba(251, 248, 241, 0.78);
}
</style>
