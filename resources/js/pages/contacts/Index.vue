<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <div>
        <Head title="Contatos" />
        <PageHeader
            title="Contatos"
            description="Pessoas que recebem as cobranças."
        />
        <EmptyState message="Nenhum contato cadastrado ainda." />
    </div>
</template>
