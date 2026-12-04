<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Webhook dari Midtrans. Isi kiriman tidak dipercaya: status diambil ulang dari Midtrans.
class MidtransNotifikasiController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $orderId = $request->input('order_id');
        $pesanan = $orderId ? Pesanan::where('kode_pesanan', $orderId)->first() : null;

        if ($pesanan) {
            $midtrans->sinkronkan($pesanan);
        }

        return response()->json(['ok' => true]);
    }
}
