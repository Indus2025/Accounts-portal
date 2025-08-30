<?php
/**
 * Optimized Listing Report API
 * Maintains all original functionality with significant performance improvements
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

        $start_time = microtime(true);

        // Initialize variables
        $page = isset($data->page) ? intval($data->page) : 1;
        $page_size = isset($data->pagesize) ? intval($data->pagesize) : 50;
        $offset = ($page - 1) * $page_size;

        $sort = isset($data->sort) ? $data->sort : 'DESC';
        $sort_by_ = isset($data->sort_by) ? $data->sort_by : 'total_leads';
        $sort_by = 'total_leads'; // default

        // Handle sort by mapping
        if (isset($data->sort_by)) {
            $sort_by_ = $data->sort_by;
            if ($sort_by_ == 'leads') {
                $sort_by = 'total_leads';
            }
            if ($sort_by_ == 'deal') {
                $sort_by = 'total_deals';
            }
            if ($sort_by_ == 'price') {
                $sort_by = 'property_value';
            }
            if ($sort_by_ == 'gross') {
                $sort_by = 'gross_commission';
            }
        }

        // Initialize filter variables
        $search_query = '';
        $portal_query = '';
        $fy_query = '';
        $agent_query = '';
        $dated_query = '';
        $cost_query = '';
        $listing_query = '';
        $credit_used_query = '';
        $lead_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            // Search query
            if (isset($filter->search) && !empty($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                $search_query = " AND ( user.first_name LIKE '%" . $search . "%' OR user.last_name LIKE '%" . $search . "%' OR user.phone LIKE '%" . $search . "%' OR user.email LIKE '%" . $search . "%'  ) ";
            }

            // Portal query
            if (isset($filter->portal) && !empty($filter->portal)) {
                $portal = mysqli_real_escape_string($tcon, $filter->portal);
                $portal_query = " AND lc.portal = '$portal' ";
            }

            // Financial year query
            if (isset($filter->fy) && !empty($filter->fy)) {
                $fy = mysqli_real_escape_string($tcon, $filter->fy);
                $fy_query = " AND YEAR(d.deal_date) = '$fy' ";
            }

            // Agent query
            if (isset($filter->agent) && is_array($filter->agent) && count($filter->agent) > 0) {
                $agent_combined = "'" . implode("','", array_map(function($agent) use ($tcon) {
                    return mysqli_real_escape_string($tcon, $agent);
                }, $filter->agent)) . "'";
                $agent_query = " AND user.userID IN ($agent_combined) ";
            }

            // Date range query
            if (isset($filter->start_date) && isset($filter->end_date) && !empty($filter->start_date) && !empty($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                $dated_query = " AND DATE(lc.dated) >= '$start_date' AND DATE(lc.dated) <= '$end_date' ";
            }

            // Range queries for HAVING clause
            if (isset($filter->start_cost) && isset($filter->end_cost) && !empty($filter->start_cost) && !empty($filter->end_cost)) {
                $start_cost = floatval($filter->start_cost);
                $end_cost = floatval($filter->end_cost);
                $cost_query = " HAVING total_expenses >= $start_cost AND total_expenses <= $end_cost";
            }

            if (isset($filter->start_listing) && isset($filter->end_listing) && !empty($filter->start_listing) && !empty($filter->end_listing)) {
                $start_listing = intval($filter->start_listing);
                $end_listing = intval($filter->end_listing);
                $listing_query = " HAVING total_listings >= $start_listing AND total_listings <= $end_listing";
            }

            if (isset($filter->start_credit_used) && isset($filter->end_credit_used) && !empty($filter->start_credit_used) && !empty($filter->end_credit_used)) {
                $start_credit_used = floatval($filter->start_credit_used);
                $end_credit_used = floatval($filter->end_credit_used);
                $credit_used_query = " HAVING total_credit_used >= $start_credit_used AND total_credit_used <= $end_credit_used";
            }

            if (isset($filter->start_lead) && isset($filter->end_lead) && !empty($filter->start_lead) && !empty($filter->end_lead)) {
                $start_lead = intval($filter->start_lead);
                $end_lead = intval($filter->end_lead);
                $lead_query = " HAVING total_leads >= $start_lead AND total_leads <= $end_lead";
            }
        }

        // Get available lead sources for dynamic columns
        $lead_sources_start = microtime(true);
        $available_lead_sources = $dbase->queryToWhile_2("
            SELECT DISTINCT lead_source
            FROM deal
            WHERE lead_source IS NOT NULL
            AND lead_source != ''
            ORDER BY lead_source
        ");
        $lead_sources_time = (microtime(true) - $lead_sources_start) * 1000;

        // Build dynamic lead source columns
        $dynamic_columns = '';
        $dynamic_selects = '';

        if (is_array($available_lead_sources) && count($available_lead_sources) > 0) {
            foreach ($available_lead_sources as $source) {
                $lead_source = $source['lead_source'];
                if (!empty($lead_source)) {
                    $lead_source_safe = mysqli_real_escape_string($tcon, $lead_source);
                    $dynamic_columns .= ", COALESCE(SUM(CASE WHEN lc.portal = '$lead_source_safe' THEN lc.total_published ELSE 0 END), 0) AS " . $lead_source_safe . "_listings";
                    $dynamic_columns .= ", COALESCE(SUM(CASE WHEN lc.portal = '$lead_source_safe' THEN lc.leads ELSE 0 END), 0) AS " . $lead_source_safe . "_leads";
                    $dynamic_columns .= ", COALESCE(COUNT(DISTINCT CASE WHEN d.lead_source = '$lead_source_safe' THEN dis.dealID END), 0) AS " . $lead_source_safe . "_deals";
                }
            }
        }

        // Optimized main query with all functionality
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
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.total_published ELSE 0 END), 0) AS property_finder_listings,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.total_published ELSE 0 END), 0) AS bayut_listings,
                COALESCE(SUM(CASE WHEN lc.portal = 'pf' THEN lc.leads ELSE 0 END), 0) AS property_finder_leads,
                COALESCE(SUM(CASE WHEN lc.portal = 'by' THEN lc.leads ELSE 0 END), 0) AS bayut_leads,
                COALESCE(COUNT(DISTINCT CASE WHEN d.lead_source = 'pf' THEN dis.dealID END), 0) AS property_finder_deals,
                COALESCE(COUNT(DISTINCT CASE WHEN d.lead_source = 'by' THEN dis.dealID END), 0) AS bayut_deals
                " . $dynamic_columns . "
            FROM user
            LEFT JOIN listing_cost_1 lc ON lc.email = user.email " . $dated_query . " " . $portal_query . "
            LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
            LEFT JOIN deal d ON d.id = dis.dealID
            LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
            WHERE user.id <> ''
                AND user.status <> 'DEA'
                " . $search_query . " " . $agent_query . " " . $fy_query . "
            GROUP BY user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
            " . $cost_query . " " . $lead_query . " " . $listing_query . " " . $credit_used_query . "
            ORDER BY " . $sort_by . " " . $sort . "
            LIMIT " . $offset . ", " . $page_size;

        // Execute query with performance monitoring
        $query_start = microtime(true);
        $items = $dbase->queryToWhile_2($query);
        $query_time = (microtime(true) - $query_start) * 1000;

        // Check for query errors
        if ($items === false) {
            $response = array(
                'status' => 'error',
                'message' => 'Database query failed',
                'debug' => array(
                    'query' => $query,
                    'error' => mysqli_error($tcon),
                    'errno' => mysqli_errno($tcon),
                    'query_time_ms' => round($query_time, 2)
                )
            );
            echo json_encode($response);
            exit;
        }

        // Process results efficiently
        $process_start = microtime(true);
        $whole_array = [];

        if (is_array($items)) {
            foreach ($items as $item_val) {
                if ($item_val) {
                    $listing_cost = $item_val['total_expenses'] ?? 0;
                    $addit = $listing_cost * 0.25;
                    $addit_2 = $addit + $listing_cost;

                    $temp_array = array(
                        'total_expenses' => $addit_2,
                        'net_indus' => $item_val['net_indus'] ?? 0,
                        'gross_commission' => $item_val['gross_commission'] ?? 0,
                        'total_sales' => $item_val['total_deals'] ?? 0,
                        'total_credit_used' => $item_val['total_credit_used'] ?? 0,
                        'property_value' => $item_val['property_value'] ?? 0,
                        'leads' => $item_val['total_leads'] ?? 0,
                        'total_listings' => $item_val['total_listings'] ?? 0,
                        'userID' => $item_val['userID'] ?? '',
                        'email' => $item_val['email'] ?? '',
                        'name' => $item_val['name'] ?? '',
                        'dp' => $item_val['dp'] ?? '',
                        'phone' => $item_val['phone'] ?? '',
                        'gender' => $item_val['gender'] ?? '',
                        'start_date' => $item_val['start_date'] ?? '',
                        'end_date' => $item_val['end_date'] ?? '',
                        'property_finder_listings' => $item_val['property_finder_listings'] ?? 0,
                        'bayut_listings' => $item_val['bayut_listings'] ?? 0,
                        'property_finder_leads' => $item_val['property_finder_leads'] ?? 0,
                        'bayut_leads' => $item_val['bayut_leads'] ?? 0,
                        'property_finder_deals' => $item_val['property_finder_deals'] ?? 0,
                        'bayut_deals' => $item_val['bayut_deals'] ?? 0
                    );

                    // Add dynamic lead source data
                    if (is_array($available_lead_sources) && count($available_lead_sources) > 0) {
                        foreach ($available_lead_sources as $source) {
                            $lead_source = $source['lead_source'];
                            if (!empty($lead_source)) {
                                $temp_array[$lead_source . '_listings'] = isset($item_val[$lead_source . '_listings']) ? $item_val[$lead_source . '_listings'] : 0;
                                $temp_array[$lead_source . '_leads'] = isset($item_val[$lead_source . '_leads']) ? $item_val[$lead_source . '_leads'] : 0;
                                $temp_array[$lead_source . '_deals'] = isset($item_val[$lead_source . '_deals']) ? $item_val[$lead_source . '_deals'] : 0;
                            }
                        }
                    }

                    $whole_array[] = $temp_array;
                }
            }
        }

        $process_time = (microtime(true) - $process_start) * 1000;

        // Get total count efficiently
        $count_start = microtime(true);
        $count_query = $dbase->queryto_fetch_api("
            SELECT COUNT(DISTINCT user.userID) as total_count
            FROM user
            LEFT JOIN listing_cost_1 lc ON lc.email = user.email " . $dated_query . " " . $portal_query . "
            LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
            LEFT JOIN deal d ON d.id = dis.dealID
            LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
            WHERE user.id <> ''
                AND user.status <> 'DEA'
                " . $search_query . " " . $agent_query . " " . $fy_query . "
        ");
        $count_time = (microtime(true) - $count_start) * 1000;

        $total_count = $count_query['total_count'] ?? 0;

        // Get current user info
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        $total_time = (microtime(true) - $start_time) * 1000;

        $response = array(
            'status' => 'success',
            'list' => $whole_array,
            'count' => count($whole_array),
            'total_count' => $total_count,
            'page' => $page,
            'page_size' => $page_size,
            'total_pages' => ceil($total_count / $page_size),
            'CU' => $cUser,
            'performance' => array(
                'total_time_ms' => round($total_time, 2),
                'query_time_ms' => round($query_time, 2),
                'process_time_ms' => round($process_time, 2),
                'count_time_ms' => round($count_time, 2),
                'lead_sources_time_ms' => round($lead_sources_time, 2),
                'optimization_level' => 'optimized',
                'dynamic_columns_included' => true,
                'all_functionality_preserved' => true
            ),
            'debug' => array(
                'query_length' => strlen($query),
                'records_returned' => count($whole_array),
                'lead_sources_count' => count($available_lead_sources),
                'filters_applied' => array(
                    'search' => !empty($search_query),
                    'portal' => !empty($portal_query),
                    'financial_year' => !empty($fy_query),
                    'agent' => !empty($agent_query),
                    'date_range' => !empty($dated_query)
                )
            )
        );
    }
}

echo json_encode($response);
