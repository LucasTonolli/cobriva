<script setup lang="ts">
import Tag from 'primevue/tag';
import type { Option } from '@/types/charge';
import type { WebhookEventStatus } from '@/types/webhook';

/**
 * Processing status of a webhook, with the feedback colors of the styleguide.
 */
defineProps<{
    status: Option<WebhookEventStatus>;
}>();

const SEVERITIES: Record<WebhookEventStatus, string> = {
    processado: 'success',
    pendente: 'info',
    erro: 'danger',
};
</script>

<template>
    <Tag :value="status.label" :severity="SEVERITIES[status.value]" />
</template>
