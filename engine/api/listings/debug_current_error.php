<?php
/**
 * Debug Script for Current Error
 * This script will help identify the exact error in the listing report API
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

        $debug_type = isset($data->debug_type) ? $data->debug_type : 'step_by_step';

        switch($debug_type) {
            case 'step_by_step':
                $response = debugStepByStep($dbase, $tcon);
                break;
            case 'check_tables':
                $response = checkTableStructure($dbase, $tcon);
                break;
            case 'test_query_parts':
                $response = testQueryParts($dbase, $tcon);
                break;
            case 'simulate_full_request':
                $response = simulateFullRequest($dbase, $tcon);
                break;
            default:
                $response = array('status' => 'fail', 'message' => 'Invalid debug type');
        }
    }
}

function debugStepByStep($dbase, $tcon) {
    $debug_info = array();

    // Step 1: Check if tables exist
    $debug_info['step1_tables'] = array();
    $tables = ['user', 'listing_cost_1', 'deal_internal_share', 'deal', 'deal_accounts_calc'];
    foreach ($tables as $table) {
        $result = $dbase->queryto_fetch_api("SHOW TABLES LIKE '$table'");
        $debug_info['step1_tables'][$table] = $result ? 'exists' : 'missing';
    }

    // Step 2: Check deal table structure
    $debug_info['step2_deal_structure'] = array();
    $deal_columns = $dbase->queryToWhile_2("DESCRIBE deal");
    if ($deal_columns) {
        foreach ($deal_columns as $col) {
            $debug_info['step2_deal_structure'][] = $col['Field'];
        }
    }

    // Step 3: Test basic user query
    $debug_info['step3_basic_user'] = array();
    $user_query = "SELECT userID, email, first_name, last_name FROM user WHERE status <> 'DEA' LIMIT 1";
    $user_result = $dbase->queryto_fetch_api($user_query);
    $debug_info['step3_basic_user']['query'] = $user_query;
    $debug_info['step3_basic_user']['result'] = $user_result;
    $debug_info['step3_basic_user']['error'] = mysqli_error($tcon);

    // Step 4: Test listing_cost_1 join
    $debug_info['step4_listing_join'] = array();
    $listing_query = "
        SELECT user.userID, user.email, COUNT(lc.id) as listing_count
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $listing_result = $dbase->queryto_fetch_api($listing_query);
    $debug_info['step4_listing_join']['query'] = $listing_query;
    $debug_info['step4_listing_join']['result'] = $listing_result;
    $debug_info['step4_listing_join']['error'] = mysqli_error($tcon);

    // Step 5: Test deal_internal_share join
    $debug_info['step5_deal_share_join'] = array();
    $deal_share_query = "
        SELECT user.userID, COUNT(dis.dealID) as deal_count
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $deal_share_result = $dbase->queryto_fetch_api($deal_share_query);
    $debug_info['step5_deal_share_join']['query'] = $deal_share_query;
    $debug_info['step5_deal_share_join']['result'] = $deal_share_result;
    $debug_info['step5_deal_share_join']['error'] = mysqli_error($tcon);

    // Step 6: Test deal table join
    $debug_info['step6_deal_join'] = array();
    $deal_join_query = "
        SELECT user.userID, COUNT(d.id) as deal_count
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $deal_join_result = $dbase->queryto_fetch_api($deal_join_query);
    $debug_info['step6_deal_join']['query'] = $deal_join_query;
    $debug_info['step6_deal_join']['result'] = $deal_join_result;
    $debug_info['step6_deal_join']['error'] = mysqli_error($tcon);

    // Step 7: Test with deal_date
    $debug_info['step7_deal_date'] = array();
    $deal_date_query = "
        SELECT user.userID, d.deal_date
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.status <> 'DEA'
        LIMIT 1
    ";
    $deal_date_result = $dbase->queryto_fetch_api($deal_date_query);
    $debug_info['step7_deal_date']['query'] = $deal_date_query;
    $debug_info['step7_deal_date']['result'] = $deal_date_result;
    $debug_info['step7_deal_date']['error'] = mysqli_error($tcon);

    // Step 8: Test with YEAR function
    $debug_info['step8_year_function'] = array();
    $year_query = "
        SELECT user.userID, YEAR(d.deal_date) as deal_year
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.status <> 'DEA'
        LIMIT 1
    ";
    $year_result = $dbase->queryto_fetch_api($year_query);
    $debug_info['step8_year_function']['query'] = $year_query;
    $debug_info['step8_year_function']['result'] = $year_result;
    $debug_info['step8_year_function']['error'] = mysqli_error($tcon);

    return array(
        'status' => 'success',
        'debug_type' => 'step_by_step',
        'debug_info' => $debug_info
    );
}

function checkTableStructure($dbase, $tcon) {
    $structure = array();

    // Check deal table structure
    $deal_structure = $dbase->queryToWhile_2("DESCRIBE deal");
    $structure['deal_table'] = $deal_structure;

    // Check listing_cost_1 table structure
    $listing_structure = $dbase->queryToWhile_2("DESCRIBE listing_cost_1");
    $structure['listing_cost_1_table'] = $listing_structure;

    // Check user table structure
    $user_structure = $dbase->queryToWhile_2("DESCRIBE user");
    $structure['user_table'] = $user_structure;

    // Check deal_internal_share table structure
    $deal_share_structure = $dbase->queryToWhile_2("DESCRIBE deal_internal_share");
    $structure['deal_internal_share_table'] = $deal_share_structure;

    // Check deal_accounts_calc table structure
    $deal_accounts_structure = $dbase->queryToWhile_2("DESCRIBE deal_accounts_calc");
    $structure['deal_accounts_calc_table'] = $deal_accounts_structure;

    return array(
        'status' => 'success',
        'debug_type' => 'table_structure',
        'structure' => $structure
    );
}

function testQueryParts($dbase, $tcon) {
    $test_results = array();

    // Test 1: Basic aggregation
    $test1_query = "
        SELECT
            user.userID,
            COALESCE(SUM(lc.credit_used), 0) AS total_credit_used
        FROM user
        LEFT JOIN listing_cost_1 lc ON lc.email = user.email
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $test1_result = $dbase->queryto_fetch_api($test1_query);
    $test_results['test1_basic_aggregation'] = array(
        'query' => $test1_query,
        'result' => $test1_result,
        'error' => mysqli_error($tcon)
    );

    // Test 2: Deal count
    $test2_query = "
        SELECT
            user.userID,
            COALESCE(COUNT(DISTINCT dis.dealID), 0) AS total_deals
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $test2_result = $dbase->queryto_fetch_api($test2_query);
    $test_results['test2_deal_count'] = array(
        'query' => $test2_query,
        'result' => $test2_result,
        'error' => mysqli_error($tcon)
    );

    // Test 3: Deal with purchase price
    $test3_query = "
        SELECT
            user.userID,
            COALESCE(SUM(d.purchase_price), 0) AS property_value
        FROM user
        LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
        LEFT JOIN deal d ON d.id = dis.dealID
        WHERE user.status <> 'DEA'
        GROUP BY user.userID
        LIMIT 1
    ";
    $test3_result = $dbase->queryto_fetch_api($test3_query);
    $test_results['test3_deal_purchase_price'] = array(
        'query' => $test3_query,
        'result' => $test3_result,
        'error' => mysqli_error($tcon)
    );

    // Test 4: Full query without dynamic columns
    $test4_query = "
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
        LIMIT 1
    ";
    $test4_result = $dbase->queryto_fetch_api($test4_query);
    $test_results['test4_full_query_basic'] = array(
        'query' => $test4_query,
        'result' => $test4_result,
        'error' => mysqli_error($tcon)
    );

    return array(
        'status' => 'success',
        'debug_type' => 'query_parts',
        'test_results' => $test_results
    );
}

function simulateFullRequest($dbase, $tcon) {
    // Simulate the exact request that the frontend would make
    $simulated_data = array(
        'API_KEY' => 'test_key',
        'page' => 1,
        'pagesize' => 10,
        'sort' => 'DESC',
        'sort_by' => 'total_leads',
        'filter' => json_encode(array())
    );

    // Convert to object to simulate the actual request
    $data = (object) $simulated_data;

    // Simulate the exact logic from listing-report-test.php
    $response = array('status' => 'fail', 'message' => 'Simulation failed');

    try {
        // Initialize variables as in the original script
        $page = isset($data->page) ? intval($data->page) : 1;
        $page_size = isset($data->pagesize) ? intval($data->pagesize) : 50;
        $offset = ($page - 1) * $page_size;

        $sort = isset($data->sort) ? $data->sort : 'DESC';
        $sort_by_ = isset($data->sort_by) ? $data->sort : 'total_leads';
        $sort_by = 'total_leads'; // default

        // Build the query step by step
        $query = "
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
                GROUP_CONCAT(DISTINCT d.lms_id SEPARATOR ', ') AS lms_ids,
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.total_published ELSE 0 END), 0) AS property_finder_listings,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.total_published ELSE 0 END), 0) AS bayut_listings,
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.leads ELSE 0 END), 0) AS property_finder_leads,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.leads ELSE 0 END), 0) AS bayut_leads,
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.listing_cost ELSE 0 END), 0) AS property_finder_cost,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.listing_cost ELSE 0 END), 0) AS bayut_cost,
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.credit_used ELSE 0 END), 0) AS property_finder_credit_used,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.credit_used ELSE 0 END), 0) AS bayut_credit_used,
                COALESCE(COUNT(DISTINCT CASE WHEN d.lead_source = 'pf' THEN dis.dealID END), 0) AS property_finder_deals,
                COALESCE(COUNT(DISTINCT CASE WHEN d.lead_source = 'by' THEN dis.dealID END), 0) AS bayut_deals,
                COALESCE(SUM(CASE WHEN d.lead_source = 'pf' THEN d.purchase_price ELSE 0 END), 0) AS property_finder_value,
                COALESCE(SUM(CASE WHEN d.lead_source = 'by' THEN d.purchase_price ELSE 0 END), 0) AS bayut_value,
                COALESCE(SUM(CASE WHEN d.lead_source = 'pf' THEN d.gross_commission ELSE 0 END), 0) AS property_finder_commission,
                COALESCE(SUM(CASE WHEN d.lead_source = 'by' THEN d.gross_commission ELSE 0 END), 0) AS bayut_commission,
                COALESCE(SUM(CASE WHEN d.lead_source = 'pf' THEN dac.net_indus ELSE 0 END), 0) AS property_finder_net,
                COALESCE(SUM(CASE WHEN d.lead_source = 'by' THEN dac.net_indus ELSE 0 END), 0) AS bayut_net
            FROM user
            LEFT JOIN listing_cost_1 lc ON lc.email = user.email
            LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
            LEFT JOIN deal d ON d.id = dis.dealID
            LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
            WHERE user.id <> ''
                AND user.status <> 'DEA'
            GROUP BY user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
            ORDER BY " . $sort_by . " " . $sort . "
            LIMIT " . $offset . ", " . $page_size;

        $result = $dbase->queryToWhile_2($query);

        if ($result === false) {
            $response = array(
                'status' => 'error',
                'message' => 'Database query failed',
                'debug' => array(
                    'query' => $query,
                    'error' => mysqli_error($tcon),
                    'errno' => mysqli_errno($tcon)
                )
            );
        } else {
            $response = array(
                'status' => 'success',
                'message' => 'Query executed successfully',
                'debug' => array(
                    'query' => $query,
                    'result_count' => count($result),
                    'sample_result' => array_slice($result, 0, 1)
                )
            );
        }

    } catch (Exception $e) {
        $response = array(
            'status' => 'error',
            'message' => 'Exception occurred',
            'debug' => array(
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            )
        );
    }

    return $response;
}

echo json_encode($response);
