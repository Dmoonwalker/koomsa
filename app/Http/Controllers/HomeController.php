<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use App\Services\TwoChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    protected $twoChatService;

    public function __construct(TwoChatService $twoChatService)
    {
        $this->twoChatService = $twoChatService;
    }

    public function index()
    {
        /** @var User $user */
        $user = Auth::user();
        $products = $user->products()->latest()->get();
        return view('home', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'image_url' => 'nullable|url',
            'whatsapp_number' => 'nullable|string|max:20',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->products()->create([
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image_url' => $request->image_url,
            'whatsapp_number' => $request->whatsapp_number,
            'source' => 'manual',
            'status' => 'active',
        ]);

        return redirect()->route('home')->with('success', 'Product added successfully!');
    }

    public function updateWhatsAppNumber(Request $request)
    {
        $request->validate([
            'whatsapp_number' => 'required|string|max:20',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->update([
            'whatsapp_number' => $request->whatsapp_number,
        ]);

        return redirect()->route('home')->with('success', 'WhatsApp number updated successfully!');
    }

    public function scrapeWhatsApp()
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user->whatsapp_number) {
            return redirect()->route('home')->with('error', 'Please set your WhatsApp number first!');
        }

        try {
            Log::info('Starting WhatsApp product import', [
                'user_id' => $user->id,
                'phone' => $user->whatsapp_number
            ]);

            // Get products from 2Chat API
            $result = $this->twoChatService->getProducts($user->whatsapp_number);

            if (!$result['success']) {
                Log::error('2Chat API Error', [
                    'user_id' => $user->id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);
                return redirect()->route('home')->with('error', $result['error'] ?? 'Failed to fetch products');
            }

            if (empty($result['products'])) {
                Log::warning('No products found to import', [
                    'user_id' => $user->id,
                    'phone' => $user->whatsapp_number
                ]);
                return redirect()->route('home')->with('info', 'No products found to import');
            }

            // Import products
            $importedCount = $this->importProducts($result['products'], $user);

            Log::info('WhatsApp import completed', [
                'user_id' => $user->id,
                'imported_count' => $importedCount
            ]);

            return redirect()->route('home')->with('success', "Successfully imported {$importedCount} products from WhatsApp!");
        } catch (\Exception $e) {
            Log::error('WhatsApp import failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('home')->with('error', 'Failed to import products: ' . $e->getMessage());
        }
    }

    private function importProducts($products, $user)
    {
        $importedCount = 0;

        foreach ($products as $product) {
            try {
                $user->products()->create([
                    'name' => $product['name'] ?? 'Unknown Product',
                    'description' => $product['description'] ?? '',
                    'price' => $product['price'] ?? 0,
                    'image_url' => $product['images'][0]['url'] ?? null,
                    'whatsapp_number' => $user->whatsapp_number,
                    'source' => 'whatsapp',
                    'status' => 'active',
                ]);
                $importedCount++;

                Log::info('Product imported successfully', [
                    'user_id' => $user->id,
                    'product_name' => $product['name'] ?? 'Unknown'
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to import product', [
                    'user_id' => $user->id,
                    'product' => $product,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $importedCount;
    }
}
