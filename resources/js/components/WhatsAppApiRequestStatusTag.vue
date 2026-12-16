<script setup lang="ts">
import Tag from 'primevue/tag';
import type { Option } from '@/types/charge';
import type { WhatsAppApiRequestStatus } from '@/types/whatsapp-request';

/**
 * Outcome of a request sent to the Cloud API, with the feedback colors of the styleguide.
 */
defineProps<{
    status: Option<WhatsAppApiRequestStatus>;
}>();

const SEVERITIES: Record<WhatsAppApiRequestStatus, string> = {
    sucesso: 'success',
    erro: 'danger',
    sem_resposta: 'warn',
};
</script>

<template>
    <Tag :value="status.label" :severity="SEVERITIES[status.value]" />
</template>
