<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Top Up Connects') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-6">
                
                <div>
                    <h3 class="text-indigo-950 text-xl font-bold">Pilih Paket Connects</h3>
                    <p class="text-sm text-gray-500">Silakan pilih paket koin yang sesuai dengan kebutuhan melamar pekerjaan Anda.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    
                    <div onclick="selectPackage(this, 20000)" class="package-card border-2 border-gray-200 rounded-2xl p-6 flex flex-col items-center justify-between cursor-pointer hover:border-indigo-500 hover:bg-slate-50 transition-all duration-200">
                        <div class="text-center">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Starter Pack</span>
                            <h4 class="text-3xl font-black text-indigo-950 mt-2">10 Connects</h4>
                        </div>
                        <div class="mt-6 text-center">
                            <p class="text-emerald-600 font-bold text-xl">Rp 20.000</p>
                            <span class="text-xs text-gray-400">Rp 2.000 / connect</span>
                        </div>
                    </div>

                    <div onclick="selectPackage(this, 50000)" class="package-card border-2 border-indigo-600 bg-indigo-50/40 rounded-2xl p-6 flex flex-col items-center justify-between cursor-pointer hover:border-indigo-600 transition-all duration-200 relative">
                        <span class="absolute -top-3 bg-indigo-600 text-white text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wide shadow">Paling Populer</span>
                        <div class="text-center mt-2">
                            <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Popular Pack</span>
                            <h4 class="text-3xl font-black text-indigo-950 mt-2">30 Connects</h4>
                        </div>
                        <div class="mt-6 text-center">
                            <p class="text-emerald-600 font-bold text-xl">Rp 50.000</p>
                            <span class="text-xs text-gray-400">Rp 1.666 / connect</span>
                        </div>
                    </div>

                    <div onclick="selectPackage(this, 100000)" class="package-card border-2 border-gray-200 rounded-2xl p-6 flex flex-col items-center justify-between cursor-pointer hover:border-indigo-500 hover:bg-slate-50 transition-all duration-200">
                        <div class="text-center">
                            <span class="text-xs font-bold text-gray-400 uppercase tracking-wider">Super Pack</span>
                            <h4 class="text-3xl font-black text-indigo-950 mt-2">70 Connects</h4>
                        </div>
                        <div class="mt-6 text-center">
                            <p class="text-emerald-600 font-bold text-xl">Rp 100.000</p>
                            <span class="text-xs text-gray-400">Rp 1.428 / connect</span>
                        </div>
                    </div>

                </div>

                <form id="connect-pay-form" action="{{ route('dashboard.wallet.topup.store') }}" method="POST" class="mt-4">
                    @csrf
                    <input type="hidden" name="amount" id="selected-amount" value="50000">
                    <input type="hidden" name="topup_type" value="Topup_Connect">

                    <div class="flex flex-col sm:flex-row items-center justify-between bg-slate-50 p-5 rounded-2xl border border-slate-100 gap-y-4">
                        <div>
                            <p class="text-sm text-slate-500">Total Pembayaran Anda:</p>
                            <h3 id="render-amount" class="text-2xl font-black text-emerald-600">Rp 50.000</h3>
                        </div>
                        <button type="button" id="btn-submit-pay" class="w-full sm:w-auto font-bold py-4 px-8 bg-indigo-700 hover:bg-indigo-800 text-white rounded-full transition-colors shadow-md">
                            Beli Paket Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
            
    <script type="text/javascript" src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('services.midtrans.clientKey') }}"></script>
    <script>
    // 1. Fungsi Klik Pilihan Card Paket
    function selectPackage(element, price) {
        document.querySelectorAll('.package-card').forEach(card => {
            card.classList.remove('border-indigo-600', 'bg-indigo-50/30');
            card.classList.add('border-gray-200');
        });
        element.classList.remove('border-gray-200');
        element.classList.add('border-indigo-600', 'bg-indigo-50/30');

        document.getElementById('selected-amount').value = price;
        document.getElementById('render-amount').innerText = 'Rp ' + price.toLocaleString('id-ID');
    }

    // 2. Integrasi AJAX Handler untuk Midtrans Snap Token
    document.getElementById('btn-submit-pay').addEventListener('click', function(e) {
        e.preventDefault();
        
        const form = document.getElementById('connect-pay-form');
        const formData = new FormData(form);

        // Ubah tombol ke state loading
        this.innerText = 'Memproses Transaksi...';
        this.disabled = true;

        // Kirim request via AJAX Fetch
        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': formData.get('_csrf'),
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // Jika sukses beli pakai saldo internal, langsung redirect dengan alert
                alert(data.message);
                window.location.href = "{{ route('dashboard.wallet') }}";
            } else if(data.snap_token) {
                // Jalur cadangan jika suatu saat ada sistem yang menggunakan Midtrans
                window.snap.pay(data.snap_token, {
                    onSuccess: function(result){ 
                        window.location.href = "/dashboard/wallet/topup/success/" + data.transaction_id; 
                    }
                });
            } else if(data.error) {
                alert(data.error);
                location.reload();
            }
        });
    });
    </script>
</x-app-layout>