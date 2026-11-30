CedarActive
CS 2450 — Software Engineering | Southern Utah University

Developed by Carlos Silva and Diego Zalles.
Overview
CedarActive helps users discover recreational sports events in Cedar City, Utah. The Assignment 4 prototype implements the Find a Sports Event use case using fictional JSON data.
Live demonstration
Render deployment is in progress. Public URL and successful end-to-end verification are pending. The deployed PHP endpoint retrieves three events, but a PHP header warning currently prevents the browser from parsing the response. A fix has been proposed and must be retested.
Run locally
1. Install XAMPP with PHP 8.x and Apache. Install Git if cloning.
2. From a terminal, run cd C:/xampp/htdocs and git clone https://github.com/Silvacar005/CedarActive.git (or download and extract the repository there as CedarActive).
3. Use the branch containing the working prototype; after reviewed merges, use main.
4. Start Apache in XAMPP. MySQL is not required.
5. Open http://localhost/CedarActive/ui/ in a browser. Internet access is required for Leaflet and OpenStreetMap tiles.
Features and testing
- Interactive map and event markers with location, address, date, time and available spots.
- Sport, date and time filters; reset filters; clear no-results message.
- PHP JSON endpoint and repository-backed event retrieval.
- Local testing confirmed by the developer; public end-to-end testing pending.
Try All Sports (3 events), Soccer (1), Tennis (0), December 11, 2026 (Basketball), 15:00 (Volleyball), and reset (3). Select a marker to view details.
Architecture
Browser (HTML/CSS/JavaScript/Leaflet) → ui/get_events.php → EventCatalog / EventFilter → EventRepository → events.json. The browser also requests OpenStreetMap tiles. Date/time filters currently run in JavaScript. The repository pattern preserves a path to future MySQL integration.
Component	Location
UI and endpoint	ui/
Catalog and domain classes	event_catalog_service/
JSON repository	event_repository/
Participation skeleton	participation_service/, participation_repository/
Future database	database/, config/
Previous assignments	docs/
Deployment	Dockerfile, .dockerignore


Requirements
ID	Status	Implementation
FR-1	Prototype implemented	ui/js/events.js, loadEvents(); EventCatalog::getAvailableSportsEvents()
FR-2	Prototype implemented	ui/js/events.js, popup details
FR-3	Not yet	Join event
FR-4	Not yet	Create event
FR-5	Not yet	Update participant availability
FR-6	Prototype implemented	ui/js/events.js, marker.bindPopup()


Current data storage: JSON instead of MySQL
Although MySQL was part of the original architecture, we have not integrated SQL into the working prototype yet. We temporarily use event_repository/events.json to simplify local setup, testing, and deployment on Render, and to allow the professor to access the demonstration without configuring a database server or credentials. This also allows the team to focus on completing the Find a Sports Event use case.

JSON is a temporary solution, not a replacement for the planned database architecture. The SQL schema and seed scripts remain in database/ for future development. We plan to integrate MySQL through the existing repository layer to support persistent event creation, participation records, and dynamic participant availability.
Design changes and limitations
Event details appear in map popups; date and time filtering uses exact matches in JavaScript. All events are fictional with fixed dates and counts. Creation, joining, authentication and dynamic capacity updates are not implemented. Free hosting may have cold starts. Performance and accessibility targets have not been formally verified.
Deployment and team workflow
Render runs PHP/Apache using Docker. After the deployment branch is reviewed and merged, configure Render to deploy main automatically on commit. For every change, create a feature branch from updated main, test, commit, push, open a pull request, obtain teammate review, merge, and verify the public site. Never commit credentials or .env files.
Future work
Integrate MySQL, implement creation and participation, update capacity dynamically with concurrency protection, add authentication, move date/time filtering to the service, and improve automated testing and accessibility.