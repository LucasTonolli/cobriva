<script setup lang="ts">
import Bars from '@primeicons/vue/bars';
import Button from 'primevue/button';
import ConfirmDialog from 'primevue/confirmdialog';
import Drawer from 'primevue/drawer';
import { ref } from 'vue';
import AppFooter from '@/components/AppFooter.vue';
import AppLogo from '@/components/AppLogo.vue';
import AppNavigation from '@/components/AppNavigation.vue';
import FlashToasts from '@/components/FlashToasts.vue';
import UserMenu from '@/components/UserMenu.vue';

const isDrawerOpen = ref(false);
</script>

<template>
    <div class="app-layout">
        <FlashToasts />
        <ConfirmDialog />

        <aside class="app-layout__sidebar">
            <AppLogo class="app-layout__logo" :height="36" />
            <AppNavigation />
        </aside>

        <Drawer v-model:visible="isDrawerOpen" header="Cobriva">
            <AppNavigation @navigate="isDrawerOpen = false" />
        </Drawer>

        <div class="app-layout__body">
            <header class="app-layout__topbar">
                <Button
                    type="button"
                    class="app-layout__menu-button"
                    iconOnly
                    variant="text"
                    severity="secondary"
                    aria-label="Abrir navegação"
                    @click="isDrawerOpen = true"
                >
                    <Bars />
                </Button>
                <AppLogo class="app-layout__topbar-logo" :height="28" />
                <UserMenu class="app-layout__user" />
            </header>

            <main class="app-layout__content">
                <slot />
            </main>

            <AppFooter class="app-layout__footer" />
        </div>
    </div>
</template>

<style scoped>
.app-layout {
    display: flex;
    min-height: 100svh;
}

.app-layout__sidebar {
    display: none;
    width: var(--cobriva-sidebar-width);
    flex-shrink: 0;
    flex-direction: column;
    gap: var(--cobriva-space-8);
    padding: var(--cobriva-space-6) var(--cobriva-space-4);
    border-right: 1px solid var(--cobriva-border);
    background: var(--cobriva-surface);
}

.app-logo.app-layout__logo {
    align-self: flex-start;
    margin: 0 var(--cobriva-space-3);
}

.app-layout__body {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
}

.app-layout__topbar {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-2);
    height: 3.5rem;
    padding: 0 var(--cobriva-space-4);
    border-bottom: 1px solid var(--cobriva-border);
    background: var(--cobriva-surface);
}

.app-layout__user {
    margin-left: auto;
}

.app-layout__content {
    flex: 1;
    width: 100%;
    max-width: 72rem;
    padding: var(--cobriva-space-6) var(--cobriva-space-4);
}

.app-layout__footer {
    padding: var(--cobriva-space-4);
    border-top: 1px solid var(--cobriva-border);
}

@media (min-width: 1024px) {
    .app-layout__sidebar {
        display: flex;
    }

    .app-layout__menu-button,
    .app-layout__topbar-logo {
        display: none;
    }

    .app-layout__topbar,
    .app-layout__content {
        padding-left: var(--cobriva-space-8);
        padding-right: var(--cobriva-space-8);
    }

    .app-layout__content {
        padding-top: var(--cobriva-space-8);
    }
}
</style>
