<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

echo "<h2>Test All Calculations - Comprehensive Verification</h2>";

// Test 1: Compare both API files
echo "<h3>1. Comparing listing_report.php vs listing-report-test.php</h3>";

// Test the original listing_report.php query
$original_sql = "SELECT
    COALESCE(SUM(listing_cost.credit_used), 0) AS total_credit_used,
    COALESCE(SUM(listing_cost.leads), 0) AS total_leads,
    COALESCE(SUM(listing_cost.listing_cost), 0) AS total_expenses,
    COALESCE(SUM(listing_cost.total_published), 0) AS total_listings,
    user.userID,
    user.email,
    CONCAT(user.first_name, ' ', user.last_name) AS name
FROM
    listing_cost
LEFT JOIN
    user ON listing_cost.email = user.email
WHERE
    user.id <> ''
    AND user.status <> 'DEA'
GROUP BY
    user.userID, user.first_name, user.last_name
ORDER BY
    user.first_name DESC LIMIT 5";

$original_result = $dbase->queryToWhile_2($original_sql);

// Test the listing-report-test.php query
$test_sql = "SELECT
    COALESCE(SUM(listing_cost_1.credit_used), 0) AS total_credit_used,
    COALESCE(SUM(listing_cost_1.leads), 0) AS total_leads,
    COALESCE(SUM(listing_cost_1.listing_cost), 0) AS total_expenses,
    COALESCE(SUM(listing_cost_1.total_published), 0) AS total_listings,
    user.userID,
    user.email,
    CONCAT(user.first_name, ' ', user.last_name) AS name
FROM
    listing_cost_1
LEFT JOIN
    user ON listing_cost_1.email = user.email
WHERE
    user.id <> ''
    AND user.status <> 'DEA'
GROUP BY
    user.userID, user.first_name, user.last_name
ORDER BY
    user.first_name DESC LIMIT 5";

$test_result = $dbase->queryToWhile_2($test_sql);

