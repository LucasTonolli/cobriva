<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\InboundMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only inbox of the messages received on the WhatsApp number, grouped
 * by contact, with unknown numbers as "não cadastrado". There is no reply.
 */
class InboxController extends Controller
{
    /**
     * List the conversations, the most recent first, each with its last
     * message and unread count.
     */
    public function index(): Response
    {
        $groups = InboundMessage::query()
            ->toBase()
            ->selectRaw('contact_id')
            ->selectRaw('case when contact_id is null then from_phone end as phone')
            ->selectRaw('max(received_at) as last_received_at')
            ->selectRaw('(array_agg(id order by received_at desc, id desc))[1] as last_message_id')
            ->selectRaw('count(*) filter (where seen_at is null) as unread_count')
            ->groupBy('contact_id')
            ->groupByRaw('case when contact_id is null then from_phone end')
            ->orderByDesc('last_received_at')
            ->get();

        $contacts = Contact::withTrashed()->whereIn('id', $groups->pluck('contact_id')->filter())->get()->keyBy('id');
        $lastMessages = InboundMessage::query()->whereIn('id', $groups->pluck('last_message_id'))->get()->keyBy('id');

        return Inertia::render('inbox/Index', [
            'conversations' => $groups->map(function (object $group) use ($contacts, $lastMessages): array {
                /** @var InboundMessage $lastMessage */
                $lastMessage = $lastMessages->get($group->last_message_id);

                return [
                    ...$this->conversation($group->contact_id === null ? null : $contacts->get($group->contact_id), $lastMessage->from_phone),
                    'last_message' => $lastMessage->preview(),
                    'last_received_at' => $lastMessage->received_at->toIso8601String(),
                    'unread_count' => (int) $group->unread_count,
                ];
            })->values(),
        ]);
    }

    /**
     * Show the conversation of a contact, deleted or not, and mark it as seen.
     */
    public function contact(Contact $contact): Response
    {
        return $this->show($this->conversation($contact, $contact->phone), $contact->inboundMessages()->getQuery());
    }

    /**
     * Show the conversation of a number no contact has, and mark it as seen.
     */
    public function unregistered(string $phone): Response
    {
        $messages = InboundMessage::query()->unlinkedFrom('+'.$phone);

        abort_unless($messages->exists(), 404);

        return $this->show($this->conversation(null, '+'.$phone), $messages);
    }

    /**
     * Render a conversation in chronological order, flagging the messages not
     * seen before, then mark them as seen.
     *
     * @param  array{contact_id: int|null, name: string|null, phone: string, is_deleted: bool}  $conversation
     * @param  Builder<InboundMessage>  $messages
     */
    private function show(array $conversation, Builder $messages): Response
    {
        $list = $messages->clone()->orderBy('received_at')->orderBy('id')->get();

        InboundMessage::markSeen($messages);

        return Inertia::render('inbox/Show', [
            'conversation' => $conversation,
            'messages' => $this->messages($list),
        ]);
    }

    /**
     * @param  Collection<int, InboundMessage>  $messages
     * @return list<array{id: int, type: string, type_label: string|null, body: string|null, caption: string|null, received_at: string, is_new: bool}>
     */
    private function messages(Collection $messages): array
    {
        return array_values($messages->map(fn (InboundMessage $message): array => [
            'id' => $message->id,
            'type' => $message->type,
            'type_label' => $message->typeLabel(),
            'body' => $message->body,
            'caption' => $message->caption,
            'received_at' => $message->received_at->toIso8601String(),
            'is_new' => $message->seen_at === null,
        ])->all());
    }

    /**
     * Who a conversation is with: a contact, or a number no contact has.
     *
     * @return array{contact_id: int|null, name: string|null, phone: string, is_deleted: bool}
     */
    private function conversation(?Contact $contact, string $phone): array
    {
        return [
            'contact_id' => $contact?->id,
            'name' => $contact?->name,
            'phone' => $contact === null ? $phone : $contact->phone,
            'is_deleted' => $contact?->trashed() ?? false,
        ];
    }
}
