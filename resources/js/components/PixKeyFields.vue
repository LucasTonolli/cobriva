<script setup lang="ts">
import InputMask from 'primevue/inputmask';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { PIX_KEY_INPUTS } from '@/lib/pixKey';
import type { PixKeyType, PixKeyTypeOption } from '@/lib/pixKey';

/**
 * Pix key type and key, with the mask, placeholder and help of the chosen type.
 * Changing the type discards the key typed for the previous one.
 */
const props = withDefaults(
    defineProps<{
        types: PixKeyTypeOption[];
        typeError?: string;
        keyError?: string;
        idPrefix?: string;
    }>(),
    { typeError: undefined, keyError: undefined, idPrefix: 'pix_key' },
);

const type = defineModel<PixKeyType | null>('type', { required: true });
const key = defineModel<string>('pixKey', { required: true });

const emit = defineEmits<{ typeChange: [] }>();

const input = computed(() =>
    type.value ? PIX_KEY_INPUTS[type.value] : undefined,
);

const ids = computed(() => ({
    typeLabel: `${props.idPrefix}_type-label`,
    key: props.idPrefix,
    help: `${props.idPrefix}-help`,
}));

const changeType = (): void => {
    key.value = '';
    emit('typeChange');
};
</script>

<template>
    <div class="pix-key-fields">
        <div class="field">
            <label :id="ids.typeLabel">Tipo de chave</label>
            <Select
                v-model="type"
                :options="types"
                optionLabel="label"
                optionValue="value"
                placeholder="Selecione o tipo"
                fluid
                :ariaLabelledby="ids.typeLabel"
                :invalid="Boolean(typeError)"
                @change="changeType"
            />
            <InputError :message="typeError" />
        </div>

        <div class="field">
            <label :for="ids.key">Chave Pix</label>
            <InputMask
                v-if="input?.mask"
                :key="type ?? ''"
                :id="ids.key"
                v-model="key"
                :mask="input.mask"
                :placeholder="input.placeholder"
                :autoClear="false"
                fluid
                :pt="{
                    pcInputText: {
                        root: {
                            inputmode: input.inputmode,
                            autocomplete: 'off',
                        },
                    },
                }"
                :aria-describedby="ids.help"
                :invalid="Boolean(keyError)"
            />
            <InputText
                v-else
                :id="ids.key"
                v-model="key"
                fluid
                maxlength="77"
                autocomplete="off"
                :placeholder="input?.placeholder"
                :inputmode="input?.inputmode"
                :disabled="!type"
                :aria-describedby="ids.help"
                :invalid="Boolean(keyError)"
            />
            <small :id="ids.help" class="text-muted">
                {{ input?.help ?? 'Escolha primeiro o tipo de chave.' }}
            </small>
            <InputError :message="keyError" />
        </div>
    </div>
</template>

<style scoped>
.pix-key-fields {
    display: grid;
    grid-column: 1 / -1;
    gap: var(--cobriva-space-5) var(--cobriva-space-4);
}

@media (min-width: 40rem) {
    .pix-key-fields {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
