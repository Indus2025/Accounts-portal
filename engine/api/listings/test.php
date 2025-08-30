<?php
// Test the listing report API
$url = 'https://www.indusecosystem.com/accounts/engine/api/listings/listing_report-test.php'; // Adjust URL as needed

$data = array(
    'API_KEY' => '6888ac77332b3', // Replace with actual API key
    'sort' => 'DESC',
    'sort_by' => 'name'
);

$options = array(
    'http' => array(
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data)
    )
);

$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);

if ($result === FALSE) {
    echo "Error: Could not connect to API";
} else {
    $response = json_decode($result, true);
    echo "<h2>API Response:</h2>";
    echo "<pre>";
    print_r($response);
    echo "</pre>";

    if (isset($response['status']) && $response['status'] == 'success') {
        echo "<h3>Data Count: " . count($response['list']) . "</h3>";
        if (isset($response['debug'])) {
            echo "<h3>Debug Info:</h3>";
            echo "<pre>";
            print_r($response['debug']);
            echo "</pre>";
        }
    } else {
        echo "<h3>API Error:</h3>";
        echo $response['status'] ?? 'Unknown error';
    }
}
?>
