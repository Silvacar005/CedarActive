# Cedar Active — Assignment 4 starter

This is a skeleton, not a completed prototype. The map runs; database integration and event features remain TODO.

## Local setup (Windows)
1. Install XAMPP (Apache/PHP), MySQL Server, MySQL Workbench and Git.
2. Place the CedarActive folder in C:/xampp/htdocs (or your configured Apache DocumentRoot).
3. Start your MySQL server. Do not start a second MySQL server on the same port.
4. Connect in Workbench and execute database/schema.sql, then database/seed.sql once on a fresh database.
5. Copy .env.example to .env and fill in your own local credentials. The starter does not read these yet. Never commit .env. Keep configuration outside the public document root or deny HTTP access before using real credentials.
6. Start Apache and open http://localhost/CedarActive/ui/ (adjust for your port and document root). Internet access is needed for Leaflet and map tiles.

## Team workflow
Commit the skeleton to main once. Invite your teammate. Create separate feature branches, commit changes, open pull requests, have the other teammate review before merging. Each member must contribute at least one commit; at least two reviewed and merged PRs are required.

## Planned core use case
Find a Sports Event: load map and events, filter by sport/date/time, show matching markers, select marker and display details. If no matches, show No events found.

## Not built yet
Database connection, event retrieval, filtering, event details, creation, joining, capacity updates. Add actual A1–A3 documents in docs/.

## Design notes
The UI folder is named ui. A config folder is proposed for connection configuration. Class files are placeholders; implement methods matching the submitted A2 diagram.
