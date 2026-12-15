<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <section class="charge-not-found">
        <Head title="Link indisponível" />
        <h1>Link indisponível</h1>
        <p class="text-muted">
            Confira se o link foi copiado por inteiro ou peça um novo link a
            quem enviou a cobrança.
        </p>
    </section>
</template>

<style scoped>
.charge-not-found {
    display: flex;
    width: 100%;
    flex-direction: column;
    gap: var(--cobriva-space-2);
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
    text-align: center;
}

.charge-not-found h1 {
    font-size: 1.25rem;
    line-height: 1.75rem;
}
</style>
