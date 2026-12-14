<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
</script>

<template>
    <div>
        <Head title="Configurações" />
        <PageHeader
            title="Configurações"
            description="Dados do recebedor Pix e horários de envio."
        />
        <EmptyState message="As configurações ainda não estão disponíveis." />
    </div>
</template>
