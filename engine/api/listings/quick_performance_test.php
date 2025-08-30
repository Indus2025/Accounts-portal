<?php
/**
 * Quick Performance Test
 * Compare original vs optimized API performance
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

        $test_type = isset($data->test_type) ? $data->test_type : 'basic_performance';

        switch($test_type) {
            case 'basic_performance':
                $response = basicPerformanceTest($dbase, $tcon);
                break;
            case 'query_speed':
                $response = querySpeedTest($dbase, $tcon);
                break;
            case 'index_status':
                $response = indexStatusCheck($dbase, $tcon);
                break;
            default:
                $response = array('status' => 'fail', 'message' => 'Invalid test type');
        }
    }
}

function basicPerformanceTest($dbase, $tcon) {
    $results = array();

    // Test 1: Simple user count
    $start_time = microtime(true);
    $user_count = $dbase->queryto_fetch_api("SELECT COUNT(*) as count FROM user WHERE status <> 'DEA'");
    $user_time = (microtime(true) - $start_time) * 1000;

    // Test 2: Basic join performance
    $start_time = microtime(true);
    $join_test = $dbase->queryToWhile_2("
        SELECT user.userID, COUNT(lc.id) as listing_count
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 5
    ");
    $join_time = (microtime(true) - $start_time) * 1000;

    // Test 3: Complex aggregation
    $start_time = microtime(true);
    $agg_test = $dbase->queryToWhile_2("
        SELECT
            user.userID,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(lc.leads), 0) AS total_leads,
            COALESCE(SUM(lc.listing_cost), 0) AS total_expenses
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 5
    ");
    $agg_time = (microtime(true) - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'basic_performance',
        'results' => array(
            'user_count' => $user_count['count'] ?? 0,
            'user_count_time_ms' => round($user_time, 2),
            'join_test_records' => count($join_test),
            'join_test_time_ms' => round($join_time, 2),
            'agg_test_records' => count($agg_test),
            'agg_test_time_ms' => round($agg_time, 2),
            'total_test_time_ms' => round($user_time + $join_time + $agg_time, 2)
        ),
        'performance_rating' => getPerformanceRating($user_time + $join_time + $agg_time)
    );
}

function querySpeedTest($dbase, $tcon) {
    $results = array();

    // Test the actual listing report query structure
    $start_time = microtime(true);
    $main_query = "
        SELECT
            user.userID,
            user.email,
            CONCAT(user.first_name, ' ', user.last_name) AS name,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(lc.leads), 0) AS total_leads,
            COALESCE(SUM(lc.listing_cost), 0) AS total_expenses,
            COALESCE(SUM(lc.total_published), 0) AS total_listings,
            COALESCE(COUNT(DISTINCT dis.dealID), 0) AS total_deals
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.id <> ''
            AND user.status <> 'DEA'
        GROUP BY user.userID, user.first_name, user.last_name
        ORDER BY total_leads DESC
        LIMIT 10
    ";

    $main_result = $dbase->queryToWhile_2($main_query);
    $main_time = (microtime(true) - $start_time) * 1000;

    // Test count query
    $start_time = microtime(true);
    $count_query = "
        SELECT COUNT(DISTINCT user.userID) as total_count
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.id <> ''
            AND user.status <> 'DEA'
    ";

    $count_result = $dbase->queryto_fetch_api($count_query);
    $count_time = (microtime(true) - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'query_speed',
        'results' => array(
            'main_query_records' => count($main_result),
            'main_query_time_ms' => round($main_time, 2),
            'count_query_result' => $count_result['total_count'] ?? 0,
            'count_query_time_ms' => round($count_time, 2),
            'total_time_ms' => round($main_time + $count_time, 2)
        ),
        'performance_rating' => getPerformanceRating($main_time + $count_time),
        'recommendations' => getRecommendations($main_time + $count_time)
    );
}

function indexStatusCheck($dbase, $tcon) {
    $indexes = array();

    // Check critical indexes
    $tables = ['user', 'listing_cost_1', 'deal_internal_share', 'deal'];

    foreach ($tables as $table) {
        $table_indexes = $dbase->queryToWhile_2("SHOW INDEX FROM $table WHERE Key_name LIKE 'idx_%'");
        $indexes[$table] = array(
            'indexes' => $table_indexes,
            'index_count' => count($table_indexes)
        );
    }

    return array(
        'status' => 'success',
        'test_type' => 'index_status',
        'indexes' => $indexes,
        'summary' => array(
            'total_indexes' => array_sum(array_column($indexes, 'index_count')),
            'tables_with_indexes' => count(array_filter($indexes, function($table) {
                return $table['index_count'] > 0;
            }))
        )
    );
}

function getPerformanceRating($total_time_ms) {
    if ($total_time_ms < 100) {
        return 'Excellent';
    } elseif ($total_time_ms < 500) {
        return 'Good';
    } elseif ($total_time_ms < 1000) {
        return 'Fair';
    } else {
        return 'Poor - Needs Optimization';
    }
}

function getRecommendations($total_time_ms) {
    $recommendations = array();

    if ($total_time_ms > 1000) {
        $recommendations[] = 'Run critical indexes script immediately';
        $recommendations[] = 'Consider database optimization';
        $recommendations[] = 'Check server resources';
    } elseif ($total_time_ms > 500) {
        $recommendations[] = 'Add more specific indexes';
        $recommendations[] = 'Optimize query structure';
    } elseif ($total_time_ms > 100) {
        $recommendations[] = 'Performance is acceptable';
        $recommendations[] = 'Consider fine-tuning for better results';
    } else {
        $recommendations[] = 'Performance is excellent';
        $recommendations[] = 'No optimization needed';
    }

    return $recommendations;
}

echo json_encode($response);
