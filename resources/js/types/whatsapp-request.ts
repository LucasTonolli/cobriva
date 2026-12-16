import type { Option } from '@/types/charge';

export type WhatsAppApiRequestStatus = 'sucesso' | 'erro' | 'sem_resposta';

export type WhatsAppApiRequestSummary = {
    id: number;
    operation_label: string;
    method: string;
    /** Graph API path, without the base URL and the version. */
    endpoint: string;
    /** Null when Meta could not be reached. */
    status_code: number | null;
    duration_ms: number;
    status: Option<WhatsAppApiRequestStatus>;
    /** ISO 8601 moment the request was sent. */
    sent_at: string;
};

export type WhatsAppApiRequest = WhatsAppApiRequestSummary & {
    operation: string;
    error: string | null;
    request_body: Record<string, unknown> | null;
    response_body: Record<string, unknown> | null;
};

/**
 * What Meta returned about the configured number and account in the connection test.
 */
export type ConnectionCheck = {
    display_phone_number: string;
    verified_name: string;
    quality_rating: string | null;
    business_account_name: string;
};
