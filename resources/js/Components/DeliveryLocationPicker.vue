<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Button from 'primevue/button';
import axios from 'axios';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

const props = defineProps({
    latitude: {
        type: [Number, String],
        default: null,
    },
    longitude: {
        type: [Number, String],
        default: null,
    },
    address: {
        type: String,
        default: '',
    },
    confirmed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:latitude', 'update:longitude', 'update:confirmed']);

const mapElement = ref(null);
const locating = ref(false);
const locationError = ref('');
const geocoding = ref(false);
const locatedAddress = ref('');
let map;
let marker;

const OSORNO_CENTER = {
    latitude: -40.57395,
    longitude: -73.13348,
};

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const hasCoordinates = () => (
    props.latitude !== null
    && props.latitude !== ''
    && props.longitude !== null
    && props.longitude !== ''
);

const setLocation = (latitude, longitude, center = true) => {
    const lat = Number(Number(latitude).toFixed(7));
    const lng = Number(Number(longitude).toFixed(7));

    emit('update:latitude', lat);
    emit('update:longitude', lng);
    emit('update:confirmed', false);

    if (!marker) {
        marker = L.marker([lat, lng], {
            draggable: true,
            title: 'Ubicación de despacho',
            alt: 'Marcador de ubicación de despacho',
        }).addTo(map);

        marker.on('dragend', () => {
            const point = marker.getLatLng();
            setLocation(point.lat, point.lng, false);
        });
    } else {
        marker.setLatLng([lat, lng]);
    }

    if (center) {
        map.setView([lat, lng], 17);
    }
};

const locateAddress = async () => {
    locationError.value = '';
    locatedAddress.value = '';

    if (!props.address.trim()) {
        locationError.value = 'Primero ingrese la dirección de despacho.';
        return;
    }

    geocoding.value = true;

    try {
        const { data } = await axios.get(route('delivery.geocode'), {
            params: { address: props.address.trim() },
        });

        setLocation(data.latitude, data.longitude);
        locatedAddress.value = data.display_name;
    } catch (error) {
        locationError.value = error.response?.data?.message
            || 'No fue posible ubicar la dirección. Puede marcarla manualmente.';
    } finally {
        geocoding.value = false;
    }
};

const confirmLocation = () => {
    if (!hasCoordinates()) {
        locationError.value = 'Debe seleccionar una ubicación antes de confirmarla.';
        return;
    }

    locationError.value = '';
    emit('update:confirmed', true);
};

watch(
    () => props.address,
    () => {
        locatedAddress.value = '';
        emit('update:confirmed', false);
    },
);

const useCurrentLocation = () => {
    locationError.value = '';

    if (!navigator.geolocation) {
        locationError.value = 'Este navegador no permite obtener la ubicación.';
        return;
    }

    locating.value = true;
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            setLocation(coords.latitude, coords.longitude);
            locating.value = false;
        },
        () => {
            locationError.value = 'No fue posible obtener la ubicación. Puede marcarla tocando el mapa.';
            locating.value = false;
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 60000,
        },
    );
};

onMounted(async () => {
    await nextTick();

    const initialLocation = hasCoordinates()
        ? [Number(props.latitude), Number(props.longitude)]
        : [OSORNO_CENTER.latitude, OSORNO_CENTER.longitude];

    map = L.map(mapElement.value, {
        zoomControl: true,
        scrollWheelZoom: false,
    }).setView(initialLocation, hasCoordinates() ? 17 : 13);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    }).addTo(map);

    map.on('click', ({ latlng }) => setLocation(latlng.lat, latlng.lng, false));

    if (hasCoordinates()) {
        setLocation(props.latitude, props.longitude, false);
    } else {
        setLocation(OSORNO_CENTER.latitude, OSORNO_CENTER.longitude, false);
    }

    window.setTimeout(() => map?.invalidateSize(), 100);
});

onBeforeUnmount(() => {
    map?.remove();
    map = null;
    marker = null;
});
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-medium text-slate-700 dark:text-slate-200">Ubicación exacta del despacho</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    El mapa inicia en Osorno. Toque el mapa o arrastre el marcador hasta la dirección exacta.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    label="Ubicar dirección"
                    icon="pi pi-search"
                    size="small"
                    :loading="geocoding"
                    :disabled="!address.trim()"
                    @click="locateAddress"
                />
                <Button
                    type="button"
                    label="Usar mi ubicación"
                    icon="pi pi-map-marker"
                    severity="secondary"
                    outlined
                    size="small"
                    :loading="locating"
                    @click="useCurrentLocation"
                />
            </div>
        </div>

        <div
            ref="mapElement"
            class="h-72 w-full overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700"
        />

        <p v-if="locatedAddress" class="text-xs text-slate-500 dark:text-slate-400">
            Resultado encontrado: {{ locatedAddress }}
        </p>

        <div
            v-if="confirmed"
            class="flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200"
        >
            <i class="pi pi-check-circle"></i>
            Ubicación confirmada: {{ Number(latitude).toFixed(6) }}, {{ Number(longitude).toFixed(6) }}
        </div>
        <div v-else class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">
                Revise el marcador y confirme la ubicación antes de guardar.
            </p>
            <Button
                type="button"
                label="Confirmar ubicación"
                icon="pi pi-check"
                severity="success"
                size="small"
                @click="confirmLocation"
            />
        </div>
        <p v-if="locationError" class="text-sm text-red-600">{{ locationError }}</p>
    </div>
</template>
