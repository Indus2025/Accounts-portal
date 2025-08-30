<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!$tcon->select_db("indusinhouse_accounts")) {
    die(json_encode(['status' => 'fail', 'message' => 'Database selection failed: ' . $tcon->error]));
}

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// CSV files
$csvFiles = ['property_finder.csv', 'bayut.csv'];

// Table columns
$tableColumns = [
    'agent', 'standard', 'featured', 'premium', 'basic', 'hot_sale', 'hot_rent',
    'signature_rent', 'signature_sale', 'total_published', 'leads', 'cost_per_lead',
    'credit_used', 'listing_cost', 'portal', 'userID', 'from_date', 'to_date', 'dated', 'email'
];

$imported = 0;

foreach ($csvFiles as $csvPath) {
    if (!file_exists($csvPath)) {
        die(json_encode(['status' => 'fail', 'message' => "CSV file not found: $csvPath"]));
    }

    // Detect portal
    $portal = stripos($csvPath, 'bayut') !== false ? 'by' : 'pf';

    if ($portal === 'BY') { // Bayut
        $csvToDbMap = [
            'listing owner'    => 'agent',
            'email address'    => 'email',
            'credits'          => 'credit_used',
            'listing cost'     => 'listing_cost',
            'date'             => 'dated',
            'no.'              => 'total_published',
        ];
    } else { // Property Finder
        $csvToDbMap = [
            'agent'            => 'agent', // Your PF CSV has both "Agent" and "Email Address"
            'email address'    => 'email',
            'credits'          => 'credit_used',
            'listing cost'     => 'listing_cost',
            'created at'       => 'dated',
            'no.'              => 'total_published',
        ];
    }

    $handle = fopen($csvPath, 'r');
    if (!$handle) {
        die(json_encode(['status' => 'fail', 'message' => "Unable to open file: $csvPath"]));
    }

    // Read CSV headers
    $headers = fgetcsv($handle);
    $headers = array_map('strtolower', array_map('trim', $headers));

    // Map header positions
    $headerIndex = [];
    foreach ($csvToDbMap as $csvHeader => $dbColumn) {
        $idx = array_search(strtolower($csvHeader), $headers);
        if ($idx !== false) {
            $headerIndex[$dbColumn] = $idx;
        }
    }

    // Prepare insert query
    $placeholders = implode(',', array_fill(0, count($tableColumns), '?'));
    $insertSQL = "INSERT INTO listing_cost_1 (" . implode(',', $tableColumns) . ") VALUES ($placeholders)";
    $stmt = $tcon->prepare($insertSQL);

    $paramTypes = str_repeat('s', count($tableColumns));

    while (($row = fgetcsv($handle)) !== false) {
        $params = [];

        foreach ($tableColumns as $col) {
            if ($col === 'portal') {
                $params[] = $portal; // BY or PF
                continue;
            }

            if ($col === 'from_date' || $col === 'to_date') {
                $params[] = null; // no auto-fill
                continue;
            }

            if (!isset($headerIndex[$col])) {
                $params[] = null; // No data for this column in CSV
                continue;
            }

            $val = trim($row[$headerIndex[$col]]);

            if (in_array($col, ['credit_used', 'listing_cost', 'cost_per_lead'])) {
                $val = preg_replace('/[^\d.\-]/', '', $val);
                $val = $val !== '' ? floatval($val) : 0;
            } elseif (in_array($col, ['total_published', 'leads', 'userID'])) {
                $val = intval($val);
            } elseif ($col === 'dated') {
                $timestamp = strtotime(str_replace('/', '-', $val));
                $val = $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
            }

            // email and other text columns stay as is

            $params[] = $val;
        }

        $stmt->bind_param($paramTypes, ...$params);
        if ($stmt->execute()) {
            $imported++;
        }
    }

    fclose($handle);
}

echo json_encode([
    'status' => 'success',
    'message' => "CSV import complete. Rows inserted: $imported ✅"
]);
?>
