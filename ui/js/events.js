const sportFilter = document.getElementById("sportFilter");
const dateFilter = document.getElementById("dateFilter");
const timeFilter = document.getElementById("timeFilter");
const searchButton = document.getElementById("searchButton");
const resetButton = document.getElementById("resetButton");
const eventMessage = document.getElementById("eventMessage");

let savedPlayerName = "";
let joinedEventIds = new Set();
let loadVersion = 0;
let participationPending = false;

async function loadEvents() {

    if (participationPending) {
        return;
    }

    const version = ++loadVersion;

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

        if (version !== loadVersion) {
            return;
        }

        if (!data.success) {
            throw new Error(data.message);
        }

        savedPlayerName = data.playerName || "";

        joinedEventIds = new Set(
            (data.joinedEventIds || []).map(String)
        );

        // Get the current date and time in Utah.
        const now = new Intl.DateTimeFormat("sv-SE", {
            timeZone: "America/Denver",
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit",
            second: "2-digit",
            hourCycle: "h23"
        }).format(new Date());

        // Filter upcoming events.
        const filteredEvents = data.events.filter(event => {

            const eventTime =
                String(event.time).substring(0, 5);

            const fullTime =
                String(event.time).length === 5
                    ? event.time + ":00"
                    : event.time;

            const matchesDate =
                !date || event.date === date;

            const matchesTime =
                !time || eventTime === time.substring(0, 5);

            const isUpcoming =
                event.date + " " + fullTime > now;

            return matchesDate &&
                   matchesTime &&
                   isUpcoming;
        });

        if (filteredEvents.length === 0) {

            eventMessage.textContent = "No events found.";
            return;
        }

        // Group events by location.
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

            address.textContent = location.address || "";

            popup.appendChild(address);

            const eventCount = document.createElement("p");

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

        if (version !== loadVersion) {
            return;
        }

        eventMessage.textContent =
            "Unable to load sports events.";

        console.error(error);
    }
}

