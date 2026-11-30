
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CedarActive</title>

    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header>
        <h1>CedarActive</h1>
        <p>Find sports events in Cedar City, Utah</p>
    </header>

    <main>

        <section class="filters">
            <label for="sportFilter">Select a sport:</label>

            <select id="sportFilter">
                <option value="all">All Sports</option>
                <option value="Soccer">Soccer</option>
                <option value="Basketball">Basketball</option>
                <option value="Volleyball">Volleyball</option>
                <option value="Tennis">Tennis</option>
            </select>

            <label for="dateFilter">Date:</label>
            <input type="date" id="dateFilter">

            <label for="timeFilter">Time:</label>
            <input type="time" id="timeFilter">

            <button id="searchButton">Find Events</button>
            <button id="resetButton">Reset Filters</button>
        </section>

        <p id="eventMessage" role="status">Loading events...</p>

        <div id="map"></div>

    </main>

    <footer>
        <p>CedarActive | CS 2450 Software Engineering</p>
        <p>Prototype - Demonstration events only</p>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="js/map.js"></script>
    <script src="js/events.js"></script>

</body>
</html>
