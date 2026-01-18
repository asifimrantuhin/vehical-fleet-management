<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleMapsService
{
    protected $apiKey;
    protected $baseUrl = 'https://maps.googleapis.com/maps/api';

    public function __construct()
    {
        $this->apiKey = config('services.google_maps.api_key');
    }

    public function geocode(string $address): ?array
    {
        try {
            $response = Http::get("{$this->baseUrl}/geocode/json", [
                'address' => $address,
                'key' => $this->apiKey,
            ]);

            $data = $response->json();

            if ($data['status'] === 'OK' && !empty($data['results'])) {
                $location = $data['results'][0]['geometry']['location'];
                return [
                    'lat' => $location['lat'],
                    'lng' => $location['lng'],
                ];
            }

            Log::warning('Geocoding failed', ['address' => $address, 'status' => $data['status']]);
            return null;
        } catch (\Exception $e) {
            Log::error('Geocoding error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getRoute(string $origin, string $destination): ?array
    {
        try {
            $response = Http::get("{$this->baseUrl}/directions/json", [
                'origin' => $origin,
                'destination' => $destination,
                'key' => $this->apiKey,
            ]);

            $data = $response->json();

            if ($data['status'] === 'OK' && !empty($data['routes'])) {
                $route = $data['routes'][0]['legs'][0];
                return [
                    'distance' => $route['distance']['value'], // in meters
                    'duration' => $route['duration']['value'], // in seconds
                ];
            }

            Log::warning('Route calculation failed', ['origin' => $origin, 'destination' => $destination]);
            return null;
        } catch (\Exception $e) {
            Log::error('Route calculation error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getDistanceMatrix(array $origins, array $destinations): ?array
    {
        try {
            $response = Http::get("{$this->baseUrl}/distancematrix/json", [
                'origins' => implode('|', $origins),
                'destinations' => implode('|', $destinations),
                'key' => $this->apiKey,
            ]);

            $data = $response->json();

            if ($data['status'] === 'OK') {
                return $data['rows'];
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Distance matrix error', ['error' => $e->getMessage()]);
            return null;
        }
    }
}

