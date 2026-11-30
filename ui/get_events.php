<?php
// TODO: Connect EventCatalog to the UI.
http_response_code(501);
header("Content-Type: application/json");
echo json_encode(["error" => "Event retrieval not implemented yet"]);
