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

    public function topup_wallet_store(StoreTopupWalletRequest $request){
        $user = Auth::user();

        // DB::transaction(function() use ($request, $user){
        //     $validated = $request->validated();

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

        try {
            $newTopupWallet = DB::transaction(function() use ($request, $user){
                $validated = $request->validated();

                $validated['amount'] = $request->amount;
                $validated['type'] = 'Topup';
                $validated['is_paid'] = false;
                $validated['user_id'] = $user->id;

                return WalletTransaction::create($validated);
            });

            // 2. Ambil token dari MidtransService
            $snapToken = $this->midtransService->getSnapToken($newTopupWallet, $user);
            
            // 3. KEMBALIKAN DALAM BENTUK JSON (Bukan view)
            return response()->json([
                'snap_token'     => $snapToken,
                'transaction_id' => $newTopupWallet->id
            ]);

        } catch (\Exception $e) {
            // PENCEGAHAN: Hanya delete jika $newTopupWallet berhasil dibuat sebelumnya
            if ($newTopupWallet) {
                $newTopupWallet->delete();
            }

            // Kembalikan error asli agar mempermudah debugging jika API Midtrans menolak
            return response()->json([
                'error' => 'Gagal terhubung ke Midtrans: ' . $e->getMessage()
            ], 500);
        }
    }

    public function topup_wallet_success(Request $request, $id)
    {
        $transaction = WalletTransaction::findOrFail($id);
        $user = Auth::user();

        // Validasi keamanan dasar: pastikan transaksi milik user yang login & belum dibayar
        if ($transaction->user_id === $user->id && !$transaction->is_paid) {
            DB::transaction(function () use ($transaction, $user) {
                // Update transaksi di database menjadi sukses
                $transaction->update([
                    'is_paid' => true
                ]);

                // Langsung tambahkan nominal ke saldo dompet (Auto-Approve)
                $user->wallet->increment('balance', $transaction->amount);
            });
        }

        return redirect()->route('dashboard.wallet')->with('success', 'Top-up saldo berhasil!');
    }
}
