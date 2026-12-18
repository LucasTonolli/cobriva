import type { PixKeyType } from '@/lib/pixKey';

export type ChargeStatus = 'pendente' | 'vencida' | 'paga' | 'cancelada';

export type ChargeSendStatus =
    | 'agendada'
    | 'enviada'
    | 'entregue'
    | 'lida'
    | 'falhou';

export type ChargeChannel = 'whatsapp' | 'email';

export type Option<T extends string> = { value: T; label: string };

export type Charge = {
    id: number;
    contact: { id: number; name: string; is_deleted: boolean };
    channel: Option<ChargeChannel>;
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
    /** A pending charge whose latest send attempt failed (RN08). */
    can_resend: boolean;
    /** A pending charge not yet sent, which can be sent ahead of its schedule (RN22). */
    can_send_now: boolean;
};

export type ChargeWithPix = Charge & {
    pix_payload: string;
    txid: string;
    /** Error of the latest send attempt, when it failed. */
    send_error: string | null;
};
