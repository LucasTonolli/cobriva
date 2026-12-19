<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppFooter from '@/components/AppFooter.vue';
</script>

<template>
    <div class="public-layout">
        <Head>
            <meta name="robots" content="noindex, nofollow" />
        </Head>
        <main class="public-layout__main">
            <img
                src="/images/brand/logo.png"
                alt="Cobriva"
                height="40"
                class="public-layout__logo"
            />
            <slot />
            <p class="public-layout__tagline text-muted">
                Cobranças no automático.
            </p>
            <AppFooter />
        </main>
    </div>
</template>

<style scoped>
.public-layout {
    display: flex;
    min-height: 100svh;
    justify-content: center;
    padding: var(--cobriva-space-8) var(--cobriva-space-4);
}

.public-layout__main {
    display: flex;
    width: 100%;
    max-width: 26rem;
    flex-direction: column;
    align-items: center;
    gap: var(--cobriva-space-6);
}

.public-layout__logo {
    height: 40px;
}

.public-layout__tagline {
    font-size: 0.75rem;
    line-height: 1rem;
}
</style>
