<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <header class="page-header">
        <h1>{{ title }}</h1>
        <p v-if="description" class="text-muted">{{ description }}</p>
    </header>
</template>

<style scoped>
.page-header {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
    margin-bottom: var(--cobriva-space-6);
}
</style>
