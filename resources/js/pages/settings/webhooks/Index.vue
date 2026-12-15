<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Paginator from 'primevue/paginator';
import type { PageState } from 'primevue/paginator';
import Select from 'primevue/select';
import { computed, ref } from 'vue';
import SettingsController from '@/actions/App/Http/Controllers/Settings/SettingsController';
import WebhookEventController from '@/actions/App/Http/Controllers/Settings/WebhookEventController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import WebhookEventStatusTag from '@/components/WebhookEventStatusTag.vue';
import { formatDateTime } from '@/lib/format';
import type { Option } from '@/types/charge';
import type {
    Paginated,
    WebhookEventStatus,
    WebhookEventSummary,
} from '@/types/webhook';

const props = defineProps<{
    events: Paginated<WebhookEventSummary>;
    filters: { status: WebhookEventStatus | null };
    statusOptions: Option<WebhookEventStatus>[];
}>();

const selectedStatus = ref<WebhookEventStatus | null>(props.filters.status);

const first = computed(
    () => (props.events.current_page - 1) * props.events.per_page,
);

const visit = (page: number): void => {
    const query: Record<string, string | number> = {};

    if (selectedStatus.value) {
        query.status = selectedStatus.value;
    }

    if (page > 1) {
        query.page = page;
    }

    router.visit(WebhookEventController.index({ query }), {
        preserveState: true,
    });
};

const changePage = (event: PageState): void => visit(event.page + 1);
</script>

<template>
    <div>
        <Head title="Log de webhooks" />
        <PageHeader
            title="Log de webhooks"
            description="Webhooks recebidos da Meta nos últimos 30 dias, para depuração."
        />

        <div class="webhooks__toolbar">
            <Select
                v-model="selectedStatus"
                :options="statusOptions"
                optionLabel="label"
                optionValue="value"
                placeholder="Todas as situações"
                showClear
                ariaLabel="Filtrar por situação"
                @change="visit(1)"
            />
            <Link :href="SettingsController.edit()">
                Voltar para as configurações
            </Link>
        </div>

        <EmptyState
            v-if="events.total === 0"
            :message="
                filters.status
                    ? 'Nenhum webhook com essa situação.'
                    : 'Nenhum webhook recebido nos últimos 30 dias.'
            "
        />

        <div v-else class="webhooks__panel">
            <DataTable :value="events.data" dataKey="id">
                <Column header="Recebido em">
                    <template #body="{ data }">
                        <Link
                            :href="
                                WebhookEventController.show(
                                    (data as WebhookEventSummary).id,
                                )
                            "
                            class="webhooks__link tabular-nums"
                        >
                            {{
                                formatDateTime(
                                    (data as WebhookEventSummary).received_at,
                                )
                            }}
                        </Link>
                    </template>
                </Column>
                <Column header="Tipo">
                    <template #body="{ data }">
                        {{ (data as WebhookEventSummary).type_label }}
                    </template>
                </Column>
                <Column header="Situação">
                    <template #body="{ data }">
                        <WebhookEventStatusTag
                            :status="(data as WebhookEventSummary).status"
                        />
                    </template>
                </Column>
            </DataTable>
            <Paginator
                :first="first"
                :rows="events.per_page"
                :totalRecords="events.total"
                :alwaysShow="false"
                template="FirstPageLink PrevPageLink CurrentPageReport NextPageLink LastPageLink"
                currentPageReportTemplate="{first}–{last} de {totalRecords}"
                @page="changePage"
            />
        </div>
    </div>
</template>

<style scoped>
.webhooks__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    margin-bottom: var(--cobriva-space-4);
}

.webhooks__panel {
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.webhooks__link {
    font-weight: 500;
}
</style>
