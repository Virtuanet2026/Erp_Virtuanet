<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import NotificationCenter from '@/Components/NotificationCenter.vue';
import { Link } from '@inertiajs/vue3';
import Toast from 'primevue/toast';
import { useTheme } from '@/composables/useTheme';

const showingNavigationDropdown = ref(false);
const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <div>
        <Toast position="top-right" />
        <div class="min-h-screen bg-gray-50 dark:bg-gray-900 transition-colors duration-200">
            <nav
                class="border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo
                                        class="block h-9 w-auto fill-current text-gray-800 dark:text-gray-200"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                                <NavLink
                                    :href="route('customers.index')"
                                    :active="route().current('customers.*')"
                                >
                                    Clientes
                                </NavLink>
                                <NavLink
                                    :href="route('products.index')"
                                    :active="route().current('products.*')"
                                >
                                    Productos
                                </NavLink>
                                <NavLink
                                    :href="route('inventory.movements')"
                                    :active="route().current('inventory.*')"
                                >
                                    Inventario
                                </NavLink>
                                <NavLink
                                    :href="route('sales.index')"
                                    :active="route().current('sales.*') || route().current('quotations.*')"
                                >
                                    Ventas
                                </NavLink>
                                <NavLink
                                    :href="route('suppliers.index')"
                                    :active="route().current('suppliers.*') || route().current('purchase-orders.*') || route().current('receptions.*') || route().current('expenses.*') || route().current('accounts-payable.*')"
                                >
                                    Compras
                                </NavLink>
                                <NavLink
                                    :href="route('reports.index')"
                                    :active="route().current('reports.*')"
                                >
                                    Reportes
                                </NavLink>
                                <NavLink
                                    :href="route('users.index')"
                                    :active="route().current('users.*')"
                                    v-if="$page.props.auth.user"
                                >
                                    Usuarios
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center gap-3">
                            <!-- Notification Center -->
                            <NotificationCenter />
                            
                            <!-- Theme Toggle -->
                            <button
                                @click="toggleTheme"
                                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                title="Cambiar tema"
                            >
                                <svg v-if="!isDark" class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                                </svg>
                                <svg v-else class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </button>

                            <!-- Settings Dropdown -->
                            <div class="relative">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none dark:bg-gray-800 dark:text-gray-400 dark:hover:text-gray-300"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Mi Perfil
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('settings.index')"
                                        >
                                            Configuración
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Cerrar Sesión
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                @click="
                                    showingNavigationDropdown =
                                        !showingNavigationDropdown
                                "
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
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
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('customers.index')"
                            :active="route().current('customers.*')"
                        >
                            Clientes
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('products.index')"
                            :active="route().current('products.*')"
                        >
                            Productos
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('inventory.movements')"
                            :active="route().current('inventory.*')"
                        >
                            Inventario
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('sales.index')"
                            :active="route().current('sales.*') || route().current('quotations.*')"
                        >
                            Ventas
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('suppliers.index')"
                            :active="route().current('suppliers.*') || route().current('purchase-orders.*') || route().current('receptions.*') || route().current('expenses.*') || route().current('accounts-payable.*')"
                        >
                            Compras
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('reports.index')"
                            :active="route().current('reports.*')"
                        >
                            Reportes
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            :href="route('users.index')"
                            :active="route().current('users.*')"
                            v-if="$page.props.auth.user"
                        >
                            Usuarios
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-gray-200 dark:border-gray-700 pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-gray-800 dark:text-gray-200"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white dark:bg-gray-800 shadow transition-colors duration-200"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
