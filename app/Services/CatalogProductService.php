<?php

namespace App\Services;

use App\Models\CatalogProduct;
use App\Models\Participant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogProductService
{
    /**
     * Save catalog products for a participant
     */
    public function saveCatalogProducts(Participant $participant, array $products)
    {
        Log::info('Saving catalog products for participant', [
            'participant_id' => $participant->id,
            'phone_number' => $participant->phone_number,
            'products_count' => count($products)
        ]);

        $savedCount = 0;
        $errorCount = 0;

        foreach ($products as $productData) {
            try {
                $product = $this->saveProduct($participant, $productData);
                if ($product) {
                    $savedCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
                Log::error('Failed to save catalog product', [
                    'participant_id' => $participant->id,
                    'product_data' => $productData,
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::info('Catalog products save completed', [
            'participant_id' => $participant->id,
            'saved_count' => $savedCount,
            'error_count' => $errorCount
        ]);

        return [
            'saved_count' => $savedCount,
            'error_count' => $errorCount
        ];
    }

    /**
     * Save a single catalog product
     */
    private function saveProduct(Participant $participant, array $productData)
    {
        Log::info('Processing catalog product', [
            'participant_id' => $participant->id,
            'product_name' => $productData['name'] ?? 'Unknown',
            'product_id' => $productData['id'] ?? null
        ]);

        // Check if product already exists
        $existingProduct = CatalogProduct::where('participant_id', $participant->id)
            ->where('product_id', $productData['id'] ?? null)
            ->first();

        if ($existingProduct) {
            Log::info('Product already exists, updating', [
                'product_id' => $existingProduct->id,
                'product_name' => $productData['name'] ?? 'Unknown'
            ]);
        }

        // Prepare product data
        $productAttributes = [
            'participant_id' => $participant->id,
            'product_id' => $productData['id'] ?? null,
            'name' => $productData['name'] ?? 'Unknown Product',
            'description' => $productData['description'] ?? null,
            'price' => $this->extractPrice($productData),
            'currency' => $this->extractCurrency($productData),
            'category' => $productData['category'] ?? null,
            'retailer_id' => $productData['retailer_id'] ?? null,
            'url' => $productData['url'] ?? null,
            'is_hidden' => $productData['is_hidden'] ?? false,
            'is_available' => $productData['is_available'] ?? true,
            'metadata' => $productData,
        ];

        // Handle images
        $imageData = $this->processImages($productData);
        $productAttributes['image_url'] = $imageData['image_url'];
        $productAttributes['image_path'] = $imageData['image_path'];
        $productAttributes['images'] = $imageData['images'];

        // Create or update product
        $product = $existingProduct ? $existingProduct->update($productAttributes) :
            CatalogProduct::create($productAttributes);

        Log::info('Product saved successfully', [
            'product_id' => $product->id ?? $existingProduct->id,
            'name' => $productAttributes['name'],
            'has_image' => !empty($imageData['image_path'])
        ]);

        return $product;
    }

    /**
     * Extract price from product data
     */
    private function extractPrice(array $productData)
    {
        if (isset($productData['price'])) {
            return $productData['price'];
        }

        if (isset($productData['price_amount'])) {
            return $productData['price_amount'];
        }

        if (isset($productData['retailer_price'])) {
            return $productData['retailer_price'];
        }

        return null;
    }

    /**
     * Extract currency from product data
     */
    private function extractCurrency(array $productData)
    {
        if (isset($productData['currency'])) {
            return strtoupper($productData['currency']);
        }

        if (isset($productData['price_currency'])) {
            return strtoupper($productData['price_currency']);
        }

        return 'NGN'; // Default to Nigerian Naira
    }

    /**
     * Process and download images
     */
    private function processImages(array $productData)
    {
        $imageUrl = null;
        $imagePath = null;
        $images = [];

        // Get all images from product data
        if (isset($productData['images']) && is_array($productData['images'])) {
            $images = $productData['images'];
        } elseif (isset($productData['image'])) {
            $images = [$productData['image']];
        }

        // Download main image if available
        if (!empty($images)) {
            $mainImage = $images[0];
            $imageUrl = $mainImage['url'] ?? $mainImage;

            // Download image to local storage
            $imagePath = $this->downloadImage($imageUrl, $productData['name'] ?? 'product');
        }

        return [
            'image_url' => $imageUrl,
            'image_path' => $imagePath,
            'images' => $images
        ];
    }

    /**
     * Download image to local storage
     */
    private function downloadImage(string $imageUrl, string $productName)
    {
        try {
            Log::info('Downloading image', [
                'image_url' => $imageUrl,
                'product_name' => $productName
            ]);

            $response = Http::timeout(30)->get($imageUrl);

            if ($response->successful()) {
                $imageContent = $response->body();
                $extension = $this->getImageExtension($imageUrl, $response->header('Content-Type'));
                $filename = 'catalog_products/' . time() . '_' . Str::slug($productName) . '.' . $extension;

                // Save to storage
                Storage::disk('public')->put($filename, $imageContent);

                Log::info('Image downloaded successfully', [
                    'image_url' => $imageUrl,
                    'local_path' => $filename
                ]);

                return $filename;
            }
        } catch (\Exception $e) {
            Log::error('Failed to download image', [
                'image_url' => $imageUrl,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Get image extension from URL or content type
     */
    private function getImageExtension(string $url, string $contentType = null)
    {
        // Try to get extension from URL
        $path = parse_url($url, PHP_URL_PATH);
        if ($path && pathinfo($path, PATHINFO_EXTENSION)) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                return $ext;
            }
        }

        // Try to get extension from content type
        if ($contentType) {
            $mimeMap = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ];

            if (isset($mimeMap[$contentType])) {
                return $mimeMap[$contentType];
            }
        }

        return 'jpg'; // Default extension
    }
}
