<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <div>
        <Head title="Templates" />
        <PageHeader
            title="Templates"
            description="Mensagens usadas no envio das cobranças."
        />
        <EmptyState message="Nenhum template criado ainda." />
    </div>
</template>
