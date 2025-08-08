<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('WhatsApp Groups') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <!-- WhatsApp Number Setup -->
                    @if(!auth()->user()->whatsapp_number)
                    <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-6">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-800">
                                    WhatsApp Number Required
                                </h3>
                                <div class="mt-2 text-sm text-yellow-700">
                                    <p>Please set your WhatsApp number in your profile to use group features.</p>
                                </div>
                                <div class="mt-4">
                                    <a href="{{ route('profile.edit') }}" class="bg-yellow-100 text-yellow-800 px-3 py-2 rounded-md text-sm font-medium hover:bg-yellow-200">
                                        Set WhatsApp Number
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    @else
                    <!-- Actions -->
                    <div class="mb-6 flex flex-wrap gap-4">
                        <form method="POST" action="{{ route('groups.scrape') }}" class="inline">
                            @csrf
                            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                                🔄 Scrape Groups
                            </button>
                        </form>

                        <form method="POST" action="{{ route('groups.check-verification') }}" class="inline">
                            @csrf
                            <input type="hidden" name="phone_number" value="{{ auth()->user()->whatsapp_number }}">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                ✅ Check Verification
                            </button>
                        </form>

                        <div class="text-sm text-gray-600 self-center">
                            Using: {{ auth()->user()->whatsapp_number }}
                        </div>
                    </div>
                    @endif

                    <!-- Success/Error Messages -->
                    @if(session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if(session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        {{ session('error') }}
                    </div>
                    @endif

                    <!-- Groups List -->
                    <div class="space-y-4">
                        @if($groups->count() > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($groups as $group)
                            <div class="bg-gray-50 rounded-lg p-4 border">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="font-semibold text-lg text-gray-900 truncate">
                                        {{ $group->group_name }}
                                    </h3>
                                    @if($group->is_verified)
                                    <span class="bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">
                                        Verified
                                    </span>
                                    @endif
                                </div>

                                @if($group->group_description)
                                <p class="text-gray-600 text-sm mb-2 line-clamp-2">
                                    {{ $group->group_description }}
                                </p>
                                @endif

                                <div class="flex justify-between items-center text-sm text-gray-500 mb-3">
                                    <span>📱 {{ $group->participant_count }} participants</span>
                                    <span>🕒 {{ $group->last_scraped_at ? $group->last_scraped_at->diffForHumans() : 'Never' }}</span>
                                </div>

                                <div class="flex gap-2">
                                    <a href="{{ route('groups.show', $group) }}"
                                        class="bg-blue-500 hover:bg-blue-700 text-white text-sm px-3 py-1 rounded">
                                        View Details
                                    </a>

                                    <form method="POST" action="{{ route('groups.scrape-participants', $group) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="bg-purple-500 hover:bg-purple-700 text-white text-sm px-3 py-1 rounded">
                                            Refresh Participants
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No groups found</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                @if(auth()->user()->whatsapp_number)
                                Click "Scrape Groups" to import your WhatsApp groups.
                                @else
                                Set your WhatsApp number first to import groups.
                                @endif
                            </p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>