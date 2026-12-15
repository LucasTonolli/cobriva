/**
 * Who a conversation is with: a contact (deleted or not), or a number no
 * contact has ("não cadastrado").
 */
export type ConversationParty = {
    contact_id: number | null;
    name: string | null;
    /** E.164 number. */
    phone: string;
    is_deleted: boolean;
};

export type Conversation = ConversationParty & {
    /** Text of the last message, or its media label and caption. */
    last_message: string;
    /** ISO 8601 moment the last message was received. */
    last_received_at: string;
    unread_count: number;
};

export type InboxMessage = {
    id: number;
    type: string;
    /** Label of a media message, e.g. "Imagem recebida". Null for text. */
    type_label: string | null;
    body: string | null;
    caption: string | null;
    /** ISO 8601 moment the message was received. */
    received_at: string;
    /** Not seen before this conversation was opened. */
    is_new: boolean;
};
