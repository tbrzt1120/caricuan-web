<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-row justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Manage Tools') }}
            </h2>
            <a href="{{route('admin.tools.create')}}" class="font-bold py-4 px-6 bg-indigo-700 text-white rounded-full">
                Add New
            </a>
        </div>
    </x-slot>
    
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-10 flex flex-col gap-y-5">
                @forelse ($tools as $tool)
                <div class="item-card grid grid-cols-12 items-center gap-4 py-3 border-b border-slate-200">

                    <!-- Tool -->
                    <div class="col-span-6 flex items-center gap-4">
                        <img src="{{ Storage::url($tool->icon) }}"
                            class="w-[90px] h-[90px] rounded-2xl object-cover">

                        <div>
                            <h3 class="text-indigo-950 text-xl font-bold">
                                {{ $tool->name }}
                            </h3>
                        </div>
                    </div>

                    <!-- Date -->
                    <div class="col-span-2">
                        <p class="text-slate-500 text-sm">Created</p>
                        <h3 class="font-semibold">
                            {{ $tool->created_at->format('d M Y') }}
                        </h3>
                    </div>

                    <!-- Action -->
                    <div class="col-span-4 flex justify-end gap-3">
                        <a href="{{ route('admin.tools.edit', $tool) }}"
                        class="font-bold py-3 px-5 bg-indigo-700 text-white rounded-full">
                            Edit
                        </a>

                        <form action="{{ route('admin.tools.destroy', $tool) }}"
                            method="POST">
                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="font-bold py-3 px-5 bg-red-700 text-white rounded-full">
                                Delete
                            </button>
                        </form>
                    </div>

                </div>
                @empty
                <p>
                  Belum ada data tool terbaru  
                </p>  
                @endforelse

                {{ $tools->links() }}
                
            </div>
        </div>
    </div>
</x-app-layout>
