<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Badge from 'primevue/badge';
import Tag from 'primevue/tag';
import InboxController from '@/actions/App/Http/Controllers/InboxController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatDateTime } from '@/lib/format';
import { formatPhone } from '@/lib/phone';
import type { Conversation } from '@/types/inbox';

defineProps<{
    conversations: Conversation[];
}>();

const conversationUrl = (conversation: Conversation) =>
    conversation.contact_id === null
        ? InboxController.unregistered(conversation.phone.replace(/^\+/, ''))
        : InboxController.contact(conversation.contact_id);

const unreadLabel = (count: number): string =>
    count === 1 ? '1 não lida' : `${count} não lidas`;
</script>

<template>
    <div>
        <Head title="Caixa de entrada" />
        <PageHeader
            title="Caixa de entrada"
            description="Mensagens recebidas no número do Cobriva."
        />

        <EmptyState
            v-if="conversations.length === 0"
            message="Nenhuma mensagem recebida ainda."
        />

        <ul v-else class="inbox">
            <li
                v-for="conversation in conversations"
                :key="`${conversation.contact_id ?? 'unregistered'}-${conversation.phone}`"
            >
                <Link
                    :href="conversationUrl(conversation)"
                    class="inbox__item"
                    :class="{ 'is-unread': conversation.unread_count > 0 }"
                >
                    <div class="inbox__heading">
                        <span class="inbox__name">
                            {{ conversation.name ?? 'Não cadastrado' }}
                        </span>
                        <span class="inbox__phone text-muted tabular-nums">
                            {{ formatPhone(conversation.phone) }}
                        </span>
                        <Tag
                            v-if="conversation.is_deleted"
                            value="Excluído"
                            severity="secondary"
                        />
                        <span class="inbox__time text-muted tabular-nums">
                            {{ formatDateTime(conversation.last_received_at) }}
                        </span>
                    </div>
                    <div class="inbox__summary">
                        <span class="inbox__preview">
                            {{ conversation.last_message }}
                        </span>
                        <template v-if="conversation.unread_count > 0">
                            <Badge
                                :value="conversation.unread_count"
                                aria-hidden="true"
                            />
                            <span class="visually-hidden">
                                {{ unreadLabel(conversation.unread_count) }}
                            </span>
                        </template>
                    </div>
                </Link>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.inbox {
    margin: 0;
    padding: 0;
    overflow: hidden;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
    list-style: none;
}

.inbox li + li {
    border-top: 1px solid var(--cobriva-border);
}

.inbox__item {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
    padding: var(--cobriva-space-4);
    color: var(--cobriva-text);
    text-decoration: none;
}

.inbox__item:hover {
    background: var(--cobriva-surface-muted);
}

.inbox__item:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: -2px;
}

.inbox__heading,
.inbox__summary {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-2);
    min-width: 0;
}

.inbox__heading {
    flex-wrap: wrap;
}

.inbox__name {
    font-weight: 500;
}

.is-unread .inbox__name,
.is-unread .inbox__preview {
    font-weight: 600;
}

.inbox__time {
    margin-left: auto;
    font-size: 0.875rem;
}

.inbox__preview {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    color: var(--cobriva-text-muted);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.is-unread .inbox__preview {
    color: var(--cobriva-text);
}
</style>
