<?php
if (isset($_GET['export']) && $_GET['export'] === 'true') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="backup.csv"');

    // Open PHP output stream
    $output = fopen('php://output', 'w');

    // Write column headers (adjust as needed)
    fputcsv($output, ['ID', 'Name', 'Email']);

    // Example data rows (replace with actual data from your database)
    fputcsv($output, [1, 'Alice', 'alice@example.com']);
    fputcsv($output, [2, 'Bob', 'bob@example.com']);
    fputcsv($output, [3, 'Charlie', 'charlie@example.com']);

    // Close output stream
    fclose($output);
    exit(); // Stop further script execution after download
}
