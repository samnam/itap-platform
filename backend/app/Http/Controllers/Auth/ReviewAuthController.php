<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ReviewClaimedUrl;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ReviewAuthController extends Controller
{
    /**
     * Get the claimed URL for the authenticated review user
     */
    public function getClaimedUrl(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->type !== 'review') {
            return response()->json([
                'message' => 'Unauthorized. Only review accounts can access this endpoint.'
            ], 403);
        }

        $claimedUrl = ReviewClaimedUrl::where('user_id', $user->id)->first();

        return response()->json([
            'claimed_url' => $claimedUrl?->claimed_url,
            'mobile_claimed_url' => $claimedUrl?->mobile_claimed_url,
        ]);
    }

    /**
     * Set or update the claimed URL for the authenticated review user.
     * Accepts a short Google Maps link, resolves it to a review link, and stores it.
     */
    public function setClaimedUrl(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->type !== 'review') {
            return response()->json([
                'message' => 'Unauthorized. Only review accounts can access this endpoint.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'claimed_url' => ['required', 'string', 'url', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid URL',
                'errors' => $validator->errors()
            ], 422);
        }

        $shortUrl = $request->claimed_url;

        \Log::info('ReviewAuth: setClaimedUrl started', [
            'user_id' => $user->id,
            'short_url' => $shortUrl,
        ]);

        // Step 1: Expand short URL
        $expandedUrl = $this->expandShortUrl($shortUrl);

        // Step 2: Extract place name or coordinates from expanded URL
        $query = $this->extractQueryFromUrl($expandedUrl);

        if (!$query) {
            \Log::warning('ReviewAuth: Step 2 - Could not extract place query from expanded URL', [
                'expanded_url' => $expandedUrl,
            ]);

            return response()->json([
                'message' => 'Could not extract place information from the provided URL.'
            ], 422);
        }

        // Step 3: Search Google Places API and get review link + place_id
        $result = $this->getReviewLinkFromQuery($query);

        if (!$result) {
            \Log::warning('ReviewAuth: Step 3 - Could not generate review link', [
                'query' => $query,
            ]);

            return response()->json([
                'message' => 'Could not find a Google review link for the provided location.'
            ], 422);
        }

        $mobileClaimedUrl = 'https://search.google.com/local/writereview/mobile?placeid=' . $result['place_id'];

        $claimedUrl = ReviewClaimedUrl::updateOrCreate(
            ['user_id' => $user->id],
            [
                'claimed_url' => $result['review_link'],
                'mobile_claimed_url' => $mobileClaimedUrl,
                'place_id' => $result['place_id'],
            ]
        );

        \Log::info('ReviewAuth: Claimed URL saved successfully', [
            'user_id' => $user->id,
            'claimed_url' => $claimedUrl->claimed_url,
            'mobile_claimed_url' => $claimedUrl->mobile_claimed_url,
            'place_id' => $claimedUrl->place_id,
        ]);

        return response()->json([
            'message' => 'Claimed URL updated successfully',
            'claimed_url' => $claimedUrl->claimed_url,
            'mobile_claimed_url' => $claimedUrl->mobile_claimed_url,
        ]);
    }

    /**
     * Expand a short Google Maps URL by following redirects.
     */
    private function expandShortUrl(string $shortUrl): string
    {
        $client = new Client([
            'allow_redirects' => ['track_redirects' => true],
            'timeout' => 10,
        ]);

        try {
            $response = $client->get($shortUrl);
            $redirectHistory = $response->getHeader('X-Guzzle-Redirect-History');

            return end($redirectHistory) ?: $shortUrl;
        } catch (\Throwable $e) {
            return $shortUrl;
        }
    }

    /**
     * Extract place name or coordinates from an expanded Google Maps URL.
     */
    private function extractQueryFromUrl(string $url): ?string
    {
        // Try to get place name from /place/Name pattern
        if (preg_match('/\/place\/([^\/@]+)/', $url, $matches)) {
            return urldecode(str_replace('+', ' ', $matches[1]));
        }

        // Fallback: extract coordinates
        if (preg_match('/@([-0-9.]+),([-0-9.]+)/', $url, $matches)) {
            return $matches[1] . ',' . $matches[2];
        }

        return null;
    }

    /**
     * Search Google Places API (v1) for the query and return the write-a-review URI + place_id.
     *
     * @return array{review_link: string, place_id: string}|null
     */
    private function getReviewLinkFromQuery(string $query): ?array
    {
        $apiKey = config('services.google.maps_api_key');

        if (!$apiKey) {
            return null;
        }

        $client = new Client(['timeout' => 10]);

        try {
            $response = $client->post('https://places.googleapis.com/v1/places:searchText', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'places.googleMapsLinks,places.id',
                ],
                'json' => [
                    'textQuery' => $query,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            $placeId = $data['places'][0]['id'] ?? null;
            $writeAReviewUri = $data['places'][0]['googleMapsLinks']['writeAReviewUri'] ?? null;

            // Prefer the writeAReviewUri from the API response
            if ($writeAReviewUri && $placeId) {
                return [
                    'review_link' => $writeAReviewUri,
                    'place_id' => $placeId,
                ];
            }

            if ($writeAReviewUri) {
                // Extract place_id from the URI as fallback
                $extractedPlaceId = $this->extractPlaceIdFromUri($writeAReviewUri);
                return [
                    'review_link' => $writeAReviewUri,
                    'place_id' => $extractedPlaceId ?? '',
                ];
            }

            // Fallback: if we have a place ID from the old API, build the review link
            return $this->getReviewLinkFromPlaceId($query);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Fallback: Use the legacy Places API to find place ID and build review link.
     *
     * @return array{review_link: string, place_id: string}|null
     */
    private function getReviewLinkFromPlaceId(string $query): ?array
    {
        $apiKey = config('services.google.maps_api_key');

        if (!$apiKey) {
            return null;
        }

        try {
            $url = 'https://maps.googleapis.com/maps/api/place/findplacefromtext/json?' . http_build_query([
                'input' => $query,
                'inputtype' => 'textquery',
                'fields' => 'place_id',
                'key' => $apiKey,
            ]);

            $response = json_decode(file_get_contents($url), true);

            $placeId = $response['candidates'][0]['place_id'] ?? null;

            if (!$placeId) {
                return null;
            }

            $reviewLink = "https://search.google.com/local/writereview?placeid={$placeId}";

            return [
                'review_link' => $reviewLink,
                'place_id' => $placeId,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Extract place_id from a Google review URI (e.g. ?placeid=ChIJ...).
     */
    private function extractPlaceIdFromUri(string $uri): ?string
    {
        $queryString = parse_url($uri, PHP_URL_QUERY);
        parse_str($queryString ?? '', $params);

        return $params['placeid'] ?? null;
    }
}
