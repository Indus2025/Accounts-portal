<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

echo "<h2>Check Specific User Data</h2>";

// Get email from URL parameter or use default
$email = isset($_GET['email']) ? $_GET['email'] : 'hamir@indusre.ae';

echo "<form method='GET'>";
echo "<label>Enter Email: </label>";
echo "<input type='text' name='email' value='$email' style='width: 300px;'>";
echo "<input type='submit' value='Check Data'>";
echo "</form>";

if ($email) {
    echo "<h3>Checking data for: $email</h3>";

    // Check if user exists
    $user_sql = "SELECT * FROM user WHERE email = '$email'";
    $user_result = $dbase->queryto_fetch_api($user_sql);

    if ($user_result) {
        echo "<h4>User Information:</h4>";
        echo "<table border='1'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>ID</td><td>" . $user_result['id'] . "</td></tr>";
        echo "<tr><td>UserID</td><td>" . $user_result['userID'] . "</td></tr>";
        echo "<tr><td>Email</td><td>" . $user_result['email'] . "</td></tr>";
        echo "<tr><td>Name</td><td>" . $user_result['first_name'] . " " . $user_result['last_name'] . "</td></tr>";
        echo "<tr><td>Status</td><td>" . $user_result['status'] . "</td></tr>";
        echo "</table>";

        // Get raw listing data for this user
        $raw_sql = "SELECT * FROM listing_cost_1 WHERE email = '$email' ORDER BY dated DESC";
        $raw_results = $dbase->queryToWhile_2($raw_sql);

        if ($raw_results) {
            echo "<h4>Raw Listing Data (" . count($raw_results) . " records):</h4>";
            echo "<table border='1'>";
            echo "<tr><th>Date</th><th>Portal</th><th>Credit Used</th><th>Leads</th><th>Listing Cost</th><th>Total Published</th></tr>";
            foreach ($raw_results as $row) {
                echo "<tr>";
                echo "<td>" . $row['dated'] . "</td>";
                echo "<td>" . $row['portal'] . "</td>";
                echo "<td>" . $row['credit_used'] . "</td>";
                echo "<td>" . $row['leads'] . "</td>";
                echo "<td>" . $row['listing_cost'] . "</td>";
                echo "<td>" . $row['total_published'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";

            // Calculate totals from raw data
            $total_credit_used = 0;
            $total_leads = 0;
            $total_listing_cost = 0;
            $total_published = 0;

            foreach ($raw_results as $row) {
                $total_credit_used += ($row['credit_used'] ?? 0);
                $total_leads += ($row['leads'] ?? 0);
                $total_listing_cost += ($row['listing_cost'] ?? 0);
                $total_published += ($row['total_published'] ?? 0);
            }

            echo "<h4>Calculated Totals from Raw Data:</h4>";
            echo "<table border='1'>";
            echo "<tr><th>Metric</th><th>Total</th></tr>";
            echo "<tr><td>Total Credit Used</td><td>$total_credit_used</td></tr>";
            echo "<tr><td>Total Leads</td><td>$total_leads</td></tr>";
            echo "<tr><td>Total Listing Cost</td><td>$total_listing_cost</td></tr>";
            echo "<tr><td>Total Published</td><td>$total_published</td></tr>";
            echo "</table>";

        } else {
            echo "<p>❌ No listing data found for this email</p>";
        }

        // Test the aggregated query for this user
        $userID = $user_result['userID'];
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

        if ($aggregated_result) {
            echo "<h4>Aggregated Query Results:</h4>";
            echo "<table border='1'>";
            echo "<tr><th>Metric</th><th>Aggregated Value</th><th>Raw Total</th><th>Match?</th></tr>";

            $metrics = [
                'total_credit_used' => $total_credit_used,
                'total_leads' => $total_leads,
                'total_expenses' => $total_listing_cost,
                'total_listings' => $total_published
            ];

            foreach ($metrics as $metric => $raw_total) {
                $aggregated_val = $aggregated_result[$metric] ?? 0;
                $match = ($aggregated_val == $raw_total) ? "✅" : "❌";

                echo "<tr>";
                echo "<td>$metric</td>";
                echo "<td>$aggregated_val</td>";
                echo "<td>$raw_total</td>";
                echo "<td>$match</td>";
                echo "</tr>";
            }
            echo "</table>";
        }

    } else {
        echo "<p>❌ User not found with email: $email</p>";

        // Check if there's listing data without user
        $listing_check = $dbase->queryto_fetch_api("SELECT COUNT(*) as count FROM listing_cost_1 WHERE email = '$email'");
        if ($listing_check['count'] > 0) {
            echo "<p>⚠️ Found " . $listing_check['count'] . " listing records for this email, but no user record exists</p>";
        }
    }
}

echo "<h3>How to use:</h3>";
echo "<ul>";
echo "<li>Enter an email address to check specific user data</li>";
echo "<li>Compare raw database values with aggregated query results</li>";
echo "<li>Look for discrepancies in calculations</li>";
echo "<li>Check if user status or missing data is causing issues</li>";
echo "</ul>";
?>
