const sportFilter = document.getElementById("sportFilter");
const dateFilter = document.getElementById("dateFilter");
const timeFilter = document.getElementById("timeFilter");
const searchButton = document.getElementById("searchButton");
const resetButton = document.getElementById("resetButton");
const eventMessage = document.getElementById("eventMessage");

async function loadEvents() {

    const sport = sportFilter.value;
    const date = dateFilter.value;
    const time = timeFilter.value;

    eventMarkers.clearLayers();
    eventMessage.textContent = "Loading events...";

    try {

        const response = await fetch(
            "get_events.php?sport=" + encodeURIComponent(sport),
            { cache: "no-store" }
        );

        if (!response.ok) {
            throw new Error("Request failed.");
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message);
        }

        // Get the current date and time in Utah.
        const now = new Intl.DateTimeFormat("sv-SE", {
            timeZone: "America/Denver",
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit",
            hourCycle: "h23"
        }).format(new Date());

        // Filter upcoming events.
        const filteredEvents = data.events.filter(event => {

            const matchesDate =
                !date || event.date === date;

            const matchesTime =
                !time || event.time === time;

            const isUpcoming =
                event.date + " " + event.time > now;

            return matchesDate &&
                   matchesTime &&
                   isUpcoming;
        });

        if (filteredEvents.length === 0) {

            eventMessage.textContent = "No events found.";
            return;
        }

        // Group events by their location ID.
        const groupedLocations = new Map();

        filteredEvents.forEach(event => {

            const locationId =
                String(event.location.locationId);

            if (!groupedLocations.has(locationId)) {

                groupedLocations.set(locationId, {
                    location: event.location,
                    events: []
                });
            }

            groupedLocations.get(locationId).events.push(event);
        });

        eventMessage.textContent =
            filteredEvents.length +
            " sports event(s) found at " +
            groupedLocations.size +
            " location(s).";

        // Create one marker for each location.
        groupedLocations.forEach(group => {

            const location = group.location;

            const marker = L.marker([
                location.latitude,
                location.longitude
            ]);

            const popup = document.createElement("div");

            const locationTitle =
                document.createElement("h3");

            locationTitle.textContent = location.name;
            popup.appendChild(locationTitle);

            const address = document.createElement("p");

            address.textContent =
                location.address || "";

            popup.appendChild(address);

            const eventCount =
                document.createElement("p");

            eventCount.textContent =
                group.events.length +
                " upcoming sports event(s)";

            popup.appendChild(eventCount);

            // Display every event at this location.
            group.events.forEach(event => {

                const divider =
                    document.createElement("hr");

                popup.appendChild(divider);

                const details = createEventDetails(
                    event,
                    data.csrfToken
                );

                popup.appendChild(details);
            });

            // Allow users to create another event here.
            const divider = document.createElement("hr");
            popup.appendChild(divider);

            const createButton =
                document.createElement("button");

            createButton.type = "button";
            createButton.className = "join-button";
            createButton.textContent = "Create Event Here";

            createButton.addEventListener("click", () => {

                const params = new URLSearchParams({
                    location_id: location.locationId
                });

                window.location.href =
                    "create_event.php?" + params.toString();
            });

            popup.appendChild(createButton);

            marker.bindPopup(popup, {
                maxWidth: 320,
                maxHeight: 350
            });

            marker.addTo(eventMarkers);
        });

    } catch (error) {

        eventMessage.textContent =
            "Unable to load sports events.";

        console.error(error);
    }
}

// Create the details and join button for an individual event.
function createEventDetails(event, csrfToken) {

    const availableSpots =
        event.maxPlayers - event.participantCount;

    const details = document.createElement("div");

    const title = document.createElement("h4");

    title.textContent = event.sport;
    details.appendChild(title);

    const information = [
        "Date: " + event.date,
        "Time: " + event.time,
        "Available spots: " + availableSpots
    ];

    information.forEach(text => {

        const paragraph = document.createElement("p");

        paragraph.textContent = text;
        details.appendChild(paragraph);
    });

    const joinButton = document.createElement("button");

    joinButton.type = "button";
    joinButton.className = "join-button";

    joinButton.textContent =
        availableSpots > 0 ? "Join Event" : "Event Full";

    joinButton.disabled = availableSpots <= 0;

    const joinStatus = document.createElement("p");

    joinStatus.setAttribute("role", "status");

    // Preserve the existing event joining functionality.
    joinButton.addEventListener("click", async () => {

        joinButton.disabled = true;
        joinStatus.textContent = "Joining...";

        try {

            const body = new URLSearchParams({
                event_id: event.eventId,
                csrf_token: csrfToken
            });

            const response = await fetch("join_event.php", {
                method: "POST",
                headers: {
                    "Content-Type":
                        "application/x-www-form-urlencoded"
                },
                body: body.toString()
            });

            const result = await response.json();

            joinStatus.textContent = result.message;

            if (result.success) {

                joinButton.textContent = "Joined";

                const spotsParagraph =
                    Array.from(details.querySelectorAll("p"))
                    .find(paragraph =>
                        paragraph.textContent.startsWith(
                            "Available spots:"
                        )
                    );

                if (spotsParagraph) {

                    spotsParagraph.textContent =
                        "Available spots: " +
                        result.availableSpots;
                }

            } else {

                joinButton.disabled =
                    result.message === "This event is full." ||
                    result.message === "You already joined this event.";

                if (result.message === "This event is full.") {

                    joinButton.textContent = "Event Full";
                }

                if (result.message === "You already joined this event.") {

                    joinButton.textContent = "Joined";
                }
            }

        } catch (error) {

            joinStatus.textContent =
                "Unable to join the event.";

            joinButton.disabled = false;

            console.error(error);
        }
    });

    details.appendChild(joinButton);
    details.appendChild(joinStatus);

    return details;
}

searchButton.addEventListener("click", loadEvents);

resetButton.addEventListener("click", () => {

    sportFilter.value = "all";
    dateFilter.value = "";
    timeFilter.value = "";

    loadEvents();
});

loadEvents();
