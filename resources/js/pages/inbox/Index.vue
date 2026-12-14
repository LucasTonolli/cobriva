<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <div>
        <Head title="Caixa de entrada" />
        <PageHeader
            title="Caixa de entrada"
            description="Mensagens recebidas no número do Cobriva."
        />
        <EmptyState message="Nenhuma mensagem recebida ainda." />
    </div>
</template>
