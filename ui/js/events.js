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
            "get_events.php?sport=" + encodeURIComponent(sport)
        );

        if (!response.ok) {
            throw new Error("Request failed.");
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message);
        }

        const filteredEvents = data.events.filter(event => {

            const matchesDate =
                !date || event.date === date;

            const matchesTime =
                !time || event.time === time;

            return matchesDate && matchesTime;
        });

        if (filteredEvents.length === 0) {
            eventMessage.textContent = "No events found.";
            return;
        }

        eventMessage.textContent =
            filteredEvents.length + " sports event(s) found.";

        filteredEvents.forEach(event => {

            const availableSpots =
                event.maxPlayers - event.participantCount;

            const marker = L.marker([
                event.location.latitude,
                event.location.longitude
            ]);

            const details = document.createElement("div");

            const title = document.createElement("h3");
            title.textContent = event.sport;
            details.appendChild(title);

            const information = [
                "Location: " + event.location.name,
                "Address: " + event.location.address,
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
            joinButton.textContent = availableSpots > 0 ? "Join Event" : "Event Full";
            joinButton.disabled = availableSpots <= 0;

            const joinStatus = document.createElement("p");
            joinStatus.setAttribute("role", "status");

            joinButton.addEventListener("click", async () => {
                joinButton.disabled = true;
                joinStatus.textContent = "Joining...";

                try {
                    const body = new URLSearchParams({
                        event_id: event.eventId,
                        csrf_token: data.csrfToken
                    });

                    const response = await fetch("join_event.php", {
                        method: "POST",
                        headers: {"Content-Type": "application/x-www-form-urlencoded"},
                        body: body.toString()
                    });

                    const result = await response.json();
                    joinStatus.textContent = result.message;

                    if (result.success) {
                        joinButton.textContent = "Joined";
                        const spotsParagraph = Array.from(details.querySelectorAll("p"))
                            .find(paragraph => paragraph.textContent.startsWith("Available spots:"));
                        if (spotsParagraph) {
                            spotsParagraph.textContent = "Available spots: " + result.availableSpots;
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
                    joinStatus.textContent = "Unable to join the event.";
                    joinButton.disabled = false;
                    console.error(error);
                }
            });

            details.appendChild(joinButton);
            details.appendChild(joinStatus);

            marker.bindPopup(details);
            marker.addTo(eventMarkers);
        });

    } catch (error) {

        eventMessage.textContent =
            "Unable to load sports events.";

        console.error(error);
    }
}

searchButton.addEventListener("click", loadEvents);

resetButton.addEventListener("click", () => {

    sportFilter.value = "all";
    dateFilter.value = "";
    timeFilter.value = "";

    loadEvents();
});

loadEvents();
