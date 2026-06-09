<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction; 
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; // Untuk logging jika diperlukan
use Midtrans\Notification; 

class MidtransWebhookController extends Controller
{
    public function midtransHandler(Request $request)
    {
        try {
            // 1. Ambil data notifikasi masuk dari Midtrans
            $notif = new Notification();

            $transactionStatus = $notif->transaction_status;
            $orderId = $notif->order_id;

            // 2. Cari transaksi berdasarkan order_id di database
            $transaction = WalletTransaction::where('order_id', $orderId)->first();

            if (!$transaction) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data transaksi tidak ditemukan di database.'
                ], 404);
            }

            // 3. Logika Update Status jika pembayaran berhasil
            if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {
                
                // FIX: Gunakan perbandingan kolom 'is_paid' (bukan ->status)
                if ((int)$transaction->is_paid !== 1) {
                    
                    // Ubah status pembayaran menjadi 1 (Sukses) di database
                    $transaction->update([
                        'is_paid' => 1 
                    ]);

                    // Tambahkan nominal uang ke saldo Dompet (Wallet) si User
                    $wallet = Wallet::where('user_id', $transaction->user_id)->first();
                    if ($wallet) {
                        $wallet->increment('balance', $transaction->amount);
                    }
                }

            } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
                // Jika pembayaran gagal/kedaluwarsa, pastikan tetap 0 (false)
                $transaction->update([
                    'is_paid' => 0
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Webhook Midtrans berhasil diproses dengan aman.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }
}