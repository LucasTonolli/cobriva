<?php

namespace App\Http\Controllers\Settings;

use App\Enums\PixKeyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SettingsUpdateRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * Show the Pix receiver and send slot settings.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Index', [
            'settings' => Setting::current()->only([
                'pix_key_type',
                'pix_key',
                'pix_receiver_name',
                'pix_receiver_city',
                'send_slots',
            ]),
            'pixKeyTypes' => PixKeyType::options(),
        ]);
    }

    /**
     * Update the Pix receiver and send slot settings.
     */
    public function update(SettingsUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $sendSlots = $validated['send_slots'];
        sort($sendSlots);

        Setting::current()->update([
            ...$validated,
            'send_slots' => $sendSlots,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return back();
    }
}
