import type { Option } from '@/types/charge';

export type WebhookEventStatus = 'processado' | 'pendente' | 'erro';

export type WebhookEventSummary = {
    id: number;
    type_label: string;
    status: Option<WebhookEventStatus>;
    /** ISO 8601 moment the webhook was received. */
    received_at: string;
};

export type WebhookEvent = WebhookEventSummary & {
    /** Raw fields of the changes, e.g. "messages". */
    type: string;
    processed_at: string | null;
    error: string | null;
    payload: Record<string, unknown>;
};

/**
 * A page of results as Laravel's length-aware paginator serializes it.
 */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
};
