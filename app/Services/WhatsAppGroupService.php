<?php

namespace App\Services;

use App\Models\Group;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGroupService
{
    protected $apiKey;
    protected $bearerToken;
    protected $fromNumber;
    protected $baseUrl = 'https://api.p.2chat.io/open/whatsapp';

    public function __construct()
    {
        $this->apiKey = config('services.2chat.api_key');
        $this->bearerToken = config('services.2chat.bearer_token');
        $this->fromNumber = config('services.2chat.from_number');

        Log::info('WhatsAppGroupService initialized', [
            'api_key_length' => strlen($this->apiKey),
            'bearer_token_length' => strlen($this->bearerToken),
            'from_number' => $this->fromNumber,
            'base_url' => $this->baseUrl
        ]);
    }

    /**
     * Check if a phone number is verified on WhatsApp
     */
    public function checkNumberVerification($phoneNumber)
    {
        $formattedPhone = $this->formatPhoneNumber($phoneNumber);
        // Try different endpoint formats
        $requestUrl = "{$this->baseUrl}/check/{$formattedPhone}";

        Log::info('Checking number verification', [
            'original_phone' => $phoneNumber,
            'formatted_phone' => $formattedPhone,
            'request_url' => $requestUrl,
            'from_number' => $this->fromNumber
        ]);

        try {
            $headers = [
                "X-User-API-Key" => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ];

            // Add bearer token if available
            if (!empty($this->bearerToken)) {
                $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
            }

            Log::info('Making API request for number verification', [
                'url' => $requestUrl,
                'headers' => array_keys($headers),
                'api_key_length' => strlen($this->apiKey),
                'has_bearer_token' => !empty($this->bearerToken)
            ]);

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->retry(3, 100)
                ->get($requestUrl);

            Log::info('API response received for number verification', [
                'status_code' => $response->status(),
                'response_headers' => $response->headers(),
                'response_body_length' => strlen($response->body()),
                'response_body' => $response->body()
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info('Number verification successful', [
                    'response_data' => $responseData,
                    'is_verified' => $responseData['verified'] ?? false
                ]);

                return [
                    'success' => true,
                    'is_verified' => $responseData['verified'] ?? false,
                    'data' => $responseData
                ];
            }

            Log::error('Number verification API request failed', [
                'status_code' => $response->status(),
                'response_body' => $response->body(),
                'response_headers' => $response->headers()
            ]);

            return [
                'success' => false,
                'error' => 'API request failed with status: ' . $response->status(),
                'is_verified' => false
            ];
        } catch (\Exception $e) {
            Log::error('Number verification exception', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'request_url' => $requestUrl
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'is_verified' => false
            ];
        }
    }

    /**
     * Get groups for a verified phone number
     * Using correct 2Chat API endpoint: /groups/{phone_number}
     */
    public function getGroups($phoneNumber)
    {
        $formattedPhone = $this->formatPhoneNumber($phoneNumber);
        $requestUrl = "{$this->baseUrl}/groups/{$formattedPhone}";

        Log::info('Getting WhatsApp groups', [
            'original_phone' => $phoneNumber,
            'formatted_phone' => $formattedPhone,
            'request_url' => $requestUrl,
            'api_key_length' => strlen($this->apiKey)
        ]);

        try {
            $headers = [
                "X-User-API-Key" => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ];

            // Add bearer token if available
            if (!empty($this->bearerToken)) {
                $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
            }

            Log::info('Making API request for groups', [
                'url' => $requestUrl,
                'headers' => array_keys($headers),
                'api_key' => substr($this->apiKey, 0, 10) . '...', // Log first 10 chars for debugging
                'has_bearer_token' => !empty($this->bearerToken)
            ]);

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->retry(3, 100)
                ->get($requestUrl);

            Log::info('API response received for groups', [
                'status_code' => $response->status(),
                'response_headers' => $response->headers(),
                'response_body_length' => strlen($response->body()),
                'response_body' => $response->body()
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info('Groups API response parsed', [
                    'response_data' => $responseData,
                    'has_success_field' => isset($responseData['success']),
                    'success_value' => $responseData['success'] ?? null,
                    'groups_count' => count($responseData['data'] ?? [])
                ]);

                if (isset($responseData['success']) && $responseData['success']) {
                    $groups = $responseData['data'] ?? [];

                    Log::info('Groups retrieved successfully', [
                        'groups_count' => count($groups),
                        'groups_data' => $groups
                    ]);

                    return [
                        'success' => true,
                        'groups' => $groups
                    ];
                }

                Log::warning('Groups API returned unsuccessful response', [
                    'response_data' => $responseData
                ]);

                return [
                    'success' => false,
                    'error' => 'API returned unsuccessful response',
                    'groups' => []
                ];
            }

            Log::error('Groups API request failed', [
                'status_code' => $response->status(),
                'response_body' => $response->body(),
                'response_headers' => $response->headers(),
                'request_url' => $requestUrl
            ]);

            return [
                'success' => false,
                'error' => 'API request failed with status: ' . $response->status(),
                'groups' => []
            ];
        } catch (\Exception $e) {
            Log::error('Groups API exception', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'request_url' => $requestUrl
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'groups' => []
            ];
        }
    }

    /**
     * Get participants for a specific group
     * Using correct 2Chat API endpoint: /group/{group_uuid}
     */
    public function getGroupParticipants($phoneNumber, $groupId)
    {
        // Note: groupId should be the group UUID from the groups list
        $requestUrl = "{$this->baseUrl}/group/{$groupId}";

        Log::info('Getting group participants', [
            'phone_number' => $phoneNumber,
            'group_id' => $groupId,
            'request_url' => $requestUrl
        ]);

        try {
            $headers = [
                "X-User-API-Key" => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ];

            // Add bearer token if available
            if (!empty($this->bearerToken)) {
                $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
            }

            Log::info('Making API request for group participants', [
                'url' => $requestUrl,
                'headers' => array_keys($headers)
            ]);

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->retry(3, 100)
                ->get($requestUrl);

            Log::info('API response received for group participants', [
                'status_code' => $response->status(),
                'response_headers' => $response->headers(),
                'response_body_length' => strlen($response->body()),
                'response_body' => $response->body()
            ]);

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info('Group participants API response parsed', [
                    'response_data' => $responseData,
                    'has_success_field' => isset($responseData['success']),
                    'success_value' => $responseData['success'] ?? null,
                    'participants_count' => count($responseData['data']['participants'] ?? [])
                ]);

                if (isset($responseData['success']) && $responseData['success']) {
                    $participants = $responseData['data']['participants'] ?? [];

                    Log::info('Group participants retrieved successfully', [
                        'participants_count' => count($participants),
                        'participants_data' => $participants
                    ]);

                    return [
                        'success' => true,
                        'group_info' => $responseData['data'] ?? [],
                        'participants' => $participants
                    ];
                }

                Log::warning('Group participants API returned unsuccessful response', [
                    'response_data' => $responseData
                ]);

                return [
                    'success' => false,
                    'error' => 'API returned unsuccessful response',
                    'participants' => []
                ];
            }

            Log::error('Group participants API request failed', [
                'status_code' => $response->status(),
                'response_body' => $response->body(),
                'response_headers' => $response->headers(),
                'request_url' => $requestUrl
            ]);

            return [
                'success' => false,
                'error' => 'API request failed with status: ' . $response->status(),
                'participants' => []
            ];
        } catch (\Exception $e) {
            Log::error('Group participants API exception', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'request_url' => $requestUrl
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'participants' => []
            ];
        }
    }

    /**
     * Process groups and participants for a user
     */
    public function processUserGroups(User $user)
    {
        Log::info('Starting processUserGroups', [
            'user_id' => $user->id,
            'user_whatsapp_number' => $user->whatsapp_number,
            'user_name' => $user->name
        ]);

        if (!$user->whatsapp_number) {
            Log::warning('User does not have WhatsApp number configured', [
                'user_id' => $user->id
            ]);

            return [
                'success' => false,
                'error' => 'User does not have a WhatsApp number configured'
            ];
        }

        // Get groups for the verified number (skip verification check since we know it works)
        Log::info('Getting groups for number', [
            'user_id' => $user->id,
            'phone' => $user->whatsapp_number
        ]);

        $groupsResult = $this->getGroups($user->whatsapp_number);

        Log::info('Groups result', [
            'user_id' => $user->id,
            'groups_success' => $groupsResult['success'],
            'groups_count' => count($groupsResult['groups'] ?? []),
            'groups_error' => $groupsResult['error'] ?? null
        ]);

        if (!$groupsResult['success']) {
            Log::error('Failed to get groups', [
                'user_id' => $user->id,
                'groups_result' => $groupsResult
            ]);
            return $groupsResult;
        }

        $importedGroups = 0;
        $importedParticipants = 0;

        Log::info('Processing groups', [
            'user_id' => $user->id,
            'total_groups' => count($groupsResult['groups'])
        ]);

        foreach ($groupsResult['groups'] as $index => $groupData) {
            Log::info('Processing group', [
                'user_id' => $user->id,
                'group_index' => $index,
                'group_data' => $groupData
            ]);

            try {
                // Create or update group using the correct field names from 2Chat API
                $group = $user->groups()->updateOrCreate(
                    ['group_id' => $groupData['uuid']], // Use UUID as group_id
                    [
                        'group_name' => $groupData['wa_group_name'] ?? 'Unknown Group',
                        'group_description' => $groupData['wa_subject'] ?? '',
                        'participant_count' => $groupData['size'] ?? 0,
                        'is_verified' => true,
                        'last_scraped_at' => now(),
                    ]
                );

                Log::info('Group created/updated successfully', [
                    'user_id' => $user->id,
                    'group_id' => $group->id,
                    'group_uuid' => $groupData['uuid'],
                    'group_name' => $group->group_name
                ]);

                $importedGroups++;

                // Get participants for this group using the group UUID
                Log::info('Getting participants for group', [
                    'user_id' => $user->id,
                    'group_id' => $group->id,
                    'group_uuid' => $groupData['uuid']
                ]);

                $participantsResult = $this->getGroupParticipants($user->whatsapp_number, $groupData['uuid']);

                Log::info('Participants result for group', [
                    'user_id' => $user->id,
                    'group_id' => $group->id,
                    'participants_success' => $participantsResult['success'],
                    'participants_count' => count($participantsResult['participants'] ?? []),
                    'participants_error' => $participantsResult['error'] ?? null
                ]);

                if ($participantsResult['success']) {
                    foreach ($participantsResult['participants'] as $participantIndex => $participantData) {
                        Log::info('Processing participant', [
                            'user_id' => $user->id,
                            'group_id' => $group->id,
                            'participant_index' => $participantIndex,
                            'participant_data' => $participantData
                        ]);

                        try {
                            $participant = $group->participants()->updateOrCreate(
                                ['phone_number' => $participantData['phone_number']],
                                [
                                    'name' => $participantData['wa_pushname'] ?? 'Unknown',
                                    'is_admin' => $participantData['wa_is_admin'] ?? false,
                                    'is_business' => false, // Default to false for now
                                    'is_verified' => true, // All participants in groups are verified
                                    'joined_at' => $participantData['created_at'] ?? now(),
                                ]
                            );

                            Log::info('Participant created/updated successfully', [
                                'user_id' => $user->id,
                                'group_id' => $group->id,
                                'participant_id' => $participant->id,
                                'participant_name' => $participant->name,
                                'participant_phone' => $participant->phone_number,
                                'is_admin' => $participant->is_admin,
                                'is_business' => $participant->is_business
                            ]);

                            $importedParticipants++;
                        } catch (\Exception $e) {
                            Log::error('Failed to import participant', [
                                'user_id' => $user->id,
                                'group_id' => $group->id,
                                'participant' => $participantData,
                                'error' => $e->getMessage(),
                                'error_trace' => $e->getTraceAsString()
                            ]);
                        }
                    }
                } else {
                    Log::warning('Failed to get participants for group', [
                        'user_id' => $user->id,
                        'group_id' => $group->id,
                        'participants_result' => $participantsResult
                    ]);
                }

                Log::info('Group processed successfully', [
                    'user_id' => $user->id,
                    'group_id' => $group->id,
                    'group_name' => $group->group_name,
                    'participants_count' => count($participantsResult['participants'] ?? [])
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to process group', [
                    'user_id' => $user->id,
                    'group_data' => $groupData,
                    'error' => $e->getMessage(),
                    'error_trace' => $e->getTraceAsString()
                ]);
            }
        }

        Log::info('processUserGroups completed', [
            'user_id' => $user->id,
            'imported_groups' => $importedGroups,
            'imported_participants' => $importedParticipants
        ]);

        return [
            'success' => true,
            'imported_groups' => $importedGroups,
            'imported_participants' => $importedParticipants,
            'message' => "Successfully processed {$importedGroups} groups and {$importedParticipants} participants"
        ];
    }

    private function formatPhoneNumber($phoneNumber)
    {
        $originalNumber = $phoneNumber;

        // Remove all non-numeric characters
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);

        Log::info('Phone number formatting', [
            'original' => $originalNumber,
            'after_clean' => $phoneNumber,
            'length' => strlen($phoneNumber)
        ]);

        // If it starts with 0, replace with +234
        if (substr($phoneNumber, 0, 1) === '0') {
            $phoneNumber = '+234' . substr($phoneNumber, 1);
        }
        // If it doesn't start with + and is not already a full international number
        elseif (substr($phoneNumber, 0, 1) !== '+' && strlen($phoneNumber) <= 11) {
            $phoneNumber = '+234' . $phoneNumber;
        }
        // If it's already a full number without +, add +
        elseif (substr($phoneNumber, 0, 1) !== '+' && strlen($phoneNumber) > 11) {
            $phoneNumber = '+' . $phoneNumber;
        }

        Log::info('Phone number formatted', [
            'original' => $originalNumber,
            'formatted' => $phoneNumber,
            'final_length' => strlen($phoneNumber)
        ]);

        return $phoneNumber;
    }
}
