<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-row justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Wallet') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-5">
                
                {{-- Notifikasi batas minimal withdraw --}}
                <div class="flex flex-row items-center gap-x-3 px-5 py-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/>
                    </svg>
                    <span class="text-sm font-semibold">
                        Anda hanya bisa menarik balance ketika telah mencapai Rp 100.000 atau lebih.
                    </span>
                </div>

                <div class="flex flex-row justify-between items-center">
                    <div class="flex flex-row gap-x-5 items-center">
                        <svg width="100" height="100" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path opacity="0.4" d="M19 10.2798V17.4298C18.97 20.2798 18.19 20.9998 15.22 20.9998H5.78003C2.76003 20.9998 2 20.2498 2 17.2698V10.2798C2 7.5798 2.63 6.7098 5 6.5698C5.24 6.5598 5.50003 6.5498 5.78003 6.5498H15.22C18.24 6.5498 19 7.2998 19 10.2798Z" fill="#292D32"/>
                            <path d="M22 6.73V13.72C22 16.42 21.37 17.29 19 17.43V10.28C19 7.3 18.24 6.55 15.22 6.55H5.78003C5.50003 6.55 5.24 6.56 5 6.57C5.03 3.72 5.81003 3 8.78003 3H18.22C21.24 3 22 3.75 22 6.73Z" fill="#292D32"/>
                            <path d="M6.96027 18.5601H5.24023C4.83023 18.5601 4.49023 18.2201 4.49023 17.8101C4.49023 17.4001 4.83023 17.0601 5.24023 17.0601H6.96027C7.37027 17.0601 7.71027 17.4001 7.71027 17.8101C7.71027 18.2201 7.38027 18.5601 6.96027 18.5601Z" fill="#292D32"/>
                            <path d="M12.5494 18.5601H9.10938C8.69938 18.5601 8.35938 18.2201 8.35938 17.8101C8.35938 17.4001 8.69938 17.0601 9.10938 17.0601H12.5494C12.9594 17.0601 13.2994 17.4001 13.2994 17.8101C13.2994 18.2201 12.9694 18.5601 12.5494 18.5601Z" fill="#292D32"/>
                            <path d="M19 11.8599H2V13.3599H19V11.8599Z" fill="#292D32"/>
                        </svg>
                        <div>
                            <p class="text-slate-500 text-sm">Total Balance</p>
                            <h3 class="text-indigo-950 text-xl font-bold">Rp {{ number_format(Auth::user()->wallet->balance, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>
                <hr class="my-5">

                @if($errors->any())
                    @foreach($errors->all() as $error)
                        <div class="px-5 py-3 w-full rounded-2xl bg-red-500 text-white mb-2 text-sm">
                            {{$error}}
                        </div>
                    @endforeach
                @endif

                <h3 class="text-indigo-950 text-xl font-bold">Withdraw Money</h3>
                <form method="POST" action="{{route('dashboard.wallet.withdraw.store')}}">
                    @csrf

                    {{-- PERUBAHAN UTAMA: Menambahkan Input Nominal Penarikan --}}
                    <div>
                        <x-input-label for="amount" :value="__('Nominal Penarikan (Rp)')" />
                        <x-text-input id="amount" class="block mt-1 w-full" type="number" name="amount" :value="old('amount')" placeholder="Minimal 100000" required autofocus autocomplete="amount" />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <!-- <div class="mt-4">
                        <x-input-label for="bank_name" :value="__('Nama Bank Tujuan')" />
                        <x-text-input id="bank_name" class="block mt-1 w-full" type="text" name="bank_name" :value="old('bank_name')" placeholder="Contoh: BCA, Mandiri, BRI" required autocomplete="bank_name" />
                        <x-input-error :messages="$errors->get('bank_name')" class="mt-2" />
                    </div> -->

                    <div class="mt-4">
                        <x-input-label for="bank_name" :value="__('Nama Bank Tujuan')" />
                        
                        <select id="bank_name" name="bank_name" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
                            <option value="" disabled {{ old('bank_name') ? '' : 'selected' }}>-- Pilih Bank / E-Wallet --</option>
                            
                            <optgroup label="Bank Umum">
                                <option value="BCA" {{ old('bank_name') == 'BCA' ? 'selected' : '' }}>Bank Central Asia (BCA)</option>
                                <option value="Mandiri" {{ old('bank_name') == 'Mandiri' ? 'selected' : '' }}>Bank Mandiri</option>
                                <option value="BRI" {{ old('bank_name') == 'BRI' ? 'selected' : '' }}>Bank Rakyat Indonesia (BRI)</option>
                                <option value="BNI" {{ old('bank_name') == 'BNI' ? 'selected' : '' }}>Bank Negara Indonesia (BNI)</option>
                                <option value="CIMB Niaga" {{ old('bank_name') == 'CIMB Niaga' ? 'selected' : '' }}>CIMB Niaga</option>
                                <option value="Permata" {{ old('bank_name') == 'Permata' ? 'selected' : '' }}>Bank Permata</option>
                            </optgroup>

                            <optgroup label="E-Wallet / Digital Bank">
                                <option value="Dana" {{ old('bank_name') == 'Dana' ? 'selected' : '' }}>DANA</option>
                                <option value="OVO" {{ old('bank_name') == 'OVO' ? 'selected' : '' }}>OVO</option>
                                <option value="Gopay" {{ old('bank_name') == 'Gopay' ? 'selected' : '' }}>GoPay</option>
                                <option value="LinkAja" {{ old('bank_name') == 'LinkAja' ? 'selected' : '' }}>LinkAja</option>
                                <option value="Seabank" {{ old('bank_name') == 'Seabank' ? 'selected' : '' }}>SeaBank</option>
                                <option value="Bank Jago" {{ old('bank_name') == 'Bank Jago' ? 'selected' : '' }}>Bank Jago</option>
                            </optgroup>
                        </select>

                        <x-input-error :messages="$errors->get('bank_name')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="bank_account_name" :value="__('Nama Pemilik Rekening')" />
                        <x-text-input id="bank_account_name" class="block mt-1 w-full" type="text" name="bank_account_name" :value="old('bank_account_name')" required autocomplete="bank_account_name" />
                        <x-input-error :messages="$errors->get('bank_account_name')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="bank_account_number" :value="__('Nomor Rekening / No. HP')" />
                        <x-text-input id="bank_account_number" class="block mt-1 w-full" type="text" name="bank_account_number" :value="old('bank_account_number')" required autocomplete="bank_account_number" />
                        <x-input-error :messages="$errors->get('bank_account_number')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end mt-6">
                        <button type="submit" class="font-bold py-4 px-6 bg-indigo-700 hover:bg-indigo-800 transition-colors text-white rounded-full shadow-md">
                            Request Withdraw
                        </button>
                    </div>
                </form>
                
            </div>
        </div>
    </div>
</x-app-layout>