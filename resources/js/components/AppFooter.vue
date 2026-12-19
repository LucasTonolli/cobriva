<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { company } from '@/lib/company';
import { privacy } from '@/routes';
</script>

<template>
    <footer class="app-footer text-muted">
        <span>{{ company.legalName }}</span>
        <span>CNPJ {{ company.cnpj }}</span>
        <a :href="`mailto:${company.email}`">{{ company.email }}</a>
        <Link :href="privacy()">Política de Privacidade</Link>
    </footer>
</template>

<style scoped>
.app-footer {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: var(--cobriva-space-1) var(--cobriva-space-4);
    font-size: 0.75rem;
    line-height: 1rem;
    text-align: center;
}

.app-footer a:hover {
    text-decoration: underline;
}
</style>
