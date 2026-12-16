<script setup lang="ts">
import ArrowLeft from '@primeicons/vue/arrow-left';
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';

defineProps<{
    title: string;
    description?: string;
    /** Page the user came from, shown as a link above the title. */
    back?: {
        href: NonNullable<InertiaLinkProps['href']>;
        label: string;
    };
}>();
</script>

<template>
    <header class="page-header">
        <Link v-if="back" :href="back.href" class="page-header__back">
            <ArrowLeft :size="14" aria-hidden="true" />
            <span>{{ back.label }}</span>
        </Link>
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

.page-header__back {
    display: inline-flex;
    align-self: flex-start;
    align-items: center;
    gap: var(--cobriva-space-2);
    margin-bottom: var(--cobriva-space-2);
    padding: var(--cobriva-space-1) var(--cobriva-space-2);
    margin-left: calc(-1 * var(--cobriva-space-2));
    border-radius: var(--cobriva-radius-md);
    color: var(--cobriva-text-muted);
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
}

.page-header__back:hover {
    background: var(--cobriva-surface-muted);
    color: var(--cobriva-text);
}

.page-header__back:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: 2px;
}
</style>
