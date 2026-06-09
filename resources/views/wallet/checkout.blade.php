<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-row justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Topup Checkout') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-5 items-center justify-center">
                <h3 class="text-indigo-950 text-2xl font-bold mb-2">Selesaikan Pembayaran Anda</h3>
                <p class="text-slate-500 mb-8">Anda akan melakukan topup sebesar <strong>Rp {{ number_format($transaction->amount, 0, ',', '.') }}</strong></p>
                
                <button id="pay-button" class="font-bold py-4 px-10 bg-indigo-700 text-white rounded-full text-lg w-full max-w-xs transition-transform transform hover:scale-105 shadow-lg">
                    Bayar Sekarang
                </button>
            </div>
        </div>
    </div>

    <!-- TODO: Change to production URL if you want to deploy to production -->
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}"></script>
    <script type="text/javascript">
      document.getElementById('pay-button').onclick = function(){
        // SnapToken acquired from previous step
        snap.pay('{{ $snapToken }}', {
          // Optional
          onSuccess: function(result){
            window.location.href = "{{ route('midtrans.success', $transaction->id) }}";
          },
          // Optional
          onPending: function(result){
            /* You may add your own js here, this is just example */
            window.location.href = "{{ route('dashboard.wallet') }}";
          },
          // Optional
          onError: function(result){
            /* You may add your own js here, this is just example */
            window.location.href = "{{ route('dashboard.wallet') }}";
          }
        });
      };
    </script>
</x-app-layout>
