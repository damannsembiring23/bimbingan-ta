<?php

namespace App\Http\Controllers;

use App\Services\Payments\QrisPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menerima notifikasi pembayaran dari Midtrans (Payment Notification URL).
 * Tanpa login & tanpa CSRF, tetapi setiap notifikasi diverifikasi dengan tanda tangan SHA512.
 * Isi di dashboard Midtrans: Settings → Payment → Notification URL = https://domain-anda/webhooks/midtrans
 */
class PaymentWebhookController extends Controller
{
    public function midtrans(Request $request, QrisPaymentService $qris): JsonResponse
    {
        if (! $qris->handleNotification($request->all())) {
            return response()->json(['message' => 'Tanda tangan tidak sah.'], 403);
        }

        return response()->json(['message' => 'OK']);
    }
}
