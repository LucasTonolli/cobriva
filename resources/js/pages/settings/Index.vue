<script setup lang="ts">
import Plus from '@primeicons/vue/plus';
import Spinner from '@primeicons/vue/spinner';
import Trash from '@primeicons/vue/trash';
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputMask from 'primevue/inputmask';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import { computed } from 'vue';
import type { HTMLAttributes } from 'vue';
import SettingsController from '@/actions/App/Http/Controllers/Settings/SettingsController';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SectionHeader from '@/components/SectionHeader.vue';

type PixKeyType = 'cpf' | 'cnpj' | 'email' | 'phone' | 'random';

type Settings = {
    pix_key_type: PixKeyType | null;
    pix_key: string | null;
    pix_receiver_name: string | null;
    pix_receiver_city: string | null;
    send_slots: string[];
};

const props = defineProps<{
    settings: Settings;
    pixKeyTypes: { value: PixKeyType; label: string }[];
}>();

const FIRST_SLOT = '09:00';
const LAST_SLOT = '18:00';

/**
 * Input settings for each key type. In masks, 9 is a digit and * is a letter or
 * digit. The server strips the punctuation and validates the key.
 */
const PIX_KEY_INPUTS: Record<
    PixKeyType,
    {
        mask?: string;
        placeholder: string;
        help: string;
        inputmode: HTMLAttributes['inputmode'];
    }
> = {
    cpf: {
        mask: '999.999.999-99',
        placeholder: '000.000.000-00',
        help: 'O CPF cadastrado como chave no seu banco.',
        inputmode: 'numeric',
    },
    cnpj: {
        mask: '**.***.***/****-99',
        placeholder: '00.000.000/0000-00',
        help: 'Aceita também o CNPJ alfanumérico.',
        inputmode: 'text',
    },
    email: {
        placeholder: 'nome@exemplo.com',
        help: 'O e-mail cadastrado como chave no seu banco.',
        inputmode: 'email',
    },
    phone: {
        mask: '(99) 99999-9999',
        placeholder: '(11) 91234-5678',
        help: 'Celular com DDD. O +55 é adicionado automaticamente.',
        inputmode: 'tel',
    },
    random: {
        mask: '********-****-****-****-************',
        placeholder: '123e4567-e89b-12d3-a456-426614174000',
        help: 'A chave aleatória gerada pelo banco.',
        inputmode: 'text',
    },
};

/**
 * The phone is stored in E.164; the mask expects only the area code and number.
 */
const toInputValue = (type: PixKeyType | null, key: string | null): string =>
    type === 'phone' ? (key ?? '').replace(/^\+55/, '') : (key ?? '');

const form = useForm({
    pix_key_type: props.settings.pix_key_type,
    pix_key: toInputValue(props.settings.pix_key_type, props.settings.pix_key),
    pix_receiver_name: props.settings.pix_receiver_name ?? '',
    pix_receiver_city: props.settings.pix_receiver_city ?? '',
    send_slots: [...props.settings.send_slots],
});

const pixKeyInput = computed(() =>
    form.pix_key_type ? PIX_KEY_INPUTS[form.pix_key_type] : undefined,
);

/**
 * Each type has its own format, so a key typed for another type is discarded.
 */
const changePixKeyType = (): void => {
    form.pix_key = '';
    form.clearErrors('pix_key_type', 'pix_key');
};

/**
 * Errors of each send slot come keyed by position (send_slots.0, send_slots.1…).
 */
const slotError = (index: number): string | undefined =>
    (form.errors as Record<string, string | undefined>)[`send_slots.${index}`];

const addSlot = (): void => {
    form.send_slots.push('');
};

const removeSlot = (index: number): void => {
    form.send_slots.splice(index, 1);
    form.clearErrors();
};

const submit = (): void => {
    form.submit(SettingsController.update(), {
        preserveScroll: true,
        onSuccess: (page) => {
            const saved = (page.props as unknown as { settings: Settings })
                .settings;
            form.pix_key = toInputValue(saved.pix_key_type, saved.pix_key);
            form.send_slots = [...saved.send_slots];
            form.defaults();
        },
    });
};
</script>

