<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-row justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Manage Projects') }}
            </h2>
            <a href="{{route('admin.projects.create')}}" class="font-bold py-4 px-6 bg-indigo-700 text-white rounded-full">
                Add New
            </a>
        </div>
    </x-slot>
    
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-5">

                @forelse ($projects as $project)
                    <div class="item-card grid grid-cols-12 items-center gap-4 py-5 border-b border-slate-200">

                        <!-- Project -->
                        <div class="col-span-5 flex items-center gap-4">
                            <img src="{{ Storage::url($project->thumbnail) }}"
                                class="w-[120px] h-[90px] rounded-2xl object-cover">

                            <div>
                                <h3 class="font-bold text-lg">
                                    {{ $project->name }}
                                </h3>

                                <p class="text-sm text-gray-500">
                                    {{ $project->category->name }}
                                </p>
                            </div>
                        </div>

                        <!-- Budget -->
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500">Budget</p>
                            <h3 class="font-semibold">
                                Rp {{ number_format($project->budget, 0, ',', '.') }}
                            </h3>
                        </div>

                        <!-- Applicants -->
                        <div class="col-span-1 text-center">
                            <h3 class="font-bold text-xl">
                                {{ $project->applicants->count() }}
                            </h3>
                        </div>

                        <!-- Client -->
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500">Client</p>
                            <h3 class="font-semibold truncate">
                                {{ $project->owner->name }}
                            </h3>
                        </div>

                        <!-- Action -->
                        <div class="col-span-2 flex justify-end">
                            <a href="{{ route('admin.projects.show', $project) }}"
                            class="px-5 py-3 bg-indigo-700 text-white rounded-full font-bold">
                                Manage
                            </a>
                        </div>

                    </div>
                @empty
                   <p>
                        Belum ada data project terbaru
                   </p> 
                @endforelse
                
            </div>
        </div>
    </div>
</x-app-layout>
