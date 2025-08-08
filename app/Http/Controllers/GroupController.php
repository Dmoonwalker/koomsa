<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Participant;
use App\Services\WhatsAppGroupService;
use App\Services\TwoChatService;
use App\Services\CatalogProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class GroupController extends Controller
{
    protected $whatsAppGroupService;
    protected $twoChatService;
    protected $catalogProductService;

    public function __construct(WhatsAppGroupService $whatsAppGroupService, TwoChatService $twoChatService, CatalogProductService $catalogProductService)
    {
        $this->whatsAppGroupService = $whatsAppGroupService;
        $this->twoChatService = $twoChatService;
        $this->catalogProductService = $catalogProductService;
    }

    /**
     * Display groups for the authenticated user
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $groups = $user->groups()->with('participants')->latest()->get();

        return view('groups.index', compact('groups'));
    }

    /**
     * Show a specific group with its participants
     */
    public function show(Group $group)
    {
        // Ensure the user can only view their own groups
        if ($group->user_id !== Auth::id()) {
            abort(403);
        }

        $participants = $group->participants()->latest()->get();

        return view('groups.show', compact('group', 'participants'));
    }

    /**
     * Check if a phone number is verified
     */
    public function checkVerification(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|string|max:20',
        ]);

        $result = $this->whatsAppGroupService->checkNumberVerification($request->phone_number);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        if ($result['success'] && $result['is_verified']) {
            return redirect()->back()->with('success', 'Phone number is verified on WhatsApp!');
        } else {
            return redirect()->back()->with('error', $result['error'] ?? 'Phone number is not verified on WhatsApp');
        }
    }

    /**
     * Scrape groups and participants for the authenticated user
     */
    public function scrapeGroups()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user->whatsapp_number) {
            return redirect()->route('groups.index')->with('error', 'Please set your WhatsApp number first!');
        }

        try {
            Log::info('Starting WhatsApp group scraping', [
                'user_id' => $user->id,
                'phone' => $user->whatsapp_number
            ]);

            $result = $this->whatsAppGroupService->processUserGroups($user);

            if (!$result['success']) {
                Log::error('WhatsApp group scraping failed', [
                    'user_id' => $user->id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);
                return redirect()->route('groups.index')->with('error', $result['error'] ?? 'Failed to scrape groups');
            }

            Log::info('WhatsApp group scraping completed', [
                'user_id' => $user->id,
                'imported_groups' => $result['imported_groups'],
                'imported_participants' => $result['imported_participants']
            ]);

            return redirect()->route('groups.index')->with('success', $result['message']);
        } catch (\Exception $e) {
            Log::error('WhatsApp group scraping failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('groups.index')->with('error', 'Failed to scrape groups: ' . $e->getMessage());
        }
    }

    /**
     * Scrape participants for a specific group
     */
    public function scrapeParticipants(Group $group)
    {
        // Ensure the user can only scrape their own groups
        if ($group->user_id !== Auth::id()) {
            abort(403);
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        try {
            Log::info('Starting participant scraping for group', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'group_name' => $group->group_name
            ]);

            $result = $this->whatsAppGroupService->getGroupParticipants($user->whatsapp_number, $group->group_id);

            if (!$result['success']) {
                Log::error('Participant scraping failed', [
                    'user_id' => $user->id,
                    'group_id' => $group->id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);
                return redirect()->route('groups.show', $group)->with('error', $result['error'] ?? 'Failed to scrape participants');
            }

            $importedCount = 0;
            foreach ($result['participants'] as $participantData) {
                try {
                    $group->participants()->updateOrCreate(
                        ['phone_number' => $participantData['phone_number']],
                        [
                            'name' => $participantData['wa_pushname'] ?? 'Unknown',
                            'is_admin' => $participantData['wa_is_admin'] ?? false,
                            'is_verified' => true, // All participants in groups are verified
                            'joined_at' => $participantData['created_at'] ?? now(),
                        ]
                    );
                    $importedCount++;
                } catch (\Exception $e) {
                    Log::error('Failed to import participant', [
                        'user_id' => $user->id,
                        'group_id' => $group->id,
                        'participant' => $participantData,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Update group's last scraped timestamp
            $group->update(['last_scraped_at' => now()]);

            Log::info('Participant scraping completed', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'imported_count' => $importedCount
            ]);

            return redirect()->route('groups.show', $group)->with('success', "Successfully imported {$importedCount} participants!");
        } catch (\Exception $e) {
            Log::error('Participant scraping failed', [
                'user_id' => $user->id,
                'group_id' => $group->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('groups.show', $group)->with('error', 'Failed to scrape participants: ' . $e->getMessage());
        }
    }

    /**
     * Export participants to CSV
     */
    public function exportParticipants(Group $group)
    {
        // Ensure the user can only export their own groups
        if ($group->user_id !== Auth::id()) {
            abort(403);
        }

        $participants = $group->participants()->get();

        $filename = "group_{$group->group_name}_participants_" . now()->format('Y-m-d_H-i-s') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($participants) {
            $file = fopen('php://output', 'w');

            // Add headers
            fputcsv($file, ['Name', 'Phone Number', 'Is Admin', 'Is Verified', 'Joined At']);

            // Add data
            foreach ($participants as $participant) {
                fputcsv($file, [
                    $participant->name,
                    $participant->phone_number,
                    $participant->is_admin ? 'Yes' : 'No',
                    $participant->is_verified ? 'Yes' : 'No',
                    $participant->joined_at ? $participant->joined_at->format('Y-m-d H:i:s') : 'Unknown'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Fetch catalog for a specific participant
     */
    public function fetchParticipantCatalog(Participant $participant)
    {
        // Ensure the user can only fetch catalogs for participants in their groups
        if ($participant->group->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            Log::info('Starting catalog fetch for participant', [
                'user_id' => Auth::id(),
                'participant_id' => $participant->id,
                'phone_number' => $participant->phone_number
            ]);

            // Fetch products and collections directly
            $productsResult = $this->twoChatService->getCatalogProducts($participant->phone_number);
            $collectionsResult = $this->twoChatService->getCatalogCollections($participant->phone_number);

            // Check if we got any data
            $hasProducts = $productsResult['success'] && !empty($productsResult['products']);
            $hasCollections = $collectionsResult['success'] && !empty($collectionsResult['collections']);

            if (!$hasProducts && !$hasCollections) {
                return redirect()->route('groups.show', $participant->group)->with('info', 'No catalog found for this participant');
            }

            // Save products to database
            $productsSaved = 0;
            if ($hasProducts) {
                $saveResult = $this->catalogProductService->saveCatalogProducts($participant, $productsResult['products']);
                $productsSaved = $saveResult['saved_count'];
            }

            // Store catalog information
            $participant->update([
                'is_business' => true,
                'business_name' => $participant->name, // Use participant name as business name
                'catalog_data' => json_encode([
                    'products' => $productsResult['success'] ? $productsResult['products'] : [],
                    'collections' => $collectionsResult['success'] ? $collectionsResult['collections'] : []
                ]),
                'catalog_fetched_at' => now()
            ]);

            $productsCount = $productsResult['success'] ? count($productsResult['products']) : 0;
            $collectionsCount = $collectionsResult['success'] ? count($collectionsResult['collections']) : 0;

            Log::info('Catalog fetch completed for participant', [
                'user_id' => Auth::id(),
                'participant_id' => $participant->id,
                'products_count' => $productsCount,
                'products_saved' => $productsSaved,
                'collections_count' => $collectionsCount
            ]);

            return redirect()->route('groups.show', $participant->group)->with('success', "Successfully fetched catalog for {$participant->name}: {$productsSaved} products saved, {$collectionsCount} collections");
        } catch (\Exception $e) {
            Log::error('Catalog fetch failed for participant', [
                'user_id' => Auth::id(),
                'participant_id' => $participant->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('groups.show', $participant->group)->with('error', 'Failed to fetch catalog: ' . $e->getMessage());
        }
    }

    /**
     * Fetch catalogs for all participants in a group
     */
    public function fetchAllCatalogs(Group $group)
    {
        // Ensure the user can only fetch catalogs for their own groups
        if ($group->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            Log::info('Starting catalog fetch for all participants in group', [
                'user_id' => Auth::id(),
                'group_id' => $group->id,
                'group_name' => $group->group_name
            ]);

            $participants = $group->participants()->get();
            $successCount = 0;
            $errorCount = 0;

            foreach ($participants as $participant) {
                try {
                    // Fetch products and collections directly
                    $productsResult = $this->twoChatService->getCatalogProducts($participant->phone_number);
                    $collectionsResult = $this->twoChatService->getCatalogCollections($participant->phone_number);

                    // Check if we got any data
                    $hasProducts = $productsResult['success'] && !empty($productsResult['products']);
                    $hasCollections = $collectionsResult['success'] && !empty($collectionsResult['collections']);

                    if ($hasProducts || $hasCollections) {
                        // Save products to database
                        $productsSaved = 0;
                        if ($hasProducts) {
                            $saveResult = $this->catalogProductService->saveCatalogProducts($participant, $productsResult['products']);
                            $productsSaved = $saveResult['saved_count'];
                        }

                        // Store catalog information
                        $participant->update([
                            'is_business' => true,
                            'business_name' => $participant->name, // Use participant name as business name
                            'catalog_data' => json_encode([
                                'products' => $productsResult['success'] ? $productsResult['products'] : [],
                                'collections' => $collectionsResult['success'] ? $collectionsResult['collections'] : []
                            ]),
                            'catalog_fetched_at' => now()
                        ]);

                        $successCount++;
                        Log::info('Catalog fetched for participant', [
                            'participant_id' => $participant->id,
                            'phone_number' => $participant->phone_number,
                            'products_count' => count($productsResult['products'] ?? []),
                            'products_saved' => $productsSaved,
                            'collections_count' => count($collectionsResult['collections'] ?? [])
                        ]);
                    }
                } catch (\Exception $e) {
                    $errorCount++;
                    Log::error('Failed to fetch catalog for participant', [
                        'participant_id' => $participant->id,
                        'phone_number' => $participant->phone_number,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('Bulk catalog fetch completed', [
                'user_id' => Auth::id(),
                'group_id' => $group->id,
                'success_count' => $successCount,
                'error_count' => $errorCount
            ]);

            return redirect()->route('groups.show', $group)->with('success', "Catalog fetch completed: {$successCount} successful, {$errorCount} failed");
        } catch (\Exception $e) {
            Log::error('Bulk catalog fetch failed', [
                'user_id' => Auth::id(),
                'group_id' => $group->id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('groups.show', $group)->with('error', 'Failed to fetch catalogs: ' . $e->getMessage());
        }
    }

    /**
     * Show catalog products for a specific participant
     */
    public function showParticipantProducts(Participant $participant)
    {
        // Ensure the user can only view products for participants in their groups
        if ($participant->group->user_id !== Auth::id()) {
            abort(403);
        }

        $products = $participant->catalogProducts()->latest()->get();

        return view('participants.products', compact('participant', 'products'));
    }
}