<template>
    <div>
        <Head title="Configurações" />
        <PageHeader
            title="Configurações"
            description="Dados do recebedor Pix e horários de envio."
        />

        <form class="settings" novalidate @submit.prevent="submit">
            <section class="settings__section">
                <SectionHeader
                    title="Recebedor Pix"
                    description="Usados para gerar o código Pix Copia e Cola de cada cobrança."
                />

                <div class="settings__panel settings__fields">
                    <div class="field">
                        <label id="pix_key_type-label">Tipo de chave</label>
                        <Select
                            v-model="form.pix_key_type"
                            :options="pixKeyTypes"
                            optionLabel="label"
                            optionValue="value"
                            placeholder="Selecione o tipo"
                            fluid
                            ariaLabelledby="pix_key_type-label"
                            :invalid="Boolean(form.errors.pix_key_type)"
                            @change="changePixKeyType"
                        />
                        <InputError :message="form.errors.pix_key_type" />
                    </div>

                    <div class="field">
                        <label for="pix_key">Chave Pix</label>
                        <InputMask
                            v-if="pixKeyInput?.mask"
                            :key="form.pix_key_type ?? ''"
                            id="pix_key"
                            v-model="form.pix_key"
                            :mask="pixKeyInput.mask"
                            :placeholder="pixKeyInput.placeholder"
                            :autoClear="false"
                            fluid
                            :pt="{
                                pcInputText: {
                                    root: {
                                        inputmode: pixKeyInput.inputmode,
                                        autocomplete: 'off',
                                    },
                                },
                            }"
                            aria-describedby="pix_key-help"
                            :invalid="Boolean(form.errors.pix_key)"
                        />
                        <InputText
                            v-else
                            id="pix_key"
                            v-model="form.pix_key"
                            fluid
                            maxlength="77"
                            autocomplete="off"
                            :placeholder="pixKeyInput?.placeholder"
                            :inputmode="pixKeyInput?.inputmode"
                            :disabled="!form.pix_key_type"
                            aria-describedby="pix_key-help"
                            :invalid="Boolean(form.errors.pix_key)"
                        />
                        <small id="pix_key-help" class="text-muted">
                            {{
                                pixKeyInput?.help ??
                                'Escolha primeiro o tipo de chave.'
                            }}
                        </small>
                        <InputError :message="form.errors.pix_key" />
                    </div>

                    <div class="field">
                        <label for="pix_receiver_name">Nome do recebedor</label>
                        <InputText
                            id="pix_receiver_name"
                            v-model="form.pix_receiver_name"
                            fluid
                            maxlength="25"
                            aria-describedby="pix_receiver_name-help"
                            :invalid="Boolean(form.errors.pix_receiver_name)"
                        />
                        <small id="pix_receiver_name-help" class="text-muted">
                            Até 25 caracteres ({{
                                form.pix_receiver_name.length
                            }}/25).
                        </small>
                        <InputError :message="form.errors.pix_receiver_name" />
                    </div>

                    <div class="field">
                        <label for="pix_receiver_city"
                            >Cidade do recebedor</label
                        >
                        <InputText
                            id="pix_receiver_city"
                            v-model="form.pix_receiver_city"
                            fluid
                            maxlength="15"
                            aria-describedby="pix_receiver_city-help"
                            :invalid="Boolean(form.errors.pix_receiver_city)"
                        />
                        <small id="pix_receiver_city-help" class="text-muted">
                            Até 15 caracteres ({{
                                form.pix_receiver_city.length
                            }}/15).
                        </small>
                        <InputError :message="form.errors.pix_receiver_city" />
                    </div>
                </div>
            </section>

            <section class="settings__section">
                <SectionHeader
                    title="Horários de envio"
                    :description="`Horários do dia em que as cobranças podem ser enviadas, entre ${FIRST_SLOT} e ${LAST_SLOT}.`"
                />

                <div class="settings__panel stack">
                    <ul class="settings__slots">
                        <li
                            v-for="(_, index) in form.send_slots"
                            :key="index"
                            class="field"
                        >
                            <div class="field-row">
                                <label
                                    :for="`send_slot_${index}`"
                                    class="visually-hidden"
                                >
                                    Horário {{ index + 1 }}
                                </label>
                                <InputText
                                    :id="`send_slot_${index}`"
                                    v-model="form.send_slots[index]"
                                    type="time"
                                    :min="FIRST_SLOT"
                                    :max="LAST_SLOT"
                                    step="60"
                                    fluid
                                    class="tabular-nums"
                                    :invalid="Boolean(slotError(index))"
                                />
                                <Button
                                    type="button"
                                    variant="text"
                                    severity="secondary"
                                    :aria-label="`Remover horário ${index + 1}`"
                                    @click="removeSlot(index)"
                                >
                                    <Trash aria-hidden="true" />
                                </Button>
                            </div>
                            <InputError :message="slotError(index)" />
                        </li>
                    </ul>

                    <InputError :message="form.errors.send_slots" />

                    <div>
                        <Button
                            type="button"
                            variant="outlined"
                            severity="secondary"
                            @click="addSlot"
                        >
                            <Plus aria-hidden="true" />
                            Adicionar horário
                        </Button>
                    </div>
                </div>
            </section>

            <div class="settings__actions">
                <Button type="submit" :disabled="form.processing">
                    <Spinner
                        v-if="form.processing"
                        class="icon-spin"
                        aria-hidden="true"
                    />
                    Salvar configurações
                </Button>
            </div>
        </form>
    </div>
</template>

<style scoped>
.settings {
    display: flex;
    flex-direction: column;
    gap: var(--cobriva-space-8);
}

/* Section title on the left, fields on the right; stacked on small screens. */
.settings__section {
    display: grid;
    gap: var(--cobriva-space-4);
}

.settings__panel {
    padding: var(--cobriva-space-6);
    border: 1px solid var(--cobriva-border);
    border-radius: var(--cobriva-radius-lg);
    background: var(--cobriva-surface);
}

.settings__fields {
    display: grid;
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
}

.settings__slots {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr));
    gap: var(--cobriva-space-3) var(--cobriva-space-4);
    margin: 0;
    padding: 0;
    list-style: none;
}

.settings__actions {
    display: flex;
    justify-content: flex-end;
}

@media (min-width: 40rem) {
    .settings__fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 64rem) {
    .settings__section {
        grid-template-columns: minmax(0, 18rem) minmax(0, 1fr);
        gap: var(--cobriva-space-8);
    }
}
</style>
