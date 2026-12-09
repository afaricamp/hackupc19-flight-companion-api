<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Client for the AeroDataBox flight data API.
 */
class FlightDataClient
{
    /**
     * Returns the departure, arrival and status of a flight on a local date, or
     * null when there is no API key, or the API does not know the flight, fails
     * or cannot be reached. The game works without this data, so failures are
     * logged and not thrown.
     */
    public function find(string $flightNumber, CarbonImmutable $date): ?FlightInfo
    {
        $key = config('services.aerodatabox.key');
        if (! is_string($key) || $key === '') {
            return null;
        }

        $url = config()->string('services.aerodatabox.url');

        try {
            $response = Http::baseUrl($url)
                ->withHeaders([
                    'x-rapidapi-host' => (string) parse_url($url, PHP_URL_HOST),
                    'x-rapidapi-key' => $key,
                ])
                ->acceptJson()
                ->timeout(config()->integer('services.aerodatabox.timeout'))
                ->get('flights/number/'.rawurlencode($flightNumber).'/'.$date->toDateString());
        } catch (ConnectionException $e) {
            Log::warning('Flight data API unreachable', ['flight' => $flightNumber, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Flight data API request failed', ['flight' => $flightNumber, 'status' => $response->status()]);

            return null;
        }

        // The API answers 204 with an empty body when it does not know the flight.
        // A flight with several legs on the same date returns one item per leg:
        // the first one is used.
        $flight = $response->json('0');
        if (! is_array($flight)) {
            return null;
        }

        $departure = data_get($flight, 'departure.airport.name');
        if (! is_string($departure) || $departure === '') {
            return null;
        }

        $arrival = data_get($flight, 'arrival.airport.name');
        $status = data_get($flight, 'status');

        return new FlightInfo(
            departure: $departure,
            arrival: is_string($arrival) ? $arrival : '',
            status: is_string($status) ? $status : '',
        );
    }
}
