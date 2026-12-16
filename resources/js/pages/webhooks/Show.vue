<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Message from 'primevue/message';
import { computed } from 'vue';
import WebhookEventController from '@/actions/App/Http/Controllers/WebhookEventController';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import WebhookEventStatusTag from '@/components/WebhookEventStatusTag.vue';
import { formatDateTime } from '@/lib/format';
import type { WebhookEvent } from '@/types/webhook';

const props = defineProps<{
    event: WebhookEvent;
}>();

const payload = computed(() => JSON.stringify(props.event.payload, null, 2));
</script>

<template>
    <div class="webhook">
        <Head :title="`Webhook #${event.id}`" />
        <PageHeader
            :title="`Webhook #${event.id}`"
            :back="{
                href: WebhookEventController.index(),
                label: 'Log de webhooks',
            }"
        />

        <Message v-if="event.error" severity="error" :closable="false">
            {{ event.error }}
        </Message>

        <section class="webhook__panel">
            <dl class="webhook__details">
                <div>
                    <dt>Recebido em</dt>
                    <dd class="tabular-nums">
                        {{ formatDateTime(event.received_at) }}
                    </dd>
                </div>
                <div>
                    <dt>Tipo</dt>
                    <dd>
                        {{ event.type_label }}
                        <code class="text-muted">{{ event.type }}</code>
                    </dd>
                </div>
                <div>
                    <dt>Situação</dt>
                    <dd><WebhookEventStatusTag :status="event.status" /></dd>
                </div>
                <div>
                    <dt>Processado em</dt>
                    <dd class="tabular-nums">
                        {{
                            event.processed_at
                                ? formatDateTime(event.processed_at)
                                : '—'
                        }}
                    </dd>
                </div>
            </dl>
        </section>

        <section class="webhook__section">
            <SectionHeader
                title="Conteúdo"
                description="Corpo do webhook como a Meta enviou."
            />
            <pre class="webhook__payload">{{ payload }}</pre>
        </section>
    </div>
</template>

<style scoped>
.webhook {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-6);
}

.webhook__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.webhook__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.webhook__details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
    margin: 0;
}

.webhook__details dt {
    color: var(--cobriva-text-muted);
    font-size: 0.75rem;
    line-height: 1rem;
}

.webhook__details dd {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-2);
    margin: var(--cobriva-space-1) 0 0;
    font-weight: 500;
}

.webhook__payload {
    margin: 0;
    padding: var(--cobriva-space-4);
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface-muted);
    font-size: 0.8125rem;
    line-height: 1.5;
}
</style>
