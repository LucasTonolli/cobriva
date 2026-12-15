<script setup lang="ts">
import FaceSmile from '@primeicons/vue/face-smile';
import FileIcon from '@primeicons/vue/file';
import IdCard from '@primeicons/vue/id-card';
import ImageIcon from '@primeicons/vue/image';
import MapMarker from '@primeicons/vue/map-marker';
import Paperclip from '@primeicons/vue/paperclip';
import Video from '@primeicons/vue/video';
import VolumeUp from '@primeicons/vue/volume-up';
import { Head, Link } from '@inertiajs/vue3';
import Tag from 'primevue/tag';
import { computed } from 'vue';
import type { Component } from 'vue';
import InboxController from '@/actions/App/Http/Controllers/InboxController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { formatDateTime } from '@/lib/format';
import { formatPhone } from '@/lib/phone';
import type { ConversationParty, InboxMessage } from '@/types/inbox';

const props = defineProps<{
    conversation: ConversationParty;
    messages: InboxMessage[];
}>();

const title = computed(() => props.conversation.name ?? 'Não cadastrado');

const MEDIA_ICONS: Record<string, Component> = {
    image: ImageIcon,
    video: Video,
    audio: VolumeUp,
    document: FileIcon,
    sticker: FaceSmile,
    reaction: FaceSmile,
    location: MapMarker,
    contacts: IdCard,
};

const mediaIcon = (type: string): Component => MEDIA_ICONS[type] ?? Paperclip;
</script>

<template>
    <div class="conversation">
        <Head :title="`${title} · Caixa de entrada`" />
        <PageHeader
            :title="title"
            :description="formatPhone(conversation.phone)"
        />

        <div class="conversation__toolbar">
            <Link :href="InboxController.index()">
                Voltar para a caixa de entrada
            </Link>
            <Tag
                v-if="conversation.is_deleted"
                value="Contato excluído"
                severity="secondary"
            />
        </div>

        <EmptyState
            v-if="messages.length === 0"
            message="Nenhuma mensagem recebida deste contato."
        />

        <ol v-else class="conversation__messages">
            <li
                v-for="message in messages"
                :key="message.id"
                class="conversation__message"
                :class="{ 'is-new': message.is_new }"
            >
                <div class="conversation__meta">
                    <time
                        :datetime="message.received_at"
                        class="text-muted tabular-nums"
                    >
                        {{ formatDateTime(message.received_at) }}
                    </time>
                    <Tag v-if="message.is_new" value="Nova" severity="info" />
                </div>
                <p v-if="message.type === 'text'" class="conversation__text">
                    {{ message.body }}
                </p>
                <template v-else>
                    <p class="conversation__media">
                        <component
                            :is="mediaIcon(message.type)"
                            :size="16"
                            aria-hidden="true"
                        />
                        {{ message.type_label }}
                    </p>
                    <p v-if="message.caption" class="conversation__text">
                        {{ message.caption }}
                    </p>
                </template>
            </li>
        </ol>
    </div>
</template>

<style scoped>
.conversation__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    margin-bottom: var(--cobriva-space-4);
}

.conversation__messages {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-3);
    margin: 0;
    padding: 0;
    list-style: none;
}

.conversation__message {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-2);
    max-width: 40rem;
    padding: var(--cobriva-space-3) var(--cobriva-space-4);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.conversation__message.is-new {
    border-color: var(--p-primary-color);
}

.conversation__meta {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-2);
    font-size: 0.875rem;
}

.conversation__text {
    margin: 0;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.conversation__media {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-2);
    margin: 0;
    color: var(--cobriva-text-muted);
    font-style: italic;
}
</style>
