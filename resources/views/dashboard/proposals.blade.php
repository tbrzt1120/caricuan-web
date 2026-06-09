<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-row justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My Proposals') }}
            </h2>
        </div>
    </x-slot>
    
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-5">

                @forelse(Auth::user()->proposals as $proposal)
                    <div class="flex justify-between items-center py-5 border-b border-gray-100">

                        <div class="flex items-center gap-4">
                            <img
                                src="{{ Storage::url($proposal->project->thumbnail) }}"
                                class="w-[120px] h-[90px] rounded-2xl object-cover"
                                alt="{{ $proposal->project->name }}"
                            >

                            <div>
                                <h3 class="text-xl font-bold text-indigo-950">
                                    {{ $proposal->project->name }}
                                </h3>

                                <p class="text-sm text-slate-500">
                                    {{ $proposal->project->category->name }}
                                </p>

                                <div class="flex gap-6 mt-2 text-sm text-slate-600">
                                    <span>
                                        Budget:
                                        <strong>
                                            Rp {{ number_format($proposal->project->budget, 0, ',', '.') }}
                                        </strong>
                                    </span>

                                    <span>
                                        Applied:
                                        <strong>
                                            {{ $proposal->created_at->format('d M Y') }}
                                        </strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('dashboard.proposal_details', [$proposal->project, $proposal->id]) }}"
                        class="px-5 py-3 bg-indigo-700 text-white rounded-full font-bold">
                            Details
                        </a>

                    </div>
                @empty
                <p>Anda belum mengirimkan sebuah proposal</p>
                @endforelse


                
            </div>
        </div>
    </div>
</x-app-layout>
