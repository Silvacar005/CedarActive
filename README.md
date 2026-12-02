# CedarActive

CS 2450 — Software Engineering | Southern Utah University

Developed by Carlos Silva and Diego Zalles.

## Overview
CedarActive helps users discover and create recreational sports events in Cedar City and other Iron County communities. The website uses TiDB Cloud through PHP repositories and a Render-hosted Apache container.

## Implementation status
- Homepage map and sport/date/time filtering
- Create-event form with server-side validation and CSRF protection
- Event joining with a session-based anonymous participant key
- Atomic capacity updates protected by database transactions and row locks
- Duplicate join prevention and short repeated-action cooldown
- Responsive homepage and event popups
- Verified Iron County venue names and coordinates in seed data

## Supported sports
Soccer, basketball, volleyball, tennis, pickleball, baseball, softball, football, running, cycling, and golf.

## Database setup
The application reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` from environment variables. Render should contain Carlos's TiDB credentials; do not commit credentials or `.env` files.

Run `database/schema.sql`, then `database/seed.sql` when initializing a new development database. Existing TiDB databases need the `event_participants` table created once from the schema. The join transaction locks the selected event row, rechecks capacity, rejects duplicate participant keys, inserts participation, and increments `participant_count` atomically.

## Spam and misuse protections
- CSRF token for event creation and joining
- One-minute event creation cooldown
- Ten-second join cooldown
- Session-generated player key to prevent joining the same event twice
- Server-side sport, location, date, time, capacity, and method validation

The session key is a lightweight prototype identity, not authentication. It can change in a private browsing session or after a session expires.

## Venue verification
Real venue names and coordinates used in `database/seed.sql` were checked with OpenStreetMap in December 2026. The seed addresses are intentionally limited to Cedar City and Iron County rather than presenting unverified street addresses.

## Testing checklist
1. Open the homepage and verify every supported sport appears in the filter.
2. Select a sport, date, or time and verify the matching markers/results.
3. Create a future event with an approved venue and valid capacity.
4. Join an event and verify the available-spots count decreases.
5. Try to join the same event twice and verify the duplicate rejection.
6. Join the last spot and verify a second player sees the event as full.
7. Submit repeat join/create requests and verify cooldown or CSRF protection.

## Design changes from A3
The original design specified MySQL. The implemented deployment uses TiDB Cloud, a MySQL-compatible distributed database. The application keeps the same PDO, repository, and transaction architecture while using Render environment variables and a TiDB port of 4000.

## Live demonstration

**[Open CedarActive on Render](https://cedaractive.onrender.com/)**

Access the prototype directly through your browser. No local installation, XAMPP, PHP configuration, or MySQL server is required. An internet connection is needed for the interactive map. Free Render hosting may take a moment to wake up after inactivity.

The deployed PHP endpoint has successfully retrieved all three sample events. Final verification of the browser-side event loading fix is pending.

## Features and testing
- Interactive map and event markers with location, address, date, time and available spots.
- Sport, date and time filters; reset filters; clear no-results message.
- PHP JSON endpoint and repository-backed event retrieval.
- Local testing confirmed by the developer; public end-to-end testing pending.

Try All Sports (3 events), Soccer (1), Tennis (0), December 11, 2026 (Basketball), 15:00 (Volleyball), and reset (3). Select a marker to view details.

## Architecture
Browser (HTML/CSS/JavaScript/Leaflet) → `ui/get_events.php` → EventCatalog / EventFilter → EventRepository → `events.json`. The browser also requests OpenStreetMap tiles. Date/time filters currently run in JavaScript. The repository pattern preserves a path to future MySQL integration.

| Component | Location |
|---|---|
| UI and endpoint | `ui/` |
| Catalog and domain classes | `event_catalog_service/` |
| JSON repository | `event_repository/` |
| Participation skeleton | `participation_service/`, `participation_repository/` |
| Future database | `database/`, `config/` |
| Previous assignments | `docs/` |
| Deployment | `Dockerfile`, `.dockerignore` |

## Requirements
| ID | Status | Implementation |
|---|---|---|
| FR-1 | Prototype implemented | `ui/js/events.js`, `loadEvents()`; `EventCatalog::getAvailableSportsEvents()` |
| FR-2 | Prototype implemented | `ui/js/events.js`, popup details |
| FR-3 | Not yet | Join event |
| FR-4 | Not yet | Create event |
| FR-5 | Not yet | Update participant availability |
| FR-6 | Prototype implemented | `ui/js/events.js`, `marker.bindPopup()` |

## Current data storage: JSON instead of MySQL
Although MySQL was part of the original architecture, we have not integrated SQL into the working prototype yet. We temporarily use `event_repository/events.json` to simplify local setup, testing, and deployment on Render, and to allow the professor to access the demonstration without configuring a database server or credentials. This also allows the team to focus on completing the Find a Sports Event use case.

JSON is a temporary solution, not a replacement for the planned database architecture. The SQL schema and seed scripts remain in `database/` for future development. We plan to integrate MySQL through the existing repository layer to support persistent event creation, participation records, and dynamic participant availability.

## Design changes and limitations
Event details appear in map popups; date and time filtering uses exact matches in JavaScript. All events are fictional with fixed dates and counts. Creation, joining, authentication and dynamic capacity updates are not implemented. Free hosting may have cold starts. Performance and accessibility targets have not been formally verified.

## Deployment and team workflow
Render runs PHP/Apache using Docker. After the deployment branch is reviewed and merged, configure Render to deploy `main` automatically on commit. For every change, create a feature branch from updated main, test, commit, push, open a pull request, obtain teammate review, merge, and verify the public site. Never commit credentials or `.env` files.

## Future work
Integrate MySQL, implement creation and participation, update capacity dynamically with concurrency protection, add authentication, move date/time filtering to the service, and improve automated testing and accessibility.
