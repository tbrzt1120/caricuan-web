<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTopupWalletRequest;
use App\Http\Requests\StoreWithdrawWalletRequest;
use App\Models\Project;
use App\Models\ProjectApplicant;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\MidtransService;

class DashboardController extends Controller
{
    //

    protected $midtransService;

    // Inject MidtransService melalui constructor
    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    public function proposals(){
        return view('dashboard.proposals');
    }

    public function proposal_details(Project $project, ProjectApplicant $projectApplicant){
        if($projectApplicant->freelancer_id != Auth()->id()){
            abort(403, 'You are not authorized to see this page');
        }

        return view('dashboard.proposal_details', compact('projectApplicant', 'project'));
    }

    public function wallet(){
        $user = Auth::user();

        $wallet_transactions = WalletTransaction::where('user_id', $user->id)
        ->orderBy('id', 'desc')
        ->paginate(10);

        return view('dashboard.wallet', compact('wallet_transactions'));
    }

    public function withdraw_wallet(){
        return view('dashboard.withdraw_wallet');
    }

    public function withdraw_wallet_store(StoreWithdrawWalletRequest $request){
        $user = Auth::user();

        // Codingan baru
        $amountToWithdraw = (int) $request->input('amount');

        // 1. Validasi batas minimal penarikan (misal Rp 100.000)
        if ($amountToWithdraw < 100000) {
            return redirect()->back()->withErrors([
                'amount' => 'Minimal penarikan saldo adalah Rp 100.000'
            ]);
        }

        // 2. Validasi apakah saldo user mencukupi
        if ($user->wallet->balance < $amountToWithdraw) {
            return redirect()->back()->withErrors([
                'amount' => 'Saldo Anda saat ini tidak mencukupi untuk melakukan penarikan.'
            ]);
        }

        // if($user->wallet->balance < 100000){
        //     return redirect()->back()->withErrors([
        //         'amount' => 'Saldo anda saat ini tidak cukup'
        //     ]);
        // }

        // 3. Proses Eksekusi Otomatis (Auto-Approve oleh Sistem)
        DB::transaction(function() use ($request, $user, $amountToWithdraw){
            $validated = $request->validated();

            // if($request->hasFile('proof')){
            //     $proofPath = $request->file('proof')->store('proofs', 'public');
            //     $validated['proof'] = $proofPath;
            // }

            $validated['type'] = 'Withdraw';
            // $validated['amount'] = $user->wallet->balance;
            $validated['amount'] = $amountToWithdraw;

            // Langsung Diset Sukses (Tanpa Perlu Approve Manual Superadmin)
            $validated['is_paid'] = true;
            $validated['user_id'] = $user->id;

            // Simpan data rekening tujuan penarikan
            $validated['bank_name'] = $request->bank_name;
            $validated['bank_account_name'] = $request->bank_account_name;
            $validated['bank_account_number'] = $request->bank_account_number;

            // Codingan lama
            // $newTopupWallet = WalletTransaction::create($validated);

            // Codingan baru
            // A. Buat data transaksi dengan status langsung paid/sukses
            WalletTransaction::create($validated);

            // B. Langsung potong saldo wallet user secara permanen
            $user->wallet->decrement('balance', $amountToWithdraw);

            // Codingan lama
            // $user->wallet->update([
            //     'balance' => 0
            // ]);
        });

        // Codingan lama
        // return redirect()->route('dashboard.wallet');

        return redirect()->route('dashboard.wallet')->with('success', 'Penarikan saldo sebesar Rp ' . number_format($amountToWithdraw, 0, ',', '.') . ' berhasil diproses otomatis oleh sistem!');
    }

    public function topup_wallet(){
        return view('dashboard.topup_wallet');
    }

    // Tambahkan fungsi baru ini
    public function topup_connect(){
        return view('dashboard.topup_connect'); 
        // Pastikan nama file bladenya sesuai, misal: resources/views/dashboard/topup_connect.blade.php
    }

