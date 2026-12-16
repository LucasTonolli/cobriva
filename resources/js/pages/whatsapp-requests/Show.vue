<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Message from 'primevue/message';
import { computed } from 'vue';
import WhatsAppApiRequestController from '@/actions/App/Http/Controllers/WhatsAppApiRequestController';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import WhatsAppApiRequestStatusTag from '@/components/WhatsAppApiRequestStatusTag.vue';
import { formatDateTime } from '@/lib/format';
import type { WhatsAppApiRequest } from '@/types/whatsapp-request';

const props = defineProps<{
    request: WhatsAppApiRequest;
}>();

const format = (body: Record<string, unknown> | null): string | null =>
    body === null ? null : JSON.stringify(body, null, 2);

const requestBody = computed(() => format(props.request.request_body));
const responseBody = computed(() => format(props.request.response_body));
</script>

<template>
    <div class="api-request">
        <Head :title="`Requisição #${request.id}`" />
        <PageHeader
            :title="`Requisição #${request.id}`"
            :back="{
                href: WhatsAppApiRequestController.index(),
                label: 'Log da Cloud API',
            }"
        />

        <Message v-if="request.error" severity="error" :closable="false">
            {{ request.error }}
        </Message>

        <section class="api-request__panel">
            <dl class="api-request__details">
                <div>
                    <dt>Enviada em</dt>
                    <dd class="tabular-nums">
                        {{ formatDateTime(request.sent_at) }}
                    </dd>
                </div>
                <div>
                    <dt>Operação</dt>
                    <dd>{{ request.operation_label }}</dd>
                </div>
                <div>
                    <dt>Situação</dt>
                    <dd>
                        <WhatsAppApiRequestStatusTag :status="request.status" />
                    </dd>
                </div>
                <div>
                    <dt>Status HTTP</dt>
                    <dd class="tabular-nums">
                        {{ request.status_code ?? 'Sem resposta' }}
                    </dd>
                </div>
                <div>
                    <dt>Duração</dt>
                    <dd class="tabular-nums">{{ request.duration_ms }} ms</dd>
                </div>
                <div class="api-request__endpoint">
                    <dt>Endpoint</dt>
                    <dd>
                        <code>{{ request.method }} {{ request.endpoint }}</code>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="api-request__section">
            <SectionHeader
                title="Requisição"
                description="Corpo enviado à Meta (ou os parâmetros, numa consulta). O token de acesso nunca é guardado."
            />
            <pre v-if="requestBody" class="api-request__body">{{
                requestBody
            }}</pre>
            <p v-else class="text-muted">Sem corpo.</p>
        </section>

        <section class="api-request__section">
            <SectionHeader
                title="Resposta"
                description="Corpo como a Meta respondeu."
            />
            <pre v-if="responseBody" class="api-request__body">{{
                responseBody
            }}</pre>
            <p v-else class="text-muted">Sem resposta.</p>
        </section>
    </div>
</template>

<style scoped>
.api-request {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-6);
}

.api-request__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.api-request__section p {
    margin: 0;
}

.api-request__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.api-request__details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
    margin: 0;
}

.api-request__details dt {
    color: var(--cobriva-text-muted);
    font-size: 0.75rem;
    line-height: 1rem;
}

.api-request__details dd {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-2);
    margin: var(--cobriva-space-1) 0 0;
    font-weight: 500;
}

.api-request__endpoint {
    grid-column: 1 / -1;
}

.api-request__endpoint code {
    word-break: break-all;
}

.api-request__body {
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
