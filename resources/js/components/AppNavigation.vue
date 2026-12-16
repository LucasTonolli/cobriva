<script setup lang="ts">
import Comments from '@primeicons/vue/comments';
import Cog from '@primeicons/vue/cog';
import FileEdit from '@primeicons/vue/file-edit';
import List from '@primeicons/vue/list';
import MoneyBill from '@primeicons/vue/money-bill';
import Send from '@primeicons/vue/send';
import Users from '@primeicons/vue/users';
import WhatsApp from '@primeicons/vue/whatsapp';
import { Link, usePage } from '@inertiajs/vue3';
import Badge from 'primevue/badge';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { index as charges } from '@/routes/charges';
import { index as contacts } from '@/routes/contacts';
import { index as inbox } from '@/routes/inbox';
import { whatsapp as whatsAppIntegration } from '@/routes/integration';
import { index as settings } from '@/routes/settings';
import { index as templates } from '@/routes/templates';
import { index as webhookEvents } from '@/routes/webhook-events';
import { index as whatsAppRequests } from '@/routes/whatsapp-requests';
import type { NavItem } from '@/types';

defineEmits<{
    navigate: [];
}>();

const page = usePage();

const items = computed<NavItem[]>(() => [
    { title: 'Cobranças', href: charges(), icon: MoneyBill },
    { title: 'Contatos', href: contacts(), icon: Users },
    { title: 'Templates', href: templates(), icon: FileEdit },
    {
        title: 'Caixa de entrada',
        href: inbox(),
        icon: Comments,
        badge: page.props.inboxUnreadCount,
    },
    { title: 'Log de webhooks', href: webhookEvents(), icon: List },
    { title: 'Log da Cloud API', href: whatsAppRequests(), icon: Send },
    {
        title: 'Integração WhatsApp',
        href: whatsAppIntegration(),
        icon: WhatsApp,
    },
    { title: 'Configurações', href: settings(), icon: Cog },
]);

const unreadLabel = (count: number): string =>
    count === 1 ? '1 não lida' : `${count} não lidas`;

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <nav aria-label="Navegação principal">
        <ul class="app-nav">
            <li v-for="item in items" :key="item.title">
                <Link
                    :href="item.href"
                    class="app-nav__link"
                    :class="{ 'is-active': isCurrentOrParentUrl(item.href) }"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    @click="$emit('navigate')"
                >
                    <component :is="item.icon" :size="16" aria-hidden="true" />
                    <span>{{ item.title }}</span>
                    <template v-if="item.badge">
                        <Badge
                            :value="item.badge"
                            class="app-nav__badge"
                            aria-hidden="true"
                        />
                        <span class="visually-hidden">
                            ({{ unreadLabel(item.badge) }})
                        </span>
                    </template>
                </Link>
            </li>
        </ul>
    </nav>
</template>

<style scoped>
.app-nav {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
    margin: 0;
    padding: 0;
    list-style: none;
}

.app-nav__link {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-3);
    padding: var(--cobriva-space-2) var(--cobriva-space-3);
    border-radius: var(--cobriva-radius-md);
    color: var(--cobriva-text-muted);
    font-weight: 500;
    text-decoration: none;
}

.app-nav__badge {
    margin-left: auto;
}

.app-nav__link:hover {
    background: var(--cobriva-surface-muted);
    color: var(--cobriva-text);
}

.app-nav__link:focus-visible {
    outline: 2px solid var(--p-primary-color);
    outline-offset: 2px;
}

.app-nav__link.is-active {
    background: var(--cobriva-brand-tint);
    color: var(--p-primary-color);
}
</style>
