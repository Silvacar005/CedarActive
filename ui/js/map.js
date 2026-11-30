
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
