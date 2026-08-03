<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    _method: 'patch',
    name: user.name,
    email: user.email,
    avatar: null,
    remove_avatar: false,
});

const avatarInput = ref(null);
const localPreview = ref(null);
const avatarPreview = computed(() => localPreview.value || (form.remove_avatar ? null : user.avatar_url));

const selectAvatar = (event) => {
    const [file] = event.target.files;
    if (!file) return;

    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    form.avatar = file;
    form.remove_avatar = false;
    localPreview.value = URL.createObjectURL(file);
};

const removeAvatar = () => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = null;
    form.avatar = null;
    form.remove_avatar = true;
    if (avatarInput.value) avatarInput.value.value = '';
};

const updateProfile = () => {
    form.post(route('profile.update'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;
        },
    });
};

onUnmounted(() => {
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Información de Perfil
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Actualiza la información de perfil y dirección de correo electrónico de tu cuenta.
            </p>
        </header>

        <form
            @submit.prevent="updateProfile"
            class="mt-6 space-y-6"
        >
            <div class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-slate-50/70 p-5 sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-950/40">
                <div class="relative shrink-0">
                    <img
                        v-if="avatarPreview"
                        :src="avatarPreview"
                        alt="Foto de perfil"
                        class="h-24 w-24 rounded-2xl object-cover shadow-sm ring-4 ring-white dark:ring-slate-800"
                    />
                    <div
                        v-else
                        class="grid h-24 w-24 place-items-center rounded-2xl bg-gradient-to-br from-blue-600 to-blue-800 text-3xl font-extrabold text-white shadow-sm ring-4 ring-white dark:ring-slate-800"
                    >
                        {{ user.name?.charAt(0)?.toUpperCase() }}
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-bold text-slate-950 dark:text-white">Foto de perfil</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        JPG, PNG o WebP de hasta 4 MB. Se mostrará en la navegación y tu perfil.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <label class="btn-secondary cursor-pointer">
                            <i class="pi pi-camera"></i>
                            {{ avatarPreview ? 'Cambiar foto' : 'Subir foto' }}
                            <input
                                ref="avatarInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                @change="selectAvatar"
                            />
                        </label>
                        <button v-if="avatarPreview" type="button" class="btn-secondary text-rose-600" @click="removeAvatar">
                            <i class="pi pi-trash"></i>
                            Quitar
                        </button>
                    </div>
                    <InputError class="mt-2" :message="form.errors.avatar" />
                </div>
            </div>

            <div>
                <InputLabel for="name" value="Nombre" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Correo Electrónico" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800 dark:text-gray-200">
                    Tu dirección de correo electrónico no está verificada.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:text-gray-400 dark:hover:text-gray-100 dark:focus:ring-offset-gray-800"
                    >
                        Haz clic aquí para reenviar el correo de verificación.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600 dark:text-green-400"
                >
                    Un nuevo enlace de verificación ha sido enviado a tu dirección de correo electrónico.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Guardar</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600 dark:text-gray-400"
                    >
                        Guardado.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
