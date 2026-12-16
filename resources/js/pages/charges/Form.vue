<script setup lang="ts">
import Spinner from '@primeicons/vue/spinner';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import ToggleSwitch from 'primevue/toggleswitch';
import { computed, watch } from 'vue';
import ChargeController from '@/actions/App/Http/Controllers/ChargeController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import PixKeyFields from '@/components/PixKeyFields.vue';
import SectionHeader from '@/components/SectionHeader.vue';
import { fromDateString, toDateString } from '@/lib/format';
import { toPixKeyInputValue } from '@/lib/pixKey';
import type { PixKeyTypeOption } from '@/lib/pixKey';
import { index as contactsIndex } from '@/routes/contacts';
import { index as settingsIndex } from '@/routes/settings';
import type { Charge, ChargeChannel, Option } from '@/types/charge';

const props = defineProps<{
    charge: Charge | null;
    contacts: { id: number; name: string; has_email: boolean }[];
    channels: Option<ChargeChannel>[];
    sendSlots: string[];
    isReceiverConfigured: boolean;
    hasDefaultPixKey: boolean;
    pixKeyTypes: PixKeyTypeOption[];
}>();

const isEditing = computed(() => props.charge !== null);
const title = computed(() =>
    isEditing.value ? 'Editar cobrança' : 'Nova cobrança',
);

const isContactListed = (id: number | undefined): boolean =>
    props.contacts.some((contact) => contact.id === id);

const form = useForm({
    contact_id: isContactListed(props.charge?.contact.id)
        ? (props.charge?.contact.id ?? null)
        : null,
    channel: props.charge?.channel.value ?? ('whatsapp' as ChargeChannel),
    amount: props.charge ? props.charge.amount_cents / 100 : null,
    description: props.charge?.description ?? '',
    due_date: props.charge ? fromDateString(props.charge.due_date) : null,
    send_date: props.charge ? fromDateString(props.charge.send_date) : null,
    send_slot: props.sendSlots.includes(props.charge?.send_slot ?? '')
        ? (props.charge?.send_slot ?? null)
        : null,
    use_specific_pix_key: Boolean(props.charge?.pix_key),
    pix_key_type: props.charge?.pix_key?.type ?? null,
    pix_key: toPixKeyInputValue(
        props.charge?.pix_key?.type ?? null,
        props.charge?.pix_key?.key ?? null,
    ),
});

/**
 * The default key is needed only when the charge does not use its own (RN20).
 */
const isPixMissing = computed(
    () =>
        !props.isReceiverConfigured ||
        (!form.use_specific_pix_key && !props.hasDefaultPixKey),
);

const selectedContact = computed(() =>
    props.contacts.find((contact) => contact.id === form.contact_id),
);

/**
 * The e-mail channel is offered only when the contact has an e-mail (RN16).
 */
const channelOptions = computed(() =>
    props.channels.filter(
        (channel) =>
            channel.value !== 'email' ||
            selectedContact.value?.has_email === true,
    ),
);

watch(channelOptions, (options) => {
    if (!options.some((option) => option.value === form.channel)) {
        form.channel = 'whatsapp';
    }
});

/**
 * The form suggests the due date as the send date, while it is still empty.
 */
watch(
    () => form.due_date,
    (dueDate) => {
        if (dueDate && !form.send_date) {
            form.send_date = dueDate;
        }
    },
);

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const back = computed(() =>
    props.charge
        ? {
              href: ChargeController.show(props.charge.id),
              label: props.charge.description,
          }
        : { href: ChargeController.index(), label: 'Cobranças' },
);

const submit = (): void => {
    form.transform((data) => ({
        contact_id: data.contact_id,
        channel: data.channel,
        // The input works in reais; the server receives integer cents.
        amount_cents:
            data.amount === null ? null : Math.round(data.amount * 100),
        description: data.description,
        due_date: data.due_date ? toDateString(data.due_date) : null,
        send_date: data.send_date ? toDateString(data.send_date) : null,
        send_slot: data.send_slot,
        use_specific_pix_key: data.use_specific_pix_key,
        pix_key_type: data.use_specific_pix_key ? data.pix_key_type : null,
        pix_key: data.use_specific_pix_key ? data.pix_key : null,
    }));

    form.submit(
        props.charge
            ? ChargeController.update(props.charge.id)
            : ChargeController.store(),
    );
};
</script>

