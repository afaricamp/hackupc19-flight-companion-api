<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Game limits
    |--------------------------------------------------------------------------
    |
    | The highest score and multiplier a single game may report. Anything above
    | is rejected, so one request cannot flood the leaderboards.
    |
    */

    'max_score' => (int) env('GAME_MAX_SCORE', 1000000),

    'max_multiplier' => (float) env('GAME_MAX_MULTIPLIER', 10),

    /*
    |--------------------------------------------------------------------------
    | Boarding passes
    |--------------------------------------------------------------------------
    |
    | Login gives the player a boarding pass: a bearer token bound to one user
    | and one flight, needed to record games. It expires after these hours.
    |
    */

    'boarding_pass_hours' => (int) env('GAME_BOARDING_PASS_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Flight data
    |--------------------------------------------------------------------------
    |
    | Minutes before a login asks the flight data API again about a flight, so
    | that every login does not spend a paid API request.
    |
    */

    'flight_info_refresh_minutes' => (int) env('GAME_FLIGHT_INFO_REFRESH_MINUTES', 15),

];
