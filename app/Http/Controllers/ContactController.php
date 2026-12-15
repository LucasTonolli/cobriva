<?php

namespace App\Http\Controllers;

use App\Http\Requests\Contacts\ContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * List the active contacts, or the deleted ones with ?status=deleted.
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status') === 'deleted' ? 'deleted' : 'active';

        $contacts = Contact::query()
            ->when($status === 'deleted', fn ($query) => $query->onlyTrashed())
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'phone', 'email', 'deleted_at']);

        return Inertia::render('contacts/Index', [
            'contacts' => $contacts,
            'status' => $status,
        ]);
    }

    /**
     * Create a contact.
     */
    public function store(ContactRequest $request): RedirectResponse
    {
        Contact::create($request->validated())->claimInboundMessages();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact created.')]);

        return back();
    }

    /**
     * Update a contact.
     */
    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        if ($contact->wasChanged('phone')) {
            $contact->claimInboundMessages();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact updated.')]);

        return back();
    }

    /**
     * Soft delete a contact, keeping its charges and messages (D4).
     */
    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact deleted.')]);

        return back();
    }

    /**
     * Restore a deleted contact, unless another active contact uses its phone.
     */
    public function restore(Contact $contact): RedirectResponse
    {
        if ($contact->hasActivePhoneConflict()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Another active contact already uses this phone.')]);

            return back();
        }

        $contact->restore();
        $contact->claimInboundMessages();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Contact restored.')]);

        return back();
    }
}