<template>
    <div>
        <Head :title="title" />
        <PageHeader
            :title="title"
            :back="back"
            description="O código Pix é gerado com o nome e a cidade do recebedor nas configurações, e com a chave padrão ou uma chave específica."
        />

        <div class="charge-form__notices">
            <Message v-if="isPixMissing" severity="warn">
                Configure o recebedor Pix antes de salvar cobranças.
                <Link :href="settingsIndex()">Ir para as configurações</Link>
            </Message>
            <Message v-if="contacts.length === 0" severity="warn">
                Nenhum contato ativo.
                <Link :href="contactsIndex()">Cadastrar um contato</Link>
            </Message>
            <Message
                v-if="charge && !isContactListed(charge.contact.id)"
                severity="warn"
            >
                O contato {{ charge.contact.name }} foi excluído. Escolha outro
                contato para salvar a cobrança.
            </Message>
            <InputError :message="errors.pix" />
        </div>

        <form class="charge-form" novalidate @submit.prevent="submit">
            <div class="charge-form__panel charge-form__fields">
                <div class="field charge-form__wide">
                    <label id="contact_id-label">Contato</label>
                    <Select
                        v-model="form.contact_id"
                        :options="contacts"
                        optionLabel="name"
                        optionValue="id"
                        placeholder="Selecione o contato"
                        filter
                        fluid
                        ariaLabelledby="contact_id-label"
                        :invalid="Boolean(errors.contact_id)"
                    />
                    <InputError :message="errors.contact_id" />
                </div>

                <div class="field charge-form__wide">
                    <label id="channel-label">Canal de envio</label>
                    <div class="charge-form__channel">
                        <SelectButton
                            v-model="form.channel"
                            :options="channelOptions"
                            optionLabel="label"
                            optionValue="value"
                            :allowEmpty="false"
                            ariaLabelledby="channel-label"
                            :invalid="Boolean(errors.channel)"
                        />
                        <small
                            v-if="selectedContact && !selectedContact.has_email"
                            class="text-muted"
                        >
                            Para enviar por e-mail, cadastre um e-mail no
                            contato.
                        </small>
                    </div>
                    <InputError :message="errors.channel" />
                </div>

                <div class="field charge-form__wide">
                    <label for="description">Descrição</label>
                    <InputText
                        id="description"
                        v-model="form.description"
                        fluid
                        maxlength="255"
                        autocomplete="off"
                        :invalid="Boolean(errors.description)"
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="field">
                    <label for="amount">Valor</label>
                    <InputNumber
                        v-model="form.amount"
                        inputId="amount"
                        mode="currency"
                        currency="BRL"
                        locale="pt-BR"
                        :min="0"
                        fluid
                        :invalid="Boolean(errors.amount_cents)"
                    />
                    <InputError :message="errors.amount_cents" />
                </div>

                <div class="field">
                    <label for="due_date">Vencimento</label>
                    <DatePicker
                        v-model="form.due_date"
                        inputId="due_date"
                        dateFormat="dd/mm/yy"
                        placeholder="dd/mm/aaaa"
                        showIcon
                        fluid
                        :invalid="Boolean(errors.due_date)"
                    />
                    <InputError :message="errors.due_date" />
                </div>

                <div class="field">
                    <label for="send_date">Data de envio</label>
                    <DatePicker
                        v-model="form.send_date"
                        inputId="send_date"
                        dateFormat="dd/mm/yy"
                        placeholder="dd/mm/aaaa"
                        showIcon
                        fluid
                        :invalid="Boolean(errors.send_date)"
                    />
                    <InputError :message="errors.send_date" />
                </div>

                <div class="field">
                    <label id="send_slot-label">Horário de envio</label>
                    <Select
                        v-model="form.send_slot"
                        :options="sendSlots"
                        placeholder="Selecione o horário"
                        fluid
                        ariaLabelledby="send_slot-label"
                        :invalid="Boolean(errors.send_slot)"
                    />
                    <InputError :message="errors.send_slot" />
                </div>
            </div>

            <section class="charge-form__section">
                <SectionHeader
                    title="Chave Pix"
                    description="Por padrão, a cobrança usa a chave das configurações."
                />
                <div class="charge-form__panel charge-form__fields">
                    <div class="field charge-form__wide">
                        <div class="charge-form__switch">
                            <ToggleSwitch
                                v-model="form.use_specific_pix_key"
                                inputId="use_specific_pix_key"
                            />
                            <label for="use_specific_pix_key">
                                Usar uma chave específica nesta cobrança
                            </label>
                        </div>
                    </div>

                    <template v-if="form.use_specific_pix_key">
                        <Message severity="warn" class="charge-form__wide">
                            Use só uma chave sua: o nome e a cidade do recebedor
                            continuam vindo das configurações. Confira a chave
                            antes de salvar.
                        </Message>
                        <PixKeyFields
                            v-model:type="form.pix_key_type"
                            v-model:pixKey="form.pix_key"
                            :types="pixKeyTypes"
                            :typeError="errors.pix_key_type"
                            :keyError="errors.pix_key"
                            idPrefix="specific_pix_key"
                            @typeChange="
                                form.clearErrors('pix_key_type', 'pix_key')
                            "
                        />
                    </template>
                </div>
            </section>

            <div class="charge-form__actions">
                <Button
                    asChild
                    variant="outlined"
                    severity="secondary"
                    v-slot="slotProps"
                >
                    <Link :href="back.href" :class="slotProps.class">
                        Cancelar
                    </Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <Spinner
                        v-if="form.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Salvar cobrança
                </Button>
            </div>
        </form>
    </div>
</template>

<style scoped>
.charge-form {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-6);
    max-width: 48rem;
}

.charge-form__notices {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-2);
    max-width: 48rem;
    margin-bottom: var(--cobriva-space-4);
}

.charge-form__notices:empty {
    display: none;
}

.charge-form__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.charge-form__fields {
    display: grid;
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
}

.charge-form__section {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-4);
}

.charge-form__channel {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--cobriva-space-3);
}

.charge-form__switch {
    display: flex;
    align-items: center;
    gap: var(--cobriva-space-3);
}

.charge-form__actions {
    display: flex;
    justify-content: flex-end;
    gap: var(--cobriva-space-2);
}

@media (min-width: 40rem) {
    .charge-form__fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .charge-form__wide {
        grid-column: 1 / -1;
    }
}
</style>
