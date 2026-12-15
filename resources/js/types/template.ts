import type { Option } from '@/types/charge';

export type MessageTemplateStatus =
    | 'rascunho'
    | 'em_analise'
    | 'aprovado'
    | 'rejeitado'
    | 'pausado';

export type MessageTemplate = {
    id: number;
    name: string;
    version: number;
    body: string;
    status: Option<MessageTemplateStatus>;
    meta_category: string | null;
    /** Meta classified the template outside the utility category. */
    has_changed_category: boolean;
    rejection_reason: string | null;
    is_active: boolean;
    submitted_at: string | null;
    approved_at: string | null;
    can_edit: boolean;
    can_submit: boolean;
    can_refresh: boolean;
    can_activate: boolean;
};
