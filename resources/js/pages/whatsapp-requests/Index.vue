<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Paginator from 'primevue/paginator';
import type { PageState } from 'primevue/paginator';
import Select from 'primevue/select';
import { computed, ref } from 'vue';
import WhatsAppApiRequestController from '@/actions/App/Http/Controllers/WhatsAppApiRequestController';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import WhatsAppApiRequestStatusTag from '@/components/WhatsAppApiRequestStatusTag.vue';
import { formatDateTime } from '@/lib/format';
import type { Option } from '@/types/charge';
import type { Paginated } from '@/types/webhook';
import type {
    WhatsAppApiRequestStatus,
    WhatsAppApiRequestSummary,
} from '@/types/whatsapp-request';

const props = defineProps<{
    requests: Paginated<WhatsAppApiRequestSummary>;
    filters: { status: WhatsAppApiRequestStatus | null };
    statusOptions: Option<WhatsAppApiRequestStatus>[];
}>();

const selectedStatus = ref<WhatsAppApiRequestStatus | null>(
    props.filters.status,
);

const first = computed(
    () => (props.requests.current_page - 1) * props.requests.per_page,
);

const visit = (page: number): void => {
    const query: Record<string, string | number> = {};

    if (selectedStatus.value) {
        query.status = selectedStatus.value;
    }

    if (page > 1) {
        query.page = page;
    }

    router.visit(WhatsAppApiRequestController.index({ query }), {
        preserveState: true,
    });
};

const changePage = (event: PageState): void => visit(event.page + 1);
</script>

<template>
    <div>
        <Head title="Log da Cloud API" />
        <PageHeader
            title="Log da Cloud API"
            description="Requisições enviadas à Meta nos últimos 30 dias, para depuração."
        />

        <div class="api-requests__toolbar">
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
        </div>

        <EmptyState
            v-if="requests.total === 0"
            :message="
                filters.status
                    ? 'Nenhuma requisição com essa situação.'
                    : 'Nenhuma requisição enviada nos últimos 30 dias.'
            "
        />

        <div v-else class="api-requests__panel">
            <DataTable :value="requests.data" dataKey="id">
                <Column header="Enviada em">
                    <template #body="{ data }">
                        <Link
                            :href="
                                WhatsAppApiRequestController.show(
                                    (data as WhatsAppApiRequestSummary).id,
                                )
                            "
                            class="api-requests__link tabular-nums"
                        >
                            {{
                                formatDateTime(
                                    (data as WhatsAppApiRequestSummary).sent_at,
                                )
                            }}
                        </Link>
                    </template>
                </Column>
                <Column header="Operação">
                    <template #body="{ data }">
                        {{
                            (data as WhatsAppApiRequestSummary).operation_label
                        }}
                    </template>
                </Column>
                <Column header="Endpoint">
                    <template #body="{ data }">
                        <code class="api-requests__endpoint"
                            >{{ (data as WhatsAppApiRequestSummary).method }}
                            {{
                                (data as WhatsAppApiRequestSummary).endpoint
                            }}</code
                        >
                    </template>
                </Column>
                <Column header="HTTP">
                    <template #body="{ data }">
                        <span class="tabular-nums">{{
                            (data as WhatsAppApiRequestSummary).status_code ??
                            '—'
                        }}</span>
                    </template>
                </Column>
                <Column header="Duração">
                    <template #body="{ data }">
                        <span class="tabular-nums"
                            >{{
                                (data as WhatsAppApiRequestSummary).duration_ms
                            }}
                            ms</span
                        >
                    </template>
                </Column>
                <Column header="Situação">
                    <template #body="{ data }">
                        <WhatsAppApiRequestStatusTag
                            :status="(data as WhatsAppApiRequestSummary).status"
                        />
                    </template>
                </Column>
            </DataTable>
            <Paginator
                :first="first"
                :rows="requests.per_page"
                :totalRecords="requests.total"
                :alwaysShow="false"
                template="FirstPageLink PrevPageLink CurrentPageReport NextPageLink LastPageLink"
                currentPageReportTemplate="{first}–{last} de {totalRecords}"
                @page="changePage"
            />
        </div>
    </div>
</template>

<style scoped>
.api-requests__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    margin-bottom: var(--cobriva-space-4);
}

.api-requests__panel {
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.api-requests__link {
    font-weight: 500;
}

.api-requests__endpoint {
    font-family: var(--cobriva-font-mono);
    font-size: 0.8125rem;
    word-break: break-all;
}
</style>
