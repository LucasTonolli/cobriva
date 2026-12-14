<script setup lang="ts">
import Card from 'primevue/card';
import AppLogo from '@/components/AppLogo.vue';
import FlashToasts from '@/components/FlashToasts.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="auth-layout">
        <FlashToasts />
        <main class="auth-layout__main">
            <AppLogo class="auth-layout__logo" />
            <Card class="auth-layout__card">
                <template #title>
                    <h1 class="auth-layout__title">{{ title }}</h1>
                </template>
                <template v-if="description" #subtitle>
                    {{ description }}
                </template>
                <template #content>
                    <slot />
                </template>
            </Card>
            <p class="auth-layout__tagline text-muted">
                Cobranças no automático.
            </p>
        </main>
    </div>
</template>

<style scoped>
.auth-layout {
    display: flex;
    min-height: 100svh;
    align-items: center;
    justify-content: center;
    padding: var(--cobriva-space-6) var(--cobriva-space-4);
}

.auth-layout__main {
    display: flex;
    width: 100%;
    max-width: 24rem;
    flex-direction: column;
    align-items: center;
    gap: var(--cobriva-space-6);
}

.auth-layout__logo {
    font-size: 1.75rem;
    line-height: 2.25rem;
}

.auth-layout__card {
    width: 100%;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
}

.auth-layout__title {
    font-size: 1.25rem;
    line-height: 1.75rem;
}

.auth-layout__tagline {
    font-size: 0.75rem;
    line-height: 1rem;
}
</style>
