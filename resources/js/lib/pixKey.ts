import type { HTMLAttributes } from 'vue';

export type PixKeyType = 'cpf' | 'cnpj' | 'email' | 'phone' | 'random';

export type PixKeyTypeOption = { value: PixKeyType; label: string };

export type PixKeyInput = {
    mask?: string;
    placeholder: string;
    help: string;
    inputmode: HTMLAttributes['inputmode'];
};

/**
 * Input settings for each key type. In masks, 9 is a digit and * is a letter or
 * digit. The server strips the punctuation and validates the key.
 */
export const PIX_KEY_INPUTS: Record<PixKeyType, PixKeyInput> = {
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
export const toPixKeyInputValue = (
    type: PixKeyType | null,
    key: string | null,
): string =>
    type === 'phone' ? (key ?? '').replace(/^\+55/, '') : (key ?? '');
