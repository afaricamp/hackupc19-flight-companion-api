<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AeroDataBox
    |--------------------------------------------------------------------------
    |
    | Flight data API (through RapidAPI) used on login to find the departure
    | airport, the arrival airport and the status of the player's flight.
    |
    */

    'aerodatabox' => [
        'url' => env('AERODATABOX_URL', 'https://aerodatabox.p.rapidapi.com'),
        'key' => env('AERODATABOX_KEY'),
        'timeout' => (int) env('AERODATABOX_TIMEOUT', 10),
    ],

];
