<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <header class="section-header">
        <h2>{{ title }}</h2>
        <p v-if="description" class="text-muted">{{ description }}</p>
    </header>
</template>

<style scoped>
.section-header {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
}
</style>
