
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
