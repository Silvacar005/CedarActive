const map = L.map("map").setView(
    [37.6775, -113.0619],
    13
);

L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        attribution: "&copy; OpenStreetMap contributors",
        maxZoom: 19
    }
).addTo(map);

const eventMarkers = L.layerGroup().addTo(map);

// Temporary marker for selecting a new event location.
let selectedMarker = null;

map.on("click", function (event) {

    const latitude = event.latlng.lat.toFixed(7);
    const longitude = event.latlng.lng.toFixed(7);

    // Remove the previously selected location.
    if (selectedMarker !== null) {
        map.removeLayer(selectedMarker);
    }

    // Place a temporary marker.
    selectedMarker = L.marker([
        latitude,
        longitude
    ]).addTo(map);

    const popup = document.createElement("div");

    const title = document.createElement("h3");
    title.textContent = "Selected Location";
    popup.appendChild(title);

    const coordinates = document.createElement("p");
    coordinates.textContent = latitude + ", " + longitude;
    popup.appendChild(coordinates);

    const createButton = document.createElement("button");
    createButton.type = "button";
    createButton.textContent = "Create Event Here";

    createButton.addEventListener("click", function () {

        const params = new URLSearchParams({
            latitude: latitude,
            longitude: longitude
        });

        window.location.href =
            "create_event.php?" + params.toString();
    });

    popup.appendChild(createButton);

    selectedMarker.bindPopup(popup).openPopup();
});

