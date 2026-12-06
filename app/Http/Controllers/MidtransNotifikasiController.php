<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhook (HTTP notification) dari Midtrans.
 * 1. Tolak bila signature_key palsu (403).
 * 2. Status TIDAK diambil dari isi kiriman, tetapi dari Status API (sumber kebenaran).
 * 3. Balas 200 agar Midtrans tidak mengirim ulang; balas 500 bila Midtrans sedang tidak bisa dihubungi
 *    supaya Midtrans mencoba lagi nanti.
 * Route ini dikecualikan dari CSRF di bootstrap/app.php.
 */
class MidtransNotifikasiController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans): JsonResponse
    {
        $data = $request->all();

        if (! $midtrans->signatureValid($data)) {
            return response()->json(['pesan' => 'Signature tidak valid.'], 403);
        }

        $pesanan = Pesanan::where('kode_pesanan', $data['order_id'])->first();

        if (! $pesanan) {
            // Misalnya notifikasi uji dari dashboard Midtrans; dibalas 200 agar tidak dikirim ulang
            return response()->json(['pesan' => 'Pesanan tidak dikenal, diabaikan.']);
        }

        try {
            $hasil = $midtrans->sinkronkan($pesanan);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['pesan' => 'Gagal memeriksa status ke Midtrans.'], 500);
        }

        return response()->json(['pesan' => 'OK', 'hasil' => $hasil]);
    }
}