    public function topup_wallet_store(StoreTopupWalletRequest $request){
        // DB::transaction(function() use ($request, $user){
        //     $validated = $request->validated();`

        //     if($request->hasFile('proof')){
        //         $proofPath = $request->file('proof')->store('proofs', 'public');
        //         $validated['proof'] = $proofPath;
        //     }

        //     $validated['type'] = 'Topup';
        //     $validated['is_paid'] = false;
        //     $validated['user_id'] = $user->id;

        //     $newTopupWallet = WalletTransaction::create($validated);
        // });

        // return redirect()->route('dashboard.wallet');

        $user = Auth::user();
        $amount = (int) $request->amount;
        $topupType = $request->input('topup_type', 'Topup');

        // ==========================================
        // JALUR 1: JIKA USER MEMBELI PAKET CONNECTS (POTONG SALDO INTERNAL)
        // ==========================================
        // REVISI: Menghapus kondisi "&& $amount < 20000" agar paket Anda (20k, 50k, 100k) bisa masuk ke sini
        if ($topupType === 'Topup_Connect') {
            
            // Validasi kecukupan saldo internal
            if (!$user->wallet || $user->wallet->balance < $amount) {
                return response()->json([
                    'error' => 'Saldo Wallet Anda tidak mencukupi untuk membeli paket Connects ini. Silakan isi saldo terlebih dahulu.'
                ], 422);
            }

            try {
                DB::transaction(function() use ($amount, $topupType, $user){
                    // A. Kurangi saldo wallet internal user
                    $user->wallet->decrement('balance', $amount);

                    // B. Konversi nominal rupiah menjadi koin Connects
                    if ($amount == 20000) {
                        $connectsEarned = 10;
                    } elseif ($amount == 50000) {
                        $connectsEarned = 30;
                    } elseif ($amount == 100000) {
                        $connectsEarned = 70;
                    } else {
                        $connectsEarned = ($amount / 10000) * 5; 
                    }

                    // C. Tambahkan koin Connects ke user
                    $user->increment('connect', $connectsEarned);

                    // D. Catat history langsung sukses (is_paid = true)
                    WalletTransaction::create([
                        'user_id' => $user->id,
                        'amount'  => $amount,
                        'type'    => $topupType,
                        'is_paid' => true,
                    ]);
                });

                return response()->json([
                    'success' => true,
                    'message' => 'Pembelian paket Connects menggunakan saldo wallet berhasil!'
                ]);

            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'Gagal memproses pembelian: ' . $e->getMessage()
                ], 500);
            }
        }

        // ==========================================
        // JALUR 2: JIKA CLIENT ISI SALDO RUPIAH (LEWAT MIDTRANS)
        // ==========================================
        
        // REVISI: Inisialisasi awal aman untuk mencegah crash 'Undefined variable' di blok catch
        $newTopupWallet = null; 

        try {
            $newTopupWallet = DB::transaction(function() use ($request, $amount, $topupType, $user){
                $validated = $request->validated();
                $validated['amount'] = $amount;
                $validated['type'] = $topupType;
                $validated['is_paid'] = false;
                $validated['user_id'] = $user->id;
                
                return WalletTransaction::create($validated);
            });

            // Ambil token dari MidtransService
            $snapToken = $this->midtransService->getSnapToken($newTopupWallet, $user);
            
            return response()->json([
                'snap_token'     => $snapToken,
                'transaction_id' => $newTopupWallet->id
            ]);

        } catch (\Exception $e) {
            // Amankan penghapusan record jika transaksi sempat masuk DB namun Midtrans gagal merespon
            if ($newTopupWallet) {
                $newTopupWallet->delete();
            }

            return response()->json([
                'error' => 'Gagal terhubung ke Midtrans: ' . $e->getMessage()
            ], 500);
        }

    }

    public function topup_wallet_success(Request $request, $id)
    {
        $transaction = WalletTransaction::findOrFail($id);
        $user = Auth::user();

        // Jalur ini sekarang murni hanya untuk menangani klaim sukses top-up saldo Rupiah via Midtrans
        if ($transaction->user_id === $user->id && !$transaction->is_paid) {
            DB::transaction(function () use ($transaction, $user) {
                $transaction->update([
                    'is_paid' => true
                ]);
                
                // Tambahkan nominal rupiah ke saldo dompet biasa
                $user->wallet->increment('balance', $transaction->amount);
            });
        }

        return redirect()->route('dashboard.wallet')->with('success', 'Top-up saldo berhasil!');
    }
}
