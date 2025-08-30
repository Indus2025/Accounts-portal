<?php
/**
 * Performance Monitor for Listing Report API
 * This script helps monitor and optimize query performance
 */

include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'message' => '');

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);

    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {

        $action = isset($data->action) ? $data->action : 'analyze';

        switch($action) {
            case 'analyze':
                $response = analyzePerformance($dbase, $tcon);
                break;
            case 'indexes':
                $response = checkIndexes($dbase, $tcon);
                break;
            case 'slow_queries':
                $response = getSlowQueries($dbase, $tcon);
                break;
            case 'table_stats':
                $response = getTableStats($dbase, $tcon);
                break;
            default:
                $response = array('status' => 'fail', 'message' => 'Invalid action');
        }
    }
}

function analyzePerformance($dbase, $tcon) {
    $start_time = microtime(true);

    // Test the main query performance
    $test_query = "
        SELECT
            user.userID,
            user.email,
            CONCAT(user.first_name, ' ', user.last_name) AS name,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(lc.leads), 0) AS total_leads,
            COALESCE(SUM(lc.listing_cost), 0) AS total_expenses,
            COALESCE(SUM(lc.total_published), 0) AS total_listings,
            COALESCE(COUNT(DISTINCT dis.dealID), 0) AS total_deals,
            COALESCE(SUM(d.purchase_price), 0) AS property_value,
            COALESCE(SUM(d.gross_commission), 0) AS gross_commission,
            COALESCE(SUM(dac.net_indus), 0) AS net_indus
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
        WHERE user.id <> ''
            AND user.status <> 'DEA'
        GROUP BY user.userID, user.first_name, user.last_name
        LIMIT 10
    ";

    $result = $dbase->queryToWhile_2($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000; // Convert to milliseconds

    return array(
        'status' => 'success',
        'execution_time_ms' => round($execution_time, 2),
        'records_returned' => count($result),
        'query_analyzed' => $test_query,
        'performance_rating' => getPerformanceRating($execution_time),
        'recommendations' => getRecommendations($execution_time)
    );
}

function checkIndexes($dbase, $tcon) {
    $tables = array('listing_cost_1', 'user', 'deal', 'deal_internal_share', 'deal_accounts_calc');
    $indexes = array();

    foreach ($tables as $table) {
        $index_query = "SHOW INDEX FROM $table";
        $index_result = $dbase->queryToWhile_2($index_query);
        $indexes[$table] = $index_result;
    }

    return array(
        'status' => 'success',
        'indexes' => $indexes,
        'missing_indexes' => getMissingIndexes($indexes)
    );
}

function getSlowQueries($dbase, $tcon) {
    // Check if slow query log is enabled
    $slow_log_status = $dbase->queryto_fetch_api("SHOW VARIABLES LIKE 'slow_query_log'");
    $slow_log_file = $dbase->queryto_fetch_api("SHOW VARIABLES LIKE 'slow_query_log_file'");

    return array(
        'status' => 'success',
        'slow_query_log_enabled' => $slow_log_status['Value'] ?? 'OFF',
        'slow_query_log_file' => $slow_log_file['Value'] ?? 'Not set',
        'recommendation' => 'Enable slow query log to track performance issues'
    );
}

function getTableStats($dbase, $tcon) {
    $tables = array('listing_cost_1', 'user', 'deal', 'deal_internal_share', 'deal_accounts_calc');
    $stats = array();

    foreach ($tables as $table) {
        $table_info = $dbase->queryto_fetch_api("SELECT
            TABLE_ROWS as row_count,
            DATA_LENGTH as data_size,
            INDEX_LENGTH as index_size,
            (DATA_LENGTH + INDEX_LENGTH) as total_size
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = '$table'");

        $stats[$table] = array(
            'row_count' => $table_info['row_count'] ?? 0,
            'data_size_mb' => round(($table_info['data_size'] ?? 0) / 1024 / 1024, 2),
            'index_size_mb' => round(($table_info['index_size'] ?? 0) / 1024 / 1024, 2),
            'total_size_mb' => round(($table_info['total_size'] ?? 0) / 1024 / 1024, 2)
        );
    }

    return array(
        'status' => 'success',
        'table_statistics' => $stats,
        'total_data_size_mb' => array_sum(array_column($stats, 'total_size_mb')),
        'total_row_count' => array_sum(array_column($stats, 'row_count'))
    );
}

function getPerformanceRating($execution_time) {
    if ($execution_time < 100) {
        return 'Excellent';
    } elseif ($execution_time < 500) {
        return 'Good';
    } elseif ($execution_time < 1000) {
        return 'Fair';
    } else {
        return 'Poor';
    }
}

function getRecommendations($execution_time) {
    $recommendations = array();

    if ($execution_time > 1000) {
        $recommendations[] = 'Query is very slow. Consider adding database indexes.';
        $recommendations[] = 'Implement query result caching.';
        $recommendations[] = 'Consider pagination to reduce data load.';
    } elseif ($execution_time > 500) {
        $recommendations[] = 'Query could be optimized. Check for missing indexes.';
        $recommendations[] = 'Consider implementing pagination.';
    } elseif ($execution_time > 100) {
        $recommendations[] = 'Query performance is acceptable but could be improved.';
    } else {
        $recommendations[] = 'Query performance is good.';
    }

    return $recommendations;
}

function getMissingIndexes($indexes) {
    $missing = array();

    // Check for critical missing indexes
    if (!hasIndex($indexes['listing_cost_1'], 'email')) {
        $missing[] = 'listing_cost_1.email';
    }
    if (!hasIndex($indexes['listing_cost_1'], 'portal')) {
        $missing[] = 'listing_cost_1.portal';
    }
    if (!hasIndex($indexes['user'], 'email')) {
        $missing[] = 'user.email';
    }
    if (!hasIndex($indexes['deal_internal_share'], 'agentID')) {
        $missing[] = 'deal_internal_share.agentID';
    }
    if (!hasIndex($indexes['deal'], 'lead_source')) {
        $missing[] = 'deal.lead_source';
    }

    return $missing;
}

function hasIndex($table_indexes, $column) {
    foreach ($table_indexes as $index) {
        if ($index['Column_name'] === $column) {
            return true;
        }
    }
    return false;
}

echo json_encode($response);
