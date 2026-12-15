<script setup lang="ts">
import Check from '@primeicons/vue/check';
import Copy from '@primeicons/vue/copy';
import { Head } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import Textarea from 'primevue/textarea';
import { ref } from 'vue';
import ChargeStatusTag from '@/components/ChargeStatusTag.vue';
import { copyToClipboard } from '@/lib/clipboard';
import { formatDate, formatMoney } from '@/lib/format';
import type { ChargeStatus, Option } from '@/types/charge';

const props = defineProps<{
    charge: {
        receiver_name: string | null;
        description: string;
        amount_cents: number;
        due_date: string;
        status: Option<ChargeStatus>;
    };
    payment: {
        pix_payload: string;
        qr_code_svg: string;
    } | null;
}>();

const copyState = ref<'idle' | 'copied' | 'failed'>('idle');

const copyPix = async (): Promise<void> => {
    if (!props.payment) {
        return;
    }

    copyState.value = (await copyToClipboard(props.payment.pix_payload))
        ? 'copied'
        : 'failed';

    window.setTimeout(() => {
        copyState.value = 'idle';
    }, 3000);
};
</script>

<template>
    <div class="public-charge">
        <Head title="Cobrança" />

        <section class="public-charge__card">
            <header class="public-charge__header">
                <p v-if="charge.receiver_name" class="text-muted">
                    Cobrança de {{ charge.receiver_name }}
                </p>
                <h1>{{ charge.description }}</h1>
            </header>

            <dl class="public-charge__details">
                <div>
                    <dt>Valor</dt>
                    <dd class="public-charge__amount tabular-nums">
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
                    <dt>Situação</dt>
                    <dd><ChargeStatusTag :status="charge.status" /></dd>
                </div>
            </dl>

            <div v-if="payment" class="public-charge__payment">
                <p class="text-muted">
                    Pague com o Pix: leia o QR code no app do seu banco ou use o
                    código Copia e Cola.
                </p>

                <!-- SVG generated on the server from the Pix payload. -->
                <div
                    class="public-charge__qr"
                    role="img"
                    aria-label="QR code do Pix"
                    v-html="payment.qr_code_svg"
                />

                <div class="field">
                    <label for="pix_payload">Pix Copia e Cola</label>
                    <Textarea
                        id="pix_payload"
                        :modelValue="payment.pix_payload"
                        readonly
                        autoResize
                        rows="3"
                        fluid
                        class="public-charge__pix"
                    />
                </div>

                <Button type="button" fluid @click="copyPix">
                    <Check v-if="copyState === 'copied'" aria-hidden="true" />
                    <Copy v-else aria-hidden="true" />
                    {{
                        copyState === 'copied'
                            ? 'Código copiado'
                            : 'Copiar código'
                    }}
                </Button>
                <p
                    class="public-charge__feedback"
                    :class="{ 'field-error': copyState === 'failed' }"
                    aria-live="polite"
                >
                    <template v-if="copyState === 'failed'">
                        Não foi possível copiar. Selecione o código e copie
                        manualmente.
                    </template>
                </p>
            </div>

            <Message
                v-else-if="charge.status.value === 'paga'"
                severity="success"
            >
                Cobrança paga. Obrigado!
            </Message>
            <Message v-else severity="secondary">
                Cobrança cancelada. Nenhum pagamento é necessário.
            </Message>
        </section>
    </div>
</template>

<style scoped>
.public-charge {
    width: 100%;
}

.public-charge__card {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-6);
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.public-charge__header {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-1);
}

.public-charge__header h1 {
    font-size: 1.25rem;
    line-height: 1.75rem;
}

.public-charge__details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--cobriva-space-4);
    margin: 0;
}

.public-charge__details dt {
    color: var(--cobriva-text-muted);
    font-size: 0.75rem;
    line-height: 1rem;
}

.public-charge__details dd {
    margin: var(--cobriva-space-1) 0 0;
    font-weight: 500;
}

.public-charge__amount {
    font-family: var(--cobriva-font-heading);
    font-size: 1.5rem;
    line-height: 2rem;
    font-weight: 700;
}

.public-charge__payment {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.public-charge__qr {
    align-self: center;
    width: 100%;
    max-width: 16rem;
    padding: var(--cobriva-space-2);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-md);
    background: #ffffff;
}

.public-charge__qr :deep(svg) {
    display: block;
    width: 100%;
    height: auto;
}

.public-charge__pix {
    font-family: var(--cobriva-font-mono);
    word-break: break-all;
}

.public-charge__feedback {
    min-height: 1rem;
    margin-top: calc(-1 * var(--cobriva-space-2));
}
</style>