// Create the details and participation controls.
function createEventDetails(event, csrfToken) {

    const eventId = String(event.eventId);

    let availableSpots = Math.max(
        0,
        Number(event.maxPlayers) -
        Number(event.participantCount)
    );

    let isJoined = joinedEventIds.has(eventId);

    const details = document.createElement("div");

    const title = document.createElement("h4");

    title.textContent = event.sport;
    details.appendChild(title);

    const dateParagraph = document.createElement("p");

    dateParagraph.textContent = "Date: " + event.date;
    details.appendChild(dateParagraph);

    const timeParagraph = document.createElement("p");

    timeParagraph.textContent = "Time: " + event.time;
    details.appendChild(timeParagraph);

    const spotsParagraph = document.createElement("p");

    details.appendChild(spotsParagraph);

    // Player name field.
    const nameContainer = document.createElement("div");

    nameContainer.style.marginBottom = "10px";

    const nameLabel = document.createElement("label");

    nameLabel.textContent = "Your name";
    nameLabel.htmlFor = "player-name-" + eventId;
    nameLabel.style.display = "block";
    nameLabel.style.marginBottom = "5px";

    const nameInput = document.createElement("input");

    nameInput.type = "text";
    nameInput.id = "player-name-" + eventId;
    nameInput.placeholder = "Enter your name";
    nameInput.maxLength = 100;
    nameInput.autocomplete = "name";
    nameInput.value = savedPlayerName;

    nameInput.style.width = "100%";
    nameInput.style.padding = "8px";
    nameInput.style.boxSizing = "border-box";
    nameInput.style.border = "1px solid #ccc";
    nameInput.style.borderRadius = "5px";

    nameInput.addEventListener("focus", () => {

        if (!nameInput.value.trim()) {
            nameInput.value = savedPlayerName;
        }
    });

    nameContainer.appendChild(nameLabel);
    nameContainer.appendChild(nameInput);

    details.appendChild(nameContainer);

    // Join or Leave button.
    const participationButton =
        document.createElement("button");

    participationButton.type = "button";
    participationButton.className = "join-button";

    details.appendChild(participationButton);

    const participationStatus =
        document.createElement("p");

    participationStatus.setAttribute("role", "status");
    participationStatus.style.marginTop = "8px";

    details.appendChild(participationStatus);

    function updateDisplay() {

        spotsParagraph.textContent =
            "Available spots: " + availableSpots;

        nameContainer.hidden =
            isJoined || availableSpots <= 0;

        if (isJoined) {

            participationButton.textContent = "Leave Event";
            participationButton.style.backgroundColor = "#b91c1c";
            participationButton.style.color = "#ffffff";
            participationButton.disabled = false;

        } else if (availableSpots <= 0) {

            participationButton.textContent = "Event Full";
            participationButton.style.backgroundColor = "";
            participationButton.style.color = "";
            participationButton.disabled = true;

        } else {

            participationButton.textContent = "Join Event";
            participationButton.style.backgroundColor = "";
            participationButton.style.color = "";
            participationButton.disabled = false;
        }
    }

    participationButton.addEventListener("click", async () => {

        if (participationPending) {

            participationStatus.textContent =
                "Please wait for the current request.";

            return;
        }

        const leaving = isJoined;
        const playerName = nameInput.value.trim();

        if (!leaving && !playerName) {

            participationStatus.textContent =
                "Please enter your name.";

            participationStatus.style.color = "#b91c1c";

            nameInput.focus();
            return;
        }

        participationPending = true;

        participationButton.disabled = true;
        nameInput.disabled = true;
        searchButton.disabled = true;
        resetButton.disabled = true;

        participationStatus.style.color = "";

        participationStatus.textContent =
            leaving ? "Leaving event..." : "Joining event...";

        try {

            const body = new URLSearchParams({
                event_id: eventId,
                csrf_token: csrfToken
            });

            if (!leaving) {
                body.set("player_name", playerName);
            }

            const endpoint =
                leaving ? "leave_event.php" : "join_event.php";

            const response = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type":
                        "application/x-www-form-urlencoded"
                },
                body: body.toString()
            });

            const result = await response.json();

            participationStatus.textContent =
                result.message || "Unable to process request.";

            if (response.ok && result.success) {

                isJoined = result.joined === true;

                availableSpots = Math.max(
                    0,
                    Number(result.availableSpots)
                );

                event.participantCount =
                    Number(result.participantCount);

                if (isJoined) {

                    joinedEventIds.add(eventId);

                    savedPlayerName =
                        result.playerName || playerName;

                    nameInput.value = savedPlayerName;

                    participationStatus.textContent =
                        "Successfully joined as " +
                        savedPlayerName + "!";

                } else {

                    joinedEventIds.delete(eventId);

                    participationStatus.textContent =
                        "You successfully left the event.";
                }

                participationStatus.style.color = "#15803d";

            } else {

                participationStatus.style.color = "#b91c1c";

                if (result.message === "This event is full.") {
                    availableSpots = 0;
                }

                if (
                    result.message ===
                    "You already joined this event."
                ) {
                    isJoined = true;
                    joinedEventIds.add(eventId);
                }

                if (
                    result.message ===
                    "You have not joined this event."
                ) {
                    isJoined = false;
                    joinedEventIds.delete(eventId);
                }
            }

        } catch (error) {

            participationStatus.textContent =
                "Unable to confirm the request. Refresh the page.";

            participationStatus.style.color = "#b91c1c";

            console.error(error);

        } finally {

            participationPending = false;

            nameInput.disabled = false;
            searchButton.disabled = false;
            resetButton.disabled = false;

            updateDisplay();
        }
    });

    if (isJoined) {

        participationStatus.textContent =
            "You have joined this event.";

        participationStatus.style.color = "#15803d";
    }

    updateDisplay();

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
