<?php
/**
 * Performance Test Script
 * Compare different API versions and measure performance improvements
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

        $test_type = isset($data->test_type) ? $data->test_type : 'performance_comparison';

        switch($test_type) {
            case 'performance_comparison':
                $response = performanceComparison($dbase, $tcon);
                break;
            case 'query_analysis':
                $response = queryAnalysis($dbase, $tcon);
                break;
            case 'index_check':
                $response = indexCheck($dbase, $tcon);
                break;
            case 'table_stats':
                $response = tableStats($dbase, $tcon);
                break;
            default:
                $response = array('status' => 'fail', 'message' => 'Invalid test type');
        }
    }
}

function performanceComparison($dbase, $tcon) {
    $results = array();

    // Test 1: Basic query performance
    $start_time = microtime(true);
    $basic_query = "
        SELECT COUNT(*) as total_users
        FROM user
        WHERE status <> 'DEA'
    ";
    $basic_result = $dbase->queryto_fetch_api($basic_query);
    $basic_time = (microtime(true) - $start_time) * 1000;

    $results['basic_query'] = array(
        'query' => $basic_query,
        'result' => $basic_result,
        'time_ms' => round($basic_time, 2)
    );

    // Test 2: Join performance
    $start_time = microtime(true);
    $join_query = "
        SELECT user.userID, COUNT(lc.id) as listing_count
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 10
    ";
    $join_result = $dbase->queryToWhile_2($join_query);
    $join_time = (microtime(true) - $start_time) * 1000;

    $results['join_query'] = array(
        'query' => $join_query,
        'result_count' => count($join_result),
        'time_ms' => round($join_time, 2)
    );

    // Test 3: Aggregation performance
    $start_time = microtime(true);
    $agg_query = "
        SELECT
            user.userID,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(lc.leads), 0) AS total_leads,
            COALESCE(SUM(lc.listing_cost), 0) AS total_expenses,
            COALESCE(SUM(lc.total_published), 0) AS total_listings
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 10
    ";
    $agg_result = $dbase->queryToWhile_2($agg_query);
    $agg_time = (microtime(true) - $start_time) * 1000;

    $results['aggregation_query'] = array(
        'query' => $agg_query,
        'result_count' => count($agg_result),
        'time_ms' => round($agg_time, 2)
    );

    // Test 4: Full complex query
    $start_time = microtime(true);
    $complex_query = "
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
        ORDER BY total_leads DESC
        LIMIT 10
    ";
    $complex_result = $dbase->queryToWhile_2($complex_query);
    $complex_time = (microtime(true) - $start_time) * 1000;

    $results['complex_query'] = array(
        'query' => $complex_query,
        'result_count' => count($complex_result),
        'time_ms' => round($complex_time, 2)
    );

    return array(
        'status' => 'success',
        'test_type' => 'performance_comparison',
        'results' => $results,
        'summary' => array(
            'basic_query_time' => round($basic_time, 2),
            'join_query_time' => round($join_time, 2),
            'aggregation_query_time' => round($agg_time, 2),
            'complex_query_time' => round($complex_time, 2),
            'total_test_time' => round(($basic_time + $join_time + $agg_time + $complex_time), 2)
        )
    );
}

function queryAnalysis($dbase, $tcon) {
    $analysis = array();

    // Test query with EXPLAIN
    $test_query = "
        SELECT
            user.userID,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 5
    ";

    // Get EXPLAIN results
    $explain_result = $dbase->queryToWhile_2("EXPLAIN " . $test_query);

    $analysis['explain_plan'] = $explain_result;
    $analysis['test_query'] = $test_query;

    // Check for slow queries
    $slow_queries = $dbase->queryToWhile_2("
        SELECT
            sql_text,
            exec_count,
            avg_timer_wait/1000000000 as avg_time_seconds
        FROM performance_schema.events_statements_summary_by_digest
        WHERE avg_timer_wait > 1000000000
        ORDER BY avg_timer_wait DESC
        LIMIT 10
    ");

    $analysis['slow_queries'] = $slow_queries;

    return array(
        'status' => 'success',
        'test_type' => 'query_analysis',
        'analysis' => $analysis
    );
}

function indexCheck($dbase, $tcon) {
    $indexes = array();

    // Check indexes on user table
    $user_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM user");
    $indexes['user_table'] = $user_indexes;

    // Check indexes on listing_cost_1 table
    $listing_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM listing_cost_1");
    $indexes['listing_cost_1_table'] = $listing_indexes;

    // Check indexes on deal table
    $deal_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM deal");
    $indexes['deal_table'] = $deal_indexes;

    // Check indexes on deal_internal_share table
    $deal_share_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM deal_internal_share");
    $indexes['deal_internal_share_table'] = $deal_share_indexes;

    // Check indexes on deal_accounts_calc table
    $deal_accounts_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM deal_accounts_calc");
    $indexes['deal_accounts_calc_table'] = $deal_accounts_indexes;

    return array(
        'status' => 'success',
        'test_type' => 'index_check',
        'indexes' => $indexes
    );
}

function tableStats($dbase, $tcon) {
    $stats = array();

    // Get table statistics
    $tables = ['user', 'listing_cost_1', 'deal_internal_share', 'deal', 'deal_accounts_calc'];

    foreach ($tables as $table) {
        $table_stats = $dbase->queryto_fetch_api("
            SELECT
                TABLE_NAME,
                TABLE_ROWS,
                DATA_LENGTH,
                INDEX_LENGTH,
                (DATA_LENGTH + INDEX_LENGTH) as TOTAL_SIZE
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = '$table'
        ");

        $stats[$table] = $table_stats;
    }

    // Get database size
    $db_size = $dbase->queryto_fetch_api("
        SELECT
            SUM(DATA_LENGTH + INDEX_LENGTH) as total_size,
            SUM(DATA_LENGTH) as data_size,
            SUM(INDEX_LENGTH) as index_size
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
    ");

    $stats['database_total'] = $db_size;

    return array(
        'status' => 'success',
        'test_type' => 'table_stats',
        'stats' => $stats
    );
}

echo json_encode($response);
