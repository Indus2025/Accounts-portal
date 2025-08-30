<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

echo "<h2>Verify Calculations and Database Accuracy</h2>";

// Test 1: Check individual user calculations
echo "<h3>1. Individual User Calculations Verification:</h3>";

// Get a sample user to test
$sample_user_sql = "SELECT DISTINCT u.userID, u.email, u.first_name, u.last_name
                    FROM user u
                    INNER JOIN listing_cost_1 lc ON u.email = lc.email
                    WHERE u.status <> 'DEA'
                    LIMIT 5";
$sample_users = $dbase->queryToWhile_2($sample_user_sql);

if ($sample_users) {
    foreach ($sample_users as $user) {
        $userID = $user['userID'];
        $email = $user['email'];
        $name = $user['first_name'] . ' ' . $user['last_name'];

        echo "<h4>Testing User: $name ($email)</h4>";

        // Direct database query for this user
        $direct_sql = "SELECT
            SUM(credit_used) as total_credit_used,
            SUM(leads) as total_leads,
            SUM(listing_cost) as total_expenses,
            SUM(total_published) as total_listings,
            COUNT(*) as record_count
        FROM listing_cost_1
        WHERE email = '$email'";

        $direct_result = $dbase->queryto_fetch_api($direct_sql);

        // Aggregated query result for this user
        $aggregated_sql = "SELECT
            COALESCE(SUM(listing_cost_1.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(listing_cost_1.leads), 0) AS total_leads,
            COALESCE(SUM(listing_cost_1.listing_cost), 0) AS total_expenses,
            COALESCE(SUM(listing_cost_1.total_published), 0) AS total_listings
        FROM
            listing_cost_1
        LEFT JOIN
            user ON listing_cost_1.email = user.email
        WHERE
            user.userID = '$userID'
            AND user.status <> 'DEA'
        GROUP BY
            user.userID";

        $aggregated_result = $dbase->queryto_fetch_api($aggregated_sql);

        echo "<table border='1'>";
        echo "<tr><th>Metric</th><th>Direct Query</th><th>Aggregated Query</th><th>Match?</th></tr>";

        $metrics = ['total_credit_used', 'total_leads', 'total_expenses', 'total_listings'];
        foreach ($metrics as $metric) {
            $direct_val = $direct_result[$metric] ?? 0;
            $aggregated_val = $aggregated_result[$metric] ?? 0;
            $match = ($direct_val == $aggregated_val) ? "✅" : "❌";

            echo "<tr>";
            echo "<td>$metric</td>";
            echo "<td>$direct_val</td>";
            echo "<td>$aggregated_val</td>";
            echo "<td>$match</td>";
            echo "</tr>";
        }
        echo "</table>";

        echo "<p><strong>Record count:</strong> " . ($direct_result['record_count'] ?? 0) . " listing records</p>";
        echo "<hr>";
    }
}

// Test 2: Check for data inconsistencies
echo "<h3>2. Data Inconsistency Check:</h3>";

// Check for NULL values that might affect calculations
$null_check_sql = "SELECT
    COUNT(*) as total_records,
    SUM(CASE WHEN credit_used IS NULL THEN 1 ELSE 0 END) as null_credit_used,
    SUM(CASE WHEN leads IS NULL THEN 1 ELSE 0 END) as null_leads,
    SUM(CASE WHEN listing_cost IS NULL THEN 1 ELSE 0 END) as null_listing_cost,
    SUM(CASE WHEN total_published IS NULL THEN 1 ELSE 0 END) as null_total_published
FROM listing_cost_1";

$null_result = $dbase->queryto_fetch_api($null_check_sql);

echo "<table border='1'>";
echo "<tr><th>Field</th><th>Total Records</th><th>NULL Records</th><th>Percentage</th></tr>";
echo "<tr><td>credit_used</td><td>" . $null_result['total_records'] . "</td><td>" . $null_result['null_credit_used'] . "</td><td>" . round(($null_result['null_credit_used'] / $null_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>leads</td><td>" . $null_result['total_records'] . "</td><td>" . $null_result['null_leads'] . "</td><td>" . round(($null_result['null_leads'] / $null_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>listing_cost</td><td>" . $null_result['total_records'] . "</td><td>" . $null_result['null_listing_cost'] . "</td><td>" . round(($null_result['null_listing_cost'] / $null_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>total_published</td><td>" . $null_result['total_records'] . "</td><td>" . $null_result['null_total_published'] . "</td><td>" . round(($null_result['null_total_published'] / $null_result['total_records']) * 100, 2) . "%</td></tr>";
echo "</table>";

// Test 3: Check for negative values
echo "<h3>3. Negative Values Check:</h3>";
$negative_check_sql = "SELECT
    COUNT(*) as total_records,
    SUM(CASE WHEN credit_used < 0 THEN 1 ELSE 0 END) as negative_credit_used,
    SUM(CASE WHEN leads < 0 THEN 1 ELSE 0 END) as negative_leads,
    SUM(CASE WHEN listing_cost < 0 THEN 1 ELSE 0 END) as negative_listing_cost,
    SUM(CASE WHEN total_published < 0 THEN 1 ELSE 0 END) as negative_total_published
FROM listing_cost_1";

$negative_result = $dbase->queryto_fetch_api($negative_check_sql);

echo "<table border='1'>";
echo "<tr><th>Field</th><th>Total Records</th><th>Negative Records</th><th>Percentage</th></tr>";
echo "<tr><td>credit_used</td><td>" . $negative_result['total_records'] . "</td><td>" . $negative_result['negative_credit_used'] . "</td><td>" . round(($negative_result['negative_credit_used'] / $negative_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>leads</td><td>" . $negative_result['total_records'] . "</td><td>" . $negative_result['negative_leads'] . "</td><td>" . round(($negative_result['negative_leads'] / $negative_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>listing_cost</td><td>" . $negative_result['total_records'] . "</td><td>" . $negative_result['negative_listing_cost'] . "</td><td>" . round(($negative_result['negative_listing_cost'] / $negative_result['total_records']) * 100, 2) . "%</td></tr>";
echo "<tr><td>total_published</td><td>" . $negative_result['total_records'] . "</td><td>" . $negative_result['negative_total_published'] . "</td><td>" . round(($negative_result['negative_total_published'] / $negative_result['total_records']) * 100, 2) . "%</td></tr>";
echo "</table>";

// Test 4: Compare total calculations
echo "<h3>4. Overall Totals Comparison:</h3>";

// Direct totals from listing_cost_1
$direct_totals_sql = "SELECT
    SUM(COALESCE(credit_used, 0)) as total_credit_used,
    SUM(COALESCE(leads, 0)) as total_leads,
    SUM(COALESCE(listing_cost, 0)) as total_expenses,
    SUM(COALESCE(total_published, 0)) as total_listings
FROM listing_cost_1";

$direct_totals = $dbase->queryto_fetch_api($direct_totals_sql);

// Aggregated totals from the main query
$aggregated_totals_sql = "SELECT
    COALESCE(SUM(listing_cost_1.credit_used), 0) AS total_credit_used,
    COALESCE(SUM(listing_cost_1.leads), 0) AS total_leads,
    COALESCE(SUM(listing_cost_1.listing_cost), 0) AS total_expenses,
    COALESCE(SUM(listing_cost_1.total_published), 0) AS total_listings
FROM
    listing_cost_1
LEFT JOIN
    user ON listing_cost_1.email = user.email
WHERE
    user.id <> ''
    AND user.status <> 'DEA'
GROUP BY
    user.userID";

$aggregated_results = $dbase->queryToWhile_2($aggregated_totals_sql);

// Sum up the aggregated results
$aggregated_totals = [
    'total_credit_used' => 0,
    'total_leads' => 0,
    'total_expenses' => 0,
    'total_listings' => 0
];

foreach ($aggregated_results as $row) {
    $aggregated_totals['total_credit_used'] += $row['total_credit_used'];
    $aggregated_totals['total_leads'] += $row['total_leads'];
    $aggregated_totals['total_expenses'] += $row['total_expenses'];
    $aggregated_totals['total_listings'] += $row['total_listings'];
}

echo "<table border='1'>";
echo "<tr><th>Metric</th><th>Direct Total</th><th>Aggregated Total</th><th>Difference</th><th>Match?</th></tr>";

$metrics = ['total_credit_used', 'total_leads', 'total_expenses', 'total_listings'];
foreach ($metrics as $metric) {
    $direct_val = $direct_totals[$metric] ?? 0;
    $aggregated_val = $aggregated_totals[$metric] ?? 0;
    $difference = $direct_val - $aggregated_val;
    $match = ($difference == 0) ? "✅" : "❌";

    echo "<tr>";
    echo "<td>$metric</td>";
    echo "<td>$direct_val</td>";
    echo "<td>$aggregated_val</td>";
    echo "<td>$difference</td>";
    echo "<td>$match</td>";
    echo "</tr>";
}

echo "</table>";

// Test 5: Check for orphaned records
echo "<h3>5. Orphaned Records Check:</h3>";
$orphaned_sql = "SELECT
    COUNT(*) as orphaned_records,
    SUM(COALESCE(credit_used, 0)) as orphaned_credit_used,
    SUM(COALESCE(leads, 0)) as orphaned_leads,
    SUM(COALESCE(listing_cost, 0)) as orphaned_listing_cost,
    SUM(COALESCE(total_published, 0)) as orphaned_total_published
FROM listing_cost_1 lc
LEFT JOIN user u ON lc.email = u.email
WHERE u.email IS NULL OR u.id = '' OR u.status = 'DEA'";

$orphaned_result = $dbase->queryto_fetch_api($orphaned_sql);

echo "<table border='1'>";
echo "<tr><th>Metric</th><th>Orphaned Records</th><th>Value</th></tr>";
echo "<tr><td>Record Count</td><td>" . $orphaned_result['orphaned_records'] . "</td><td>-</td></tr>";
echo "<tr><td>credit_used</td><td>-</td><td>" . $orphaned_result['orphaned_credit_used'] . "</td></tr>";
echo "<tr><td>leads</td><td>-</td><td>" . $orphaned_result['orphaned_leads'] . "</td></tr>";
echo "<tr><td>listing_cost</td><td>-</td><td>" . $orphaned_result['orphaned_listing_cost'] . "</td></tr>";
echo "<tr><td>total_published</td><td>-</td><td>" . $orphaned_result['orphaned_total_published'] . "</td></tr>";
echo "</table>";

echo "<h3>Summary:</h3>";
echo "<ul>";
echo "<li><strong>NULL Values:</strong> Check if NULL values are affecting calculations</li>";
echo "<li><strong>Negative Values:</strong> Check if negative values are causing issues</li>";
echo "<li><strong>Orphaned Records:</strong> Records without valid user associations</li>";
echo "<li><strong>Direct vs Aggregated:</strong> Compare totals to identify discrepancies</li>";
echo "</ul>";

echo "<h3>Recommendations:</h3>";
echo "<ul>";
echo "<li>If there are differences, check for orphaned records (emails without valid users)</li>";
echo "<li>Verify that all NULL values are being handled correctly with COALESCE</li>";
echo "<li>Check if the user status filter is excluding valid records</li>";
echo "<li>Ensure the GROUP BY clause is working correctly</li>";
echo "</ul>";
?>
