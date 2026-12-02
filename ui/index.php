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

        <section class="filters" aria-label="Event filters">
            <div class="filter-field">
                <label for="sportFilter">Sport</label>
                <select id="sportFilter">
                    <option value="all">All Sports</option>
                    <option value="Soccer">Soccer</option>
                    <option value="Basketball">Basketball</option>
                    <option value="Volleyball">Volleyball</option>
                    <option value="Tennis">Tennis</option>
                    <option value="Pickleball">Pickleball</option>
                    <option value="Baseball">Baseball</option>
                    <option value="Softball">Softball</option>
                    <option value="Football">Football</option>
                    <option value="Running">Running</option>
                    <option value="Cycling">Cycling</option>
                    <option value="Golf">Golf</option>
                </select>
            </div>

            <div class="filter-field">
                <label for="dateFilter">Date</label>
                <input type="date" id="dateFilter">
            </div>

            <div class="filter-field">
                <label for="timeFilter">Time</label>
                <input type="time" id="timeFilter">
            </div>

            <div class="filter-actions">
                <button id="searchButton" type="button">Find Events</button>
                <button id="resetButton" class="secondary-button" type="button">Reset</button>
                <a class="primary-button" href="create_event.php">Create Event</a>
            </div>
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
