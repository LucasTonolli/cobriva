<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';
</script>

<template>
    <Link :href="home()" class="app-logo">Cobriva</Link>
</template>

<style scoped>
.app-logo {
    font-family: var(--cobriva-font-heading);
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.75rem;
    color: var(--p-primary-color);
    text-decoration: none;
}
</style>
