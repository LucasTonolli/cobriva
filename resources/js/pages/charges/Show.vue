<script setup lang="ts">
import Ban from '@primeicons/vue/ban';
import Check from '@primeicons/vue/check';
import Copy from '@primeicons/vue/copy';
import ExternalLink from '@primeicons/vue/external-link';
import Pencil from '@primeicons/vue/pencil';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Textarea from 'primevue/textarea';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import PublicChargeController from '@/actions/App/Http/Controllers/PublicChargeController';
import ChargeStatusTag from '@/components/ChargeStatusTag.vue';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import { copyToClipboard } from '@/lib/clipboard';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';
import type { ChargeWithPix } from '@/types/charge';

const props = defineProps<{
    charge: ChargeWithPix;
}>();

const confirm = useConfirm();
const toast = useToast();

const copyPix = async (): Promise<void> => {
    const isCopied = await copyToClipboard(props.charge.pix_payload);

    toast.add(
        isCopied
            ? {
                  severity: 'success',
                  summary: 'Código Pix copiado.',
                  life: 3000,
              }
            : {
                  severity: 'error',
                  summary:
                      'Não foi possível copiar. Selecione o código e copie manualmente.',
                  life: 4000,
              },
    );
};

const confirmPay = (): void => {
    confirm.require({
        header: 'Marcar como paga',
        message: `Confirmar o pagamento de ${formatMoney(props.charge.amount_cents)} por ${props.charge.contact.name}? Esta ação não pode ser desfeita.`,
        rejectProps: {
            label: 'Voltar',
            severity: 'secondary',
            variant: 'outlined',
        },
        acceptProps: { label: 'Marcar como paga' },
        accept: () => {
            router.visit(ChargeController.pay(props.charge.id), {
                preserveScroll: true,
            });
        },
    });
};

const confirmCancel = (): void => {
    confirm.require({
        header: 'Cancelar cobrança',
        message:
            'Cancelar esta cobrança? Ela não será enviada, e a ação não pode ser desfeita.',
        rejectProps: {
            label: 'Voltar',
            severity: 'secondary',
            variant: 'outlined',
        },
        acceptProps: { label: 'Cancelar cobrança', severity: 'danger' },
        accept: () => {
            router.visit(ChargeController.cancel(props.charge.id), {
                preserveScroll: true,
            });
        },
    });
};
</script>

<template>
    <div>
        <Head :title="charge.description" />
        <PageHeader :title="charge.description" />

        <div class="charge__actions">
            <div class="charge__links">
                <Link :href="ChargeController.index()"
                    >Voltar para a lista</Link
                >
                <a
                    :href="PublicChargeController.url(charge.public_token)"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <ExternalLink
                        aria-hidden="true"
                        class="charge__link-icon"
                    />
                    Ver página pública
                    <span class="visually-hidden">(abre em nova aba)</span>
                </a>
            </div>
            <div class="charge__buttons">
                <Button
                    v-if="charge.can_edit"
                    asChild
                    variant="outlined"
                    severity="secondary"
                    v-slot="slotProps"
                >
                    <Link
                        :href="ChargeController.edit(charge.id)"
                        :class="slotProps.class"
                    >
                        <Pencil aria-hidden="true" />
                        Editar
                    </Link>
                </Button>
                <Button
                    v-if="charge.can_cancel"
                    type="button"
                    variant="outlined"
                    severity="danger"
                    @click="confirmCancel"
                >
                    <Ban aria-hidden="true" />
                    Cancelar
                </Button>
                <Button v-if="charge.can_pay" type="button" @click="confirmPay">
                    <Check aria-hidden="true" />
                    Marcar como paga
                </Button>
            </div>
        </div>

        <div class="charge">
            <section class="charge__panel">
                <dl class="charge__details">
                    <div>
                        <dt>Contato</dt>
                        <dd>
                            {{ charge.contact.name }}
                            <span
                                v-if="charge.contact.is_deleted"
                                class="text-muted"
                            >
                                (excluído)
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>Valor</dt>
                        <dd class="tabular-nums">
                            {{ formatMoney(charge.amount_cents) }}
                        </dd>
                    </div>
                    <div>
                        <dt>Vencimento</dt>
                        <dd class="tabular-nums">
                            {{ formatDate(charge.due_date) }}
                        </dd>
                    </div>
                    <div>
                        <dt>Envio</dt>
                        <dd class="tabular-nums">
                            {{ formatDate(charge.send_date) }} às
                            {{ charge.send_slot }}
                        </dd>
                    </div>
                    <div>
                        <dt>Estado</dt>
                        <dd><ChargeStatusTag :status="charge.status" /></dd>
                    </div>
                    <div>
                        <dt>Estado do envio</dt>
                        <dd>
                            <ChargeStatusTag :status="charge.send_status" />
                        </dd>
                    </div>
                    <div v-if="charge.paid_at">
                        <dt>Paga em</dt>
                        <dd class="tabular-nums">
                            {{ formatDateTime(charge.paid_at) }}
                        </dd>
                    </div>
                    <div v-if="charge.canceled_at">
                        <dt>Cancelada em</dt>
                        <dd class="tabular-nums">
                            {{ formatDateTime(charge.canceled_at) }}
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="charge__section">
                <SectionHeader
                    title="Pix Copia e Cola"
                    :description="`Código estático com o valor da cobrança. Identificador: ${charge.txid}.`"
                />
                <div class="charge__panel stack">
                    <label for="pix_payload" class="visually-hidden">
                        Código Pix Copia e Cola
                    </label>
                    <Textarea
                        id="pix_payload"
                        :modelValue="charge.pix_payload"
                        readonly
                        autoResize
                        rows="3"
                        fluid
                        class="charge__pix"
                    />
                    <div>
                        <Button type="button" @click="copyPix">
                            <Copy aria-hidden="true" />
                            Copiar código
                        </Button>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.charge {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-8);
    max-width: 48rem;
}

.charge__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--cobriva-space-4);
    max-width: 48rem;
    margin-bottom: var(--cobriva-space-4);
}

.charge__links {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-4);
}

.charge__link-icon {
    width: 0.875rem;
    height: 0.875rem;
    vertical-align: -0.125rem;
}

.charge__buttons {
    display: flex;
    flex-wrap: wrap;
    gap: var(--cobriva-space-2);
}

.charge__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.charge__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.charge__details {
    display: grid;
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
    margin: 0;
}

.charge__details dt {
    color: var(--cobriva-text-muted);
    font-size: 0.75rem;
    line-height: 1rem;
}

.charge__details dd {
    margin: var(--cobriva-space-1) 0 0;
    font-weight: 500;
}

.charge__pix {
    font-family: var(--cobriva-font-mono);
    word-break: break-all;
}

@media (min-width: 40rem) {
    .charge__details {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
