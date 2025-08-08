<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koomsa - Discover Amazing Products</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6',
                        secondary: '#1E40AF',
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-primary">🛍️ Koomsa</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="{{ route('login') }}" class="text-gray-700 hover:text-primary">Login</a>
                    <a href="{{ route('register') }}" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-secondary transition">Register</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-primary to-secondary text-white py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-4xl font-bold mb-4">Discover Amazing Products</h2>
            <p class="text-xl mb-8">Browse through thousands of products from verified WhatsApp Business accounts</p>

            <!-- Search Bar -->
            <form method="GET" action="{{ route('home') }}" class="max-w-2xl mx-auto">
                <div class="flex">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search products, categories..."
                        class="flex-1 px-4 py-3 rounded-l-lg text-gray-900 focus:outline-none">
                    <button type="submit" class="bg-white text-primary px-6 py-3 rounded-r-lg hover:bg-gray-100 transition">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filters and Products Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Filters Sidebar -->
            <div class="lg:w-1/4">
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Filters</h3>

                    <!-- Category Filter -->
                    @if($categories->count() > 0)
                    <div class="mb-6">
                        <h4 class="font-medium mb-2">Category</h4>
                        <form method="GET" action="{{ route('home') }}">
                            @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            @if(request('min_price'))
                            <input type="hidden" name="min_price" value="{{ request('min_price') }}">
                            @endif
                            @if(request('max_price'))
                            <input type="hidden" name="max_price" value="{{ request('max_price') }}">
                            @endif
                            @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            @endif
                            <select name="category" onchange="this.form.submit()" class="w-full p-2 border rounded">
                                <option value="">All Categories</option>
                                @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                    @endif

                    <!-- Price Range Filter -->
                    @if($priceRange && $priceRange->min_price && $priceRange->max_price)
                    <div class="mb-6">
                        <h4 class="font-medium mb-2">Price Range</h4>
                        <form method="GET" action="{{ route('home') }}">
                            @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                            @endif
                            @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                            @endif
                            <div class="space-y-2">
                                <input type="number" name="min_price" value="{{ request('min_price') }}"
                                    placeholder="Min Price" class="w-full p-2 border rounded">
                                <input type="number" name="max_price" value="{{ request('max_price') }}"
                                    placeholder="Max Price" class="w-full p-2 border rounded">
                                <button type="submit" class="w-full bg-primary text-white py-2 rounded hover:bg-secondary transition">
                                    Apply
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif

                    <!-- Sort Options -->
                    <div class="mb-6">
                        <h4 class="font-medium mb-2">Sort By</h4>
                        <form method="GET" action="{{ route('home') }}">
                            @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                            @endif
                            @if(request('min_price'))
                            <input type="hidden" name="min_price" value="{{ request('min_price') }}">
                            @endif
                            @if(request('max_price'))
                            <input type="hidden" name="max_price" value="{{ request('max_price') }}">
                            @endif
                            <select name="sort" onchange="this.form.submit()" class="w-full p-2 border rounded">
                                <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Latest</option>
                                <option value="price_low" {{ request('sort') == 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                                <option value="price_high" {{ request('sort') == 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                                <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Name: A to Z</option>
                            </select>
                        </form>
                    </div>

                    <!-- Clear Filters -->
                    @if(request('search') || request('category') || request('min_price') || request('max_price') || request('sort') != 'latest')
                    <div>
                        <a href="{{ route('home') }}" class="text-primary hover:text-secondary">Clear All Filters</a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Products Grid -->
            <div class="lg:w-3/4">
                <!-- Results Header -->
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-semibold">
                        @if(request('search'))
                        Search Results for "{{ request('search') }}"
                        @elseif(request('category'))
                        {{ request('category') }} Products
                        @else
                        All Products
                        @endif
                        <span class="text-gray-500">({{ $products->total() }} items)</span>
                    </h3>
                </div>

                <!-- Products Grid -->
                @if($products->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($products as $product)
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition">
                        <!-- Product Image -->
                        <div class="aspect-w-16 aspect-h-9 bg-gray-200">
                            @if($product->main_image_url)
                            <img src="{{ $product->main_image_url }}"
                                alt="{{ $product->name }}"
                                class="w-full h-48 object-cover">
                            @else
                            <div class="w-full h-48 flex items-center justify-center bg-gray-200">
                                <i class="fas fa-image text-gray-400 text-4xl"></i>
                            </div>
                            @endif
                        </div>

                        <!-- Product Info -->
                        <div class="p-4">
                            <h4 class="font-semibold text-lg mb-2 line-clamp-2">{{ $product->name }}</h4>

                            @if($product->description)
                            <p class="text-gray-600 text-sm mb-3 line-clamp-2">{{ $product->description }}</p>
                            @endif

                            <!-- Price -->
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xl font-bold text-primary">{{ $product->formatted_price }}</span>
                                @if($product->category)
                                <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-xs">{{ $product->category }}</span>
                                @endif
                            </div>

                            <!-- Seller Info -->
                            <div class="border-t pt-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <i class="fas fa-user text-gray-400"></i>
                                        <span class="text-sm text-gray-600">{{ $product->participant->name ?? 'Unknown Seller' }}</span>
                                    </div>
                                    @if($product->participant->phone_number)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $product->participant->phone_number) }}"
                                        target="_blank"
                                        class="bg-green-500 text-white px-3 py-1 rounded text-sm hover:bg-green-600 transition">
                                        <i class="fab fa-whatsapp"></i> Contact
                                    </a>
                                    @endif
                                </div>
                            </div>

                            <!-- View Details Button -->
                            <div class="mt-3">
                                <a href="{{ route('products.show', $product) }}"
                                    class="block w-full bg-primary text-white text-center py-2 rounded hover:bg-secondary transition">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $products->links() }}
                </div>
                @else
                <div class="text-center py-12">
                    <i class="fas fa-search text-gray-400 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No products found</h3>
                    <p class="text-gray-500">Try adjusting your search criteria or browse all products.</p>
                    <a href="{{ route('home') }}" class="inline-block mt-4 bg-primary text-white px-6 py-2 rounded hover:bg-secondary transition">
                        Browse All Products
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p>&copy; 2024 Koomsa. All rights reserved.</p>
        </div>
    </footer>

    <style>
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</body>

</html>