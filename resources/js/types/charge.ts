import type { PixKeyType } from '@/lib/pixKey';

export type ChargeStatus = 'pendente' | 'vencida' | 'paga' | 'cancelada';

export type ChargeSendStatus = 'agendada';

export type Option<T extends string> = { value: T; label: string };

export type Charge = {
    id: number;
    contact: { id: number; name: string; is_deleted: boolean };
    amount_cents: number;
    description: string;
    due_date: string;
    send_date: string;
    send_slot: string;
    scheduled_for: string;
    status: Option<ChargeStatus>;
    send_status: Option<ChargeSendStatus> | null;
    paid_at: string | null;
    canceled_at: string | null;
    /** The specific Pix key of the charge (RN20); null means the default key. */
    pix_key: { type: PixKeyType; type_label: string; key: string } | null;
    public_url: string;
    can_edit: boolean;
    can_pay: boolean;
    can_cancel: boolean;
};

export type ChargeWithPix = Charge & {
    pix_payload: string;
    txid: string;
};
