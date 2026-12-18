<script setup lang="ts">
import Ban from '@primeicons/vue/ban';
import Check from '@primeicons/vue/check';
import LinkIcon from '@primeicons/vue/link';
import Plus from '@primeicons/vue/plus';
import Send from '@primeicons/vue/send';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import { computed, ref } from 'vue';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import ChargeStatusTag from '@/components/ChargeStatusTag.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { useChargeActions } from '@/composables/useChargeActions';
import { useCopyWithToast } from '@/composables/useCopyWithToast';
import { formatDate, formatMoney } from '@/lib/format';
import type {
    Charge,
    ChargeSendStatus,
    ChargeStatus,
    Option,
} from '@/types/charge';

type Filters = {
    status: ChargeStatus | null;
    send_status: ChargeSendStatus | null;
};

const props = defineProps<{
    charges: Charge[];
    filters: Filters;
    statusOptions: Option<ChargeStatus>[];
    sendStatusOptions: Option<ChargeSendStatus>[];
}>();

const selectedStatus = ref<ChargeStatus | null>(props.filters.status);
const selectedSendStatus = ref<ChargeSendStatus | null>(
    props.filters.send_status,
);

const isFiltered = computed(
    () => props.filters.status !== null || props.filters.send_status !== null,
);

const { confirmPay, confirmCancel, confirmSendNow } = useChargeActions();

const { copy } = useCopyWithToast();

const copyLink = (charge: Charge): Promise<void> =>
    copy(charge.public_url, 'Link da cobrança copiado.');

const applyFilters = (): void => {
    const query: Record<string, string> = {};

    if (selectedStatus.value) {
        query.status = selectedStatus.value;
    }

    if (selectedSendStatus.value) {
        query.send_status = selectedSendStatus.value;
    }

    router.visit(ChargeController.index({ query }), { preserveState: true });
};
</script>

<template>
    <div>
        <Head title="Cobranças" />
        <PageHeader
            title="Cobranças"
            description="Cobranças agendadas, enviadas e pagas."
        />

        <div class="charges__toolbar">
            <div class="charges__filters">
                <Select
                    v-model="selectedStatus"
                    :options="statusOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Todos os estados"
                    showClear
                    ariaLabel="Filtrar por estado financeiro"
                    @change="applyFilters"
                />
                <Select
                    v-model="selectedSendStatus"
                    :options="sendStatusOptions"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Todos os envios"
                    showClear
                    ariaLabel="Filtrar por estado de envio"
                    @change="applyFilters"
                />
            </div>
            <Button asChild v-slot="slotProps">
                <Link
                    :href="ChargeController.create()"
                    :class="slotProps.class"
                >
                    <Plus aria-hidden="true" />
                    Nova cobrança
                </Link>
            </Button>
        </div>

        <EmptyState
            v-if="charges.length === 0"
            :message="
                isFiltered
                    ? 'Nenhuma cobrança com esses filtros.'
                    : 'Nenhuma cobrança por aqui ainda.'
            "
        />

        <div v-else class="charges__panel">
            <DataTable :value="charges" dataKey="id">
                <Column header="Descrição">
                    <template #body="{ data }">
                        <Link
                            :href="ChargeController.show((data as Charge).id)"
                            class="charges__link"
                        >
                            {{ (data as Charge).description }}
                        </Link>
                        <Tag
                            v-if="(data as Charge).pix_key"
                            value="Chave específica"
                            severity="warn"
                            class="charges__key-tag"
                        />
                    </template>
                </Column>
                <Column header="Contato">
                    <template #body="{ data }">
                        {{ (data as Charge).contact.name }}
                        <span
                            v-if="(data as Charge).contact.is_deleted"
                            class="text-muted"
                        >
                            (excluído)
                        </span>
                    </template>
                </Column>
                <Column header="Valor" class="charges__numeric">
                    <template #body="{ data }">
                        <span class="tabular-nums">
                            {{ formatMoney((data as Charge).amount_cents) }}
                        </span>
                    </template>
                </Column>
                <Column header="Vencimento">
                    <template #body="{ data }">
                        <span class="tabular-nums">
                            {{ formatDate((data as Charge).due_date) }}
                        </span>
                    </template>
                </Column>
                <Column header="Envio">
                    <template #body="{ data }">
                        <span class="tabular-nums">
                            {{ formatDate((data as Charge).send_date) }}
                            {{ (data as Charge).send_slot }}
                        </span>
                    </template>
                </Column>
                <Column header="Estado">
                    <template #body="{ data }">
                        <ChargeStatusTag :status="(data as Charge).status" />
                    </template>
                </Column>
                <Column header="Estado do envio">
                    <template #body="{ data }">
                        <ChargeStatusTag
                            :status="(data as Charge).send_status"
                        />
                    </template>
                </Column>
                <Column header="Ações" class="charges__actions-column">
                    <template #body="{ data }">
                        <Button
                            v-if="(data as Charge).can_send_now"
                            v-tooltip.both.top="'Enviar agora'"
                            type="button"
                            variant="text"
                            :aria-label="`Enviar agora a cobrança ${(data as Charge).description}`"
                            @click="confirmSendNow(data as Charge)"
                        >
                            <Send aria-hidden="true" />
                        </Button>
                        <Button
                            v-if="(data as Charge).can_pay"
                            v-tooltip.both.top="'Marcar como paga'"
                            type="button"
                            variant="text"
                            severity="success"
                            :aria-label="`Marcar como paga a cobrança ${(data as Charge).description}`"
                            @click="confirmPay(data as Charge)"
                        >
                            <Check aria-hidden="true" />
                        </Button>
                        <Button
                            v-if="(data as Charge).can_cancel"
                            v-tooltip.both.top="'Cancelar'"
                            type="button"
                            variant="text"
                            severity="danger"
                            :aria-label="`Cancelar a cobrança ${(data as Charge).description}`"
                            @click="confirmCancel(data as Charge)"
                        >
                            <Ban aria-hidden="true" />
                        </Button>
                        <Button
                            v-tooltip.both.top="'Copiar link'"
                            type="button"
                            variant="text"
                            severity="secondary"
                            :aria-label="`Copiar link da cobrança ${(data as Charge).description}`"
                            @click="copyLink(data as Charge)"
                        >
                            <LinkIcon aria-hidden="true" />
                        </Button>
                    </template>
                </Column>
            </DataTable>
        </div>
    </div>
</template>

<style scoped>
.charges__toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    margin-bottom: var(--cobriva-space-4);
}

.charges__filters {
    display: flex;
    flex-wrap: wrap;
    gap: var(--cobriva-space-2);
}

.charges__panel {
    overflow-x: auto;
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.charges__link {
    font-weight: 500;
}

.charges__key-tag {
    margin-left: var(--cobriva-space-2);
}

:deep(.charges__actions-column) {
    width: 1%;
    text-align: right;
    white-space: nowrap;
}

:deep(.charges__numeric) {
    text-align: right;
    white-space: nowrap;
}
</style>
