<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('My Products') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Success/Info Messages -->
            @if(session('success'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
            @endif

            @if(session('info'))
            <div class="mb-4 bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded">
                {{ session('info') }}
            </div>
            @endif

            <!-- WhatsApp Integration Section -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">WhatsApp Business Integration</h3>

                    <form method="POST" action="{{ route('whatsapp.update') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="whatsapp_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                WhatsApp Business Number
                            </label>
                            <input type="text"
                                id="whatsapp_number"
                                name="whatsapp_number"
                                value="{{ auth()->user()->whatsapp_number }}"
                                placeholder="+1234567890"
                                class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        </div>
                        <button type="submit"
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                            Update WhatsApp Number
                        </button>
                    </form>

                    <div class="mt-4">
                        <form method="POST" action="{{ route('whatsapp.scrape') }}">
                            @csrf
                            <button type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                Scrape Products from WhatsApp
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Add Product Section -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">Add New Product</h3>

                    <form method="POST" action="{{ route('products.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Product Name *
                                </label>
                                <input type="text"
                                    id="name"
                                    name="name"
                                    required
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            </div>

                            <div>
                                <label for="price" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Price
                                </label>
                                <input type="number"
                                    id="price"
                                    name="price"
                                    step="0.01"
                                    min="0"
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Description
                            </label>
                            <textarea id="description"
                                name="description"
                                rows="3"
                                class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="image_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Image URL
                                </label>
                                <input type="url"
                                    id="image_url"
                                    name="image_url"
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            </div>

                            <div>
                                <label for="whatsapp_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    WhatsApp Number
                                </label>
                                <input type="text"
                                    id="whatsapp_number"
                                    name="whatsapp_number"
                                    class="mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            </div>
                        </div>

                        <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                            Add Product
                        </button>
                    </form>
                </div>
            </div>

            <!-- Products List -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="text-lg font-semibold mb-4">My Products ({{ $products->count() }})</h3>

                    @if($products->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($products as $product)
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 border border-gray-200 dark:border-gray-600">
                            @if($product->image_url)
                            <img src="{{ $product->image_url }}"
                                alt="{{ $product->name }}"
                                class="w-full h-48 object-cover rounded-lg mb-4">
                            @else
                            <div class="w-full h-48 bg-gray-200 dark:bg-gray-600 rounded-lg mb-4 flex items-center justify-center">
                                <span class="text-gray-500 dark:text-gray-400">No Image</span>
                            </div>
                            @endif

                            <h4 class="font-semibold text-lg mb-2">{{ $product->name }}</h4>

                            @if($product->description)
                            <p class="text-gray-600 dark:text-gray-300 text-sm mb-2">
                                {{ Str::limit($product->description, 100) }}
                            </p>
                            @endif

                            @if($product->price)
                            <p class="text-green-600 dark:text-green-400 font-semibold mb-2">
                                ${{ number_format($product->price, 2) }}
                            </p>
                            @endif

                            <div class="flex justify-between items-center text-xs text-gray-500 dark:text-gray-400">
                                <span class="bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 px-2 py-1 rounded">
                                    {{ ucfirst($product->source) }}
                                </span>
                                <span class="bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200 px-2 py-1 rounded">
                                    {{ ucfirst($product->status) }}
                                </span>
                            </div>

                            @if($product->whatsapp_number)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                📱 {{ $product->whatsapp_number }}
                            </p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8">
                        <p class="text-gray-500 dark:text-gray-400">No products yet. Add your first product above!</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>