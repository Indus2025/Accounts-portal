<?php
/**
 * Debug Test Script for Listing Report API
 * This script helps identify issues with the optimized query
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

        $test_type = isset($data->test_type) ? $data->test_type : 'basic';

        switch($test_type) {
            case 'basic':
                $response = testBasicQuery($dbase, $tcon);
                break;
            case 'user_count':
                $response = testUserCount($dbase, $tcon);
                break;
            case 'listing_count':
                $response = testListingCount($dbase, $tcon);
                break;
            case 'deal_count':
                $response = testDealCount($dbase, $tcon);
                break;
            case 'full_query':
                $response = testFullQuery($dbase, $tcon);
                break;
            default:
                $response = array('status' => 'fail', 'message' => 'Invalid test type');
        }
    }
}

function testBasicQuery($dbase, $tcon) {
    $start_time = microtime(true);

    $test_query = "
        SELECT
            user.userID,
            user.email,
            CONCAT(user.first_name, ' ', user.last_name) AS name,
            COUNT(lc.id) as listing_count
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.id <> ''
            AND user.status <> 'DEA'
        GROUP BY user.userID, user.first_name, user.last_name
        LIMIT 5
    ";

    $result = $dbase->queryToWhile_2($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'basic_query',
        'execution_time_ms' => round($execution_time, 2),
        'records_returned' => count($result),
        'sample_data' => array_slice($result, 0, 2),
        'query' => $test_query
    );
}

function testUserCount($dbase, $tcon) {
    $start_time = microtime(true);

    $test_query = "SELECT COUNT(*) as user_count FROM user WHERE user.id <> '' AND user.status <> 'DEA'";

    $result = $dbase->queryto_fetch_api($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'user_count',
        'execution_time_ms' => round($execution_time, 2),
        'user_count' => $result['user_count'] ?? 0,
        'query' => $test_query
    );
}

function testListingCount($dbase, $tcon) {
    $start_time = microtime(true);

    $test_query = "SELECT COUNT(*) as listing_count FROM listing_cost_1";

    $result = $dbase->queryto_fetch_api($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'listing_count',
        'execution_time_ms' => round($execution_time, 2),
        'listing_count' => $result['listing_count'] ?? 0,
        'query' => $test_query
    );
}

function testDealCount($dbase, $tcon) {
    $start_time = microtime(true);

    $test_query = "SELECT COUNT(*) as deal_count FROM deal_internal_share";

    $result = $dbase->queryto_fetch_api($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'deal_count',
        'execution_time_ms' => round($execution_time, 2),
        'deal_count' => $result['deal_count'] ?? 0,
        'query' => $test_query
    );
}

function testFullQuery($dbase, $tcon) {
    $start_time = microtime(true);

    $test_query = "
        SELECT
            user.userID,
            user.email,
            CONCAT(user.first_name, ' ', user.last_name) AS name,
            user.dp,
            user.phone,
            user.gender,
            MIN(lc.dated) AS start_date,
            MAX(lc.dated) AS end_date,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used,
            COALESCE(SUM(lc.leads), 0) AS total_leads,
            COALESCE(SUM(lc.listing_cost), 0) AS total_expenses,
            COALESCE(SUM(lc.total_published), 0) AS total_listings,
            COALESCE(COUNT(DISTINCT dis.dealID), 0) AS total_deals,
            COALESCE(SUM(d.purchase_price), 0) AS property_value,
            COALESCE(SUM(d.gross_commission), 0) AS gross_commission,
            COALESCE(SUM(dac.net_indus), 0) AS net_indus,
            COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.total_published ELSE 0 END), 0) AS property_finder_listings,
            COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.total_published ELSE 0 END), 0) AS bayut_listings
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
        WHERE user.id <> ''
            AND user.status <> 'DEA'
        GROUP BY user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
        ORDER BY user.first_name DESC
        LIMIT 5
    ";

    $result = $dbase->queryToWhile_2($test_query);
    $end_time = microtime(true);
    $execution_time = ($end_time - $start_time) * 1000;

    return array(
        'status' => 'success',
        'test_type' => 'full_query',
        'execution_time_ms' => round($execution_time, 2),
        'records_returned' => count($result),
        'sample_data' => array_slice($result, 0, 2),
        'query' => $test_query,
        'error_check' => checkForErrors($result)
    );
}

function checkForErrors($result) {
    if ($result === false) {
        return 'Query returned false';
    }
    if (empty($result)) {
        return 'Query returned empty result';
    }
    if (!is_array($result)) {
        return 'Query result is not an array';
    }
    return 'No errors detected';
}

echo json_encode($response);
