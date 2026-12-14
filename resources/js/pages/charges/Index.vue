<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <div>
        <Head title="Cobranças" />
        <PageHeader
            title="Cobranças"
            description="Cobranças agendadas, enviadas e pagas."
        />
        <EmptyState message="Nenhuma cobrança por aqui ainda." />
    </div>
</template>
