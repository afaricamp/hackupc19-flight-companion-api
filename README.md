# Flight Companion API

API that collects and processes the data for the Flight Companion game: passengers play during a flight, and their scores add up for their flight and for the airport the flight departed from.

You can check the game repo -> https://github.com/ArnauAguilarEmanuel/HackUPV2019

> **Version 2.** The endpoints changed in December 2026 (login returns a token, games need it, rankings are `GET`). The original 2019 game client uses the old endpoints and does not work with this version without changes.

## Requirements

- PHP 8.3 or newer with the `pdo_sqlite` (or `pdo_mysql`/`pdo_pgsql`) extension
- Composer
- An [AeroDataBox](https://rapidapi.com/aedbx-aedbx/api/aerodatabox) key from RapidAPI. Without it, login still works but returns no flight data.

## Setup

```sh
composer setup          # installs dependencies, creates .env and the SQLite database, runs the migrations
php artisan db:seed     # optional: five airports with one flight each
php artisan serve
```

Set `AERODATABOX_KEY` in `.env`. SQLite is fine for development; for production with many players, use MySQL or PostgreSQL (change the `DB_*` variables).

Run the scheduler (`php artisan schedule:work`, or a cron entry for `php artisan schedule:run` every minute) so that expired boarding passes are deleted every day.

### Settings

| Variable | Default | Meaning |
|---|---|---|
| `GAME_MAX_SCORE` | `1000000` | Highest score one game may report |
| `GAME_MAX_MULTIPLIER` | `10` | Highest multiplier one game may report |
| `GAME_BOARDING_PASS_HOURS` | `24` | Hours a login token is valid |
| `GAME_FLIGHT_INFO_REFRESH_MINUTES` | `15` | Minutes before a login asks AeroDataBox again about the same flight |
| `AERODATABOX_TIMEOUT` | `10` | Seconds to wait for AeroDataBox |

## Checks

```sh
composer test       # PHPUnit
composer lint       # code style (Pint); `composer format` fixes it
composer analyse    # static analysis (Larastan)
composer audit      # known vulnerabilities in dependencies
```

GitHub Actions runs them on every pull request and push to `master`: Pint, Larastan (level 9) and the tests on PHP 8.3, 8.4 and 8.5 with SQLite, and on MySQL 8.4 and PostgreSQL 17 (`.github/workflows/ci.yml`). `composer validate` and `composer audit` run when the dependencies change and every Monday (`.github/workflows/security.yml`).

## How it works

- A **flight** is a flight number on a date: `VY3306` today and `VY3306` tomorrow are different flights with different rankings.
- **Login** creates the user and the flight if they do not exist, asks AeroDataBox where the flight departs from (at most once every 15 minutes per flight), and returns a **boarding pass**: a token bound to that user and that flight.
- **Recording a game** needs the boarding pass. The game multiplier is added to the flight multiplier, and the game score is multiplied by the new flight multiplier: the more people play on a flight, the more each game is worth.
- Players have no password: the game identifies them by name. The boarding pass only stops anyone from recording games for another player or on another flight.

## Endpoints

All endpoints are under `/api/v2`, take form or JSON parameters, and answer with JSON.

| Method | Path | Auth | Description |
|---|---|---|---|
| `POST` | `/login` | | Start playing on a flight |
| `POST` | `/games` | Boarding pass | Record a finished game |
| `GET` | `/flights/{flight}/users/{user}/games` | | Best games of a player on a flight |
| `GET` | `/flights/{flight}/ranking` | | Passengers of a flight by total score |
| `GET` | `/airports/{airport}/ranking` | | Flights of an airport by score |

### Errors

| Status | When |
|---|---|
| `401` | `POST /games` without a valid boarding pass |
| `404` | Unknown flight, user or airport |
| `422` | Invalid parameters; `errors` lists them per field |
| `429` | Too many requests: 10 logins and 60 requests in total per minute and IP |

```json
{
    "message": "The score field must not be greater than 1000000.",
    "errors": {
        "score": ["The score field must not be greater than 1000000."]
    }
}
```

### Login

`POST /api/v2/login`

| Parameter | Type | Description |
|---|---|---|
| `user_name` | string, max 50 | Player name. The same name is the same player. |
| `flight_number` | string | IATA or ICAO flight number. Spaces and dashes are ignored and letters are upper-cased (`vy-3306` → `VY3306`). |
| `date` | `YYYY-MM-DD`, optional | Local date of the flight, from yesterday to tomorrow. Defaults to today (UTC). |

Response `201`:

```json
{
    "token": "3f9c…64 hex characters",
    "expires_at": "2026-12-10T10:00:00+00:00",
    "user": {"id": 1, "name": "Arnau"},
    "flight": {
        "id": 12,
        "number": "VY3306",
        "date": "2026-12-09",
        "departure": "Barcelona",
        "arrival": "Moscow, Sheremetyevo",
        "status": "Arrived",
        "airport_id": 7,
        "score": 0,
        "multiplier": 0
    }
}
```

Keep the `token`: it is shown only once. When AeroDataBox does not know the flight or fails, `departure`, `arrival`, `status` and `airport_id` are `null`, unless an earlier login already stored them.

### Record a game

`POST /api/v2/games` with the header `Authorization: Bearer <token>`

| Parameter | Type | Description |
|---|---|---|
| `score` | number, 0 to `GAME_MAX_SCORE` | Points the player won. A comma is accepted as decimal separator (`"100,5"`). |
| `multiplier` | number, 0 to `GAME_MAX_MULTIPLIER` | Booster the player won. Same format. |

The user and the flight come from the boarding pass. Response `201`:

```json
{
    "game": {"id": 4, "user_id": 1, "flight_id": 12, "score": 2000, "multiplier": 0.5, "played_at": "2026-12-09T10:05:00+00:00"},
    "flight": {"id": 12, "number": "VY3306", "date": "2026-12-09", "…": "…", "score": 2100, "multiplier": 2},
    "top_games": [
        {"id": 4, "user_id": 1, "flight_id": 12, "score": 2000, "multiplier": 0.5, "played_at": "2026-12-09T10:05:00+00:00"}
    ]
}
```

`game.score` is the score after the flight multiplier. `top_games` are the player's five best games on this flight.

### Best games of a player

`GET /api/v2/flights/{flight}/users/{user}/games?limit=5`

`limit` is optional, from 1 to 100, default 5. Response `200`:

```json
{
    "games": [
        {"id": 8, "user_id": 2, "flight_id": 41, "score": 16950, "multiplier": 3, "played_at": "2026-12-09T10:05:00+00:00"}
    ]
}
```

### Flight ranking

`GET /api/v2/flights/{flight}/ranking?limit=50`

`limit` is optional, from 1 to 100, default 50. Response `200`:

```json
{
    "flight": {"id": 41, "number": "VLG6526", "…": "…"},
    "passengers": [
        {"user_id": 2, "name": "Arnau", "total_score": 713, "total_multiplier": 1.2, "games": 2},
        {"user_id": 3, "name": "Marc", "total_score": 244.2, "total_multiplier": 1.1, "games": 1}
    ]
}
```

### Airport ranking

`GET /api/v2/airports/{airport}/ranking?limit=50`

`limit` is optional, from 1 to 100, default 50. Response `200`:

```json
{
    "airport": {"id": 7, "name": "Barcelona"},
    "flights": [
        {"id": 1, "number": "VY3306", "date": "2026-12-09", "…": "…", "score": 158684, "multiplier": 12.5}
    ]
}
```
