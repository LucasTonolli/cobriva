<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

const { height = 32 } = defineProps<{
    /**
     * Rendered height in pixels; the width follows the logo proportions.
     */
    height?: number;
}>();
</script>

<template>
    <Link :href="home()" class="app-logo">
        <img
            src="/images/brand/logo.png"
            alt="Cobriva"
            :height="height"
            :style="{ height: `${height}px` }"
        />
    </Link>
</template>

<style scoped>
.app-logo {
    display: inline-flex;
    border-radius: var(--cobriva-radius-sm);
}

.app-logo:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: 4px;
}

.app-logo img {
    display: block;
    width: auto;
}
</style>
