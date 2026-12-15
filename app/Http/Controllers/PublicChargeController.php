<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Setting;
use App\Support\PixQrCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublicChargeController extends Controller
{
    /**
     * Show the public page of a charge (RN18). It never exposes the contact's
     * data, and an unknown token gets a neutral page that does not reveal
     * whether the charge exists.
     */
    public function __invoke(Request $request, string $token): Response|SymfonyResponse
    {
        $charge = Charge::query()->where('public_token', $token)->first();

        if ($charge === null) {
            return Inertia::render('public/ChargeNotFound')
                ->toResponse($request)
                ->setStatusCode(SymfonyResponse::HTTP_NOT_FOUND);
        }

        $status = $charge->status();

        return Inertia::render('public/Charge', [
            'charge' => [
                'receiver_name' => Setting::current()->pix_receiver_name,
                'description' => $charge->description,
                'amount_cents' => $charge->amount_cents,
                'due_date' => $charge->due_date->toDateString(),
                'status' => ['value' => $status->value, 'label' => $status->label()],
            ],
            // Pending and overdue charges can still be paid; paid and canceled ones show only the notice.
            'payment' => $charge->isPending() ? [
                'pix_payload' => $charge->pix_payload,
                'qr_code_svg' => PixQrCode::svg($charge->pix_payload),
            ] : null,
        ]);
    }
}