echo "<h4>Original listing_report.php Results:</h4>";
if ($original_result) {
    echo "<table border='1'>";
    echo "<tr><th>Name</th><th>Email</th><th>Total Listings</th><th>Total Expenses</th><th>Total Credit Used</th><th>Total Leads</th></tr>";
    foreach ($original_result as $row) {
        echo "<tr>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['total_listings'] . "</td>";
        echo "<td>" . $row['total_expenses'] . "</td>";
        echo "<td>" . $row['total_credit_used'] . "</td>";
        echo "<td>" . $row['total_leads'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error in original query</p>";
}

echo "<h4>Test listing-report-test.php Results:</h4>";
if ($test_result) {
    echo "<table border='1'>";
    echo "<tr><th>Name</th><th>Email</th><th>Total Listings</th><th>Total Expenses</th><th>Total Credit Used</th><th>Total Leads</th></tr>";
    foreach ($test_result as $row) {
        echo "<tr>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['total_listings'] . "</td>";
        echo "<td>" . $row['total_expenses'] . "</td>";
        echo "<td>" . $row['total_credit_used'] . "</td>";
        echo "<td>" . $row['total_leads'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ Error in test query</p>";
}

// Test 2: Check table differences
echo "<h3>2. Table Structure Check:</h3>";

$table_check_sql = "SELECT
    (SELECT COUNT(*) FROM listing_cost) as listing_cost_count,
    (SELECT COUNT(*) FROM listing_cost_1) as listing_cost_1_count,
    (SELECT COUNT(DISTINCT email) FROM listing_cost) as listing_cost_emails,
    (SELECT COUNT(DISTINCT email) FROM listing_cost_1) as listing_cost_1_emails";

$table_check = $dbase->queryto_fetch_api($table_check_sql);

echo "<table border='1'>";
echo "<tr><th>Table</th><th>Total Records</th><th>Unique Emails</th></tr>";
echo "<tr><td>listing_cost</td><td>" . $table_check['listing_cost_count'] . "</td><td>" . $table_check['listing_cost_emails'] . "</td></tr>";
echo "<tr><td>listing_cost_1</td><td>" . $table_check['listing_cost_1_count'] . "</td><td>" . $table_check['listing_cost_1_emails'] . "</td></tr>";
echo "</table>";

// Test 3: Check calculation accuracy
echo "<h3>3. Calculation Accuracy Test:</h3>";

// Get a sample user
$sample_user_sql = "SELECT DISTINCT u.userID, u.email, u.first_name, u.last_name
                    FROM user u
                    INNER JOIN listing_cost lc ON u.email = lc.email
                    WHERE u.status <> 'DEA'
                    LIMIT 1";
$sample_user = $dbase->queryto_fetch_api($sample_user_sql);

if ($sample_user) {
    $userID = $sample_user['userID'];
    $email = $sample_user['email'];
    $name = $sample_user['first_name'] . ' ' . $sample_user['last_name'];

    echo "<h4>Testing User: $name ($email)</h4>";

    // Manual calculation
    $manual_sql = "SELECT
        SUM(COALESCE(credit_used, 0)) as total_credit_used,
        SUM(COALESCE(leads, 0)) as total_leads,
        SUM(COALESCE(listing_cost, 0)) as total_expenses,
        SUM(COALESCE(total_published, 0)) as total_listings
    FROM listing_cost
    WHERE email = '$email'";

    $manual_result = $dbase->queryto_fetch_api($manual_sql);

    // API calculation
    $api_sql = "SELECT
        COALESCE(SUM(listing_cost.credit_used), 0) AS total_credit_used,
        COALESCE(SUM(listing_cost.leads), 0) AS total_leads,
        COALESCE(SUM(listing_cost.listing_cost), 0) AS total_expenses,
        COALESCE(SUM(listing_cost.total_published), 0) AS total_listings
    FROM
        listing_cost
    LEFT JOIN
        user ON listing_cost.email = user.email
    WHERE
        user.userID = '$userID'
        AND user.status <> 'DEA'
    GROUP BY
        user.userID";

    $api_result = $dbase->queryto_fetch_api($api_sql);

    echo "<table border='1'>";
    echo "<tr><th>Metric</th><th>Manual Calculation</th><th>API Calculation</th><th>Match?</th></tr>";

    $metrics = ['total_credit_used', 'total_leads', 'total_expenses', 'total_listings'];
    foreach ($metrics as $metric) {
        $manual_val = $manual_result[$metric] ?? 0;
        $api_val = $api_result[$metric] ?? 0;
        $match = ($manual_val == $api_val) ? "✅" : "❌";

        echo "<tr>";
        echo "<td>$metric</td>";
        echo "<td>$manual_val</td>";
        echo "<td>$api_val</td>";
        echo "<td>$match</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Test the 25% calculation
    if ($manual_result) {
        $listing_cost = $manual_result['total_expenses'];
        $addit = $listing_cost * 0.25;
        $addit_2 = $addit + $listing_cost;

        echo "<h4>25% Calculation Test:</h4>";
        echo "<table border='1'>";
        echo "<tr><th>Original Cost</th><th>25% Addition</th><th>Final Cost</th></tr>";
        echo "<tr><td>$listing_cost</td><td>$addit</td><td>$addit_2</td></tr>";
        echo "</table>";
    }
}

// Test 4: Check for data consistency
echo "<h3>4. Data Consistency Check:</h3>";

$consistency_sql = "SELECT
    COUNT(*) as total_records,
    SUM(CASE WHEN credit_used IS NULL THEN 1 ELSE 0 END) as null_credit_used,
    SUM(CASE WHEN leads IS NULL THEN 1 ELSE 0 END) as null_leads,
    SUM(CASE WHEN listing_cost IS NULL THEN 1 ELSE 0 END) as null_listing_cost,
    SUM(CASE WHEN total_published IS NULL THEN 1 ELSE 0 END) as null_total_published,
    SUM(CASE WHEN credit_used < 0 THEN 1 ELSE 0 END) as negative_credit_used,
    SUM(CASE WHEN leads < 0 THEN 1 ELSE 0 END) as negative_leads,
    SUM(CASE WHEN listing_cost < 0 THEN 1 ELSE 0 END) as negative_listing_cost,
    SUM(CASE WHEN total_published < 0 THEN 1 ELSE 0 END) as negative_total_published
FROM listing_cost";

$consistency_result = $dbase->queryto_fetch_api($consistency_sql);

echo "<table border='1'>";
echo "<tr><th>Field</th><th>Total Records</th><th>NULL Records</th><th>Negative Records</th></tr>";
echo "<tr><td>credit_used</td><td>" . $consistency_result['total_records'] . "</td><td>" . $consistency_result['null_credit_used'] . "</td><td>" . $consistency_result['negative_credit_used'] . "</td></tr>";
echo "<tr><td>leads</td><td>" . $consistency_result['total_records'] . "</td><td>" . $consistency_result['null_leads'] . "</td><td>" . $consistency_result['negative_leads'] . "</td></tr>";
echo "<tr><td>listing_cost</td><td>" . $consistency_result['total_records'] . "</td><td>" . $consistency_result['null_listing_cost'] . "</td><td>" . $consistency_result['negative_listing_cost'] . "</td></tr>";
echo "<tr><td>total_published</td><td>" . $consistency_result['total_records'] . "</td><td>" . $consistency_result['null_total_published'] . "</td><td>" . $consistency_result['negative_total_published'] . "</td></tr>";
echo "</table>";

echo "<h3>Summary:</h3>";
echo "<ul>";
echo "<li><strong>Table Comparison:</strong> Check if both tables have similar data</li>";
echo "<li><strong>Calculation Accuracy:</strong> Verify manual vs API calculations match</li>";
echo "<li><strong>25% Calculation:</strong> Ensure the expense calculation is correct</li>";
echo "<li><strong>Data Quality:</strong> Check for NULL and negative values</li>";
echo "</ul>";

echo "<h3>Key Points:</h3>";
echo "<ul>";
echo "<li>✅ If calculations match, the queries are working correctly</li>";
echo "<li>❌ If there are differences, check table names and data</li>";
echo "<li>📊 The 25% calculation should be: original_cost + (original_cost * 0.25)</li>";
echo "<li>🔧 Fix any NULL or negative values in the database</li>";
echo "</ul>";
?>
