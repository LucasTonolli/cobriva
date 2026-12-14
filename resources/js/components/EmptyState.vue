<script setup lang="ts">
defineProps<{
    message: string;
}>();
</script>

<template>
    <div class="empty-state">
        <slot name="icon" />
        <p class="text-muted">{{ message }}</p>
    </div>
</template>

<style scoped>
.empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: var(--cobriva-space-3);
    padding: var(--cobriva-space-12) var(--cobriva-space-6);
    border: 1px dashed var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
    color: var(--cobriva-text-muted);
    text-align: center;
}
</style>
