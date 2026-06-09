<script setup>
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const latitude = defineModel('latitude', { type: [Number, String], default: '' });
const longitude = defineModel('longitude', { type: [Number, String], default: '' });

const mapElement = ref(null);
let map = null;
let marker = null;

const defaultPoint = [-1.4897, 102.0797];

const point = () => {
    const lat = Number(latitude.value);
    const lng = Number(longitude.value);

    return Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : defaultPoint;
};

const setPoint = (latlng) => {
    latitude.value = Number(latlng.lat).toFixed(7);
    longitude.value = Number(latlng.lng).toFixed(7);
};

const renderMarker = () => {
    if (!map) return;

    const currentPoint = point();
    if (!marker) {
        marker = L.circleMarker(currentPoint, {
            radius: 9,
            color: '#047857',
            fillColor: '#10b981',
            fillOpacity: 0.9,
            weight: 3,
        }).addTo(map);
    } else {
        marker.setLatLng(currentPoint);
    }
};

onMounted(() => {
    map = L.map(mapElement.value, {
        zoomControl: true,
        scrollWheelZoom: false,
    }).setView(point(), 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    renderMarker();
    map.on('click', (event) => {
        setPoint(event.latlng);
        renderMarker();
    });
});

watch([latitude, longitude], renderMarker);

onBeforeUnmount(() => {
    map?.remove();
});
</script>

<template>
    <div
        ref="mapElement"
        class="h-72 w-full overflow-hidden rounded-lg border border-border bg-gray-100"
    />
</template>
