<script setup lang="ts">
import Tag from 'primevue/tag';
import { computed } from 'vue';
import type { ChargeSendStatus, ChargeStatus, Option } from '@/types/charge';

/**
 * Status of a charge, financial or send, with the feedback colors of the styleguide.
 */
const props = defineProps<{
    status: Option<ChargeStatus | ChargeSendStatus> | null;
}>();

const SEVERITIES: Record<ChargeStatus | ChargeSendStatus, string> = {
    pendente: 'info',
    vencida: 'warn',
    paga: 'success',
    cancelada: 'secondary',
    agendada: 'info',
    enviada: 'info',
    entregue: 'success',
    lida: 'success',
    falhou: 'danger',
};

const severity = computed(() =>
    props.status ? SEVERITIES[props.status.value] : undefined,
);
</script>

<template>
    <Tag v-if="status" :value="status.label" :severity="severity" />
    <span v-else class="text-muted">—</span>
</template>
