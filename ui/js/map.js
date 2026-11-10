// Cedar City, Utah coordinates
const cedarCity = [37.6775, -113.0619];

// Create the map
const map = L.map("map").setView(cedarCity, 13);

// Add OpenStreetMap tiles
L.tileLayer(
    "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors"
    }
).addTo(map);

// Temporary test marker
L.marker(cedarCity)
    .addTo(map)
    .bindPopup("Welcome to Cedar Active!")
    .openPopup();