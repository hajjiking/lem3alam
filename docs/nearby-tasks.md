# Nearby Tasks Module

## Overview

The Nearby Tasks module lets taskers discover location-matched jobs from the mobile dashboard using the same Laravel API and database as the web platform.

## Mobile User Flow

1. Open `Nearby tasks` from the tasker dashboard.
2. Grant location consent.
3. The app reads device location, updates the backend user coordinates, and requests nearby tasks.
4. Tasks are filtered by:
   - open/unassigned status
   - tasker availability
   - tasker skill categories
   - task-required skills when present
   - selected search radius
   - dismissed/saved preferences
5. The tasker can:
   - accept: submits a fast application
   - save: persists the task for later review
   - dismiss: hides the task from future nearby feeds

## API Endpoints

### Tasker APIs

- `GET /api/v1/nearby-tasks`
  - Auth: Sanctum
  - Query:
    - `page`
    - `per_page`
    - `radius`
    - `saved_only`
  - Response:
    - paginated nearby tasks
    - settings meta: radius bounds, refresh interval, notification urgency

- `POST /api/v1/tasks/{task}/save-nearby`
  - Saves a nearby task for the authenticated tasker

- `DELETE /api/v1/tasks/{task}/save-nearby`
  - Removes saved state

- `POST /api/v1/tasks/{task}/dismiss-nearby`
  - Dismisses a nearby task for the authenticated tasker

### Admin APIs

- `GET /api/v1/admin/nearby-task-settings`
  - Returns current nearby task defaults

- `PUT /api/v1/admin/nearby-task-settings`
  - Updates:
    - `default_radius_km`
    - `min_radius_km`
    - `max_radius_km`
    - `refresh_interval_minutes`
    - `notification_min_urgency`
    - `notifications_enabled`

## Data Storage

### `nearby_task_settings`

Stores global controls for the nearby-tasks feature.

### `tasker_task_preferences`

Stores per-tasker feed preferences:

- saved state
- dismissed state
- notification bookkeeping

## Operations & Maintenance

- Run `php artisan migrate` after deployment.
- Monitor:
  - usage of `GET /api/v1/nearby-tasks`
  - nearby task acceptance volume through applications
  - task dismiss/save ratios
  - refresh cadence and error rates in mobile analytics/crash monitoring
- If matching needs tuning, adjust admin settings before changing code.

## Privacy Notes

- The mobile app asks for explicit consent before using location for nearby matching.
- Location is transmitted only to authenticated backend endpoints already used by the app.
- The feed uses periodic refresh instead of aggressive live tracking to reduce battery impact.

