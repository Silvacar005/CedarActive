# CedarActive Acceptance Tests

Use separate sessions for join participants. Obtain the CSRF token from `get_events.php` when testing POST endpoints directly.

| Test ID | Requirement | Steps / Input | Expected Result | Actual Result | Pass/Fail |
|---|---|---|---|---|---|
| AT-01 | US-1 / FR-1, FR-6 | Open the seeded map. Count markers and open one marker popup. | Available future events show as markers; popup details are reachable. | NOT RUN | NOT RUN |
| AT-02 | US-1 / FR-1, FR-2, FR-6 | Select All Sports, then each sport filter. | Markers/results correspond to the selected sport. | NOT RUN | NOT RUN |
| AT-03 | US-1 / FR-1, FR-2 | Select a date and a time, then reset all filters. | Only matching future events remain; reset restores all applicable events. | NOT RUN | NOT RUN |
| AT-04 | US-1 / FR-1 | Filter for Tennis or another combination with no seeded match. | Page displays exactly `No events found.`. | NOT RUN | NOT RUN |
| AT-05 | US-2 / FR-3, FR-5 | Join an event with 2+ spots. | Join succeeds and available spots decreases by exactly one. | NOT RUN | NOT RUN |
| AT-06 | US-2 / FR-3, FR-5 | Leave the event joined in AT-05. | Leave succeeds and available spots restores by exactly one. | NOT RUN | NOT RUN |
| AT-07 | US-2 / FR-3 | Attempt to join the same event twice in one session. | Second attempt is rejected as already joined. | NOT RUN | NOT RUN |
| AT-08 | US-2 / FR-3 | Use capacity 2 and three separate sessions to join. | First two joins succeed; third session receives a full-event rejection. | NOT RUN | NOT RUN |
| AT-09 | US-3 / FR-4 | POST or use the form to create a valid future event at 37.6775, -113.0619. | Successful creation returns 302 and the event appears on the map. | NOT RUN | NOT RUN |
| AT-10 | US-3 / FR-4 | Submit a past date through the create-event form. | Creation returns 200 with a validation error and no event is created. | NOT RUN | NOT RUN |
| AT-11 | US-3 / FR-4 | Submit a map location outside Iron County, for example 40.7608, -111.8910. | Creation is rejected with an Iron County validation message and no event is created. | NOT RUN | NOT RUN |
| AT-12 | US-2 / US-3 / FR-3, FR-4 | Repeat a join within 10 seconds and repeat creation within 60 seconds in the same session. | Join receives the cooldown response; create is rejected until the minute expires. | NOT RUN | NOT RUN |
