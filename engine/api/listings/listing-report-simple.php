<?php
/**
 * Simplified Listing Report API
 * This version removes dynamic lead source columns to isolate the error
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
        $net_query = '';
        $deal_query = '';
        $price_query = '';
        $gross_query = '';
        $pf_query = '';
        $by_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            // Search query
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( user.first_name LIKE '%" . $search . "%' OR user.last_name LIKE '%" . $search . "%' OR user.phone LIKE '%" . $search . "%' OR user.email LIKE '%" . $search . "%'  ) ";
                }
            }

            // Portal query
            if (isset($filter->portal)) {
                $portal = mysqli_real_escape_string($tcon, $filter->portal);
                if ($portal != '') {
                    $portal_query = " AND lc.portal = '$portal' ";
                }
            }

            // Financial year query
            if (isset($filter->fy)) {
                $fy = mysqli_real_escape_string($tcon, $filter->fy);
                if ($fy != '') {
                    $fy_query = " AND YEAR(d.deal_date) = '$fy' ";
                }
            }

            // Agent query
            if (isset($filter->agent)) {
                $agent_combined = '';
                if (is_array($filter->agent)) {
                    $agent_len = sizeof($filter->agent);
                    if ($agent_len > 0) {
                        for ($si = 0; $si < $agent_len; $si++) {
                            $agent_combined .= "'" . $filter->agent[$si] . "',";
                        }
                        $agent_combined = rtrim($agent_combined, ',');
                        $agent_query = " AND user.userID IN ($agent_combined)  ";
                    }
                }
            }

            // Date range query
            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(lc.dated) >= '" . $start_date . "' AND DATE(lc.dated) <= '" . $end_date . "' ";
                }
            }

            // Cost range query
            if (isset($filter->start_cost) and isset($filter->end_cost)) {
                $end_cost = mysqli_real_escape_string($tcon, $filter->end_cost);
                $start_cost = mysqli_real_escape_string($tcon, $filter->start_cost);
                if ($start_cost != '' and $end_cost != '') {
                    $cost_query = " HAVING total_expenses >= $start_cost AND total_expenses <= $end_cost";
                }
            }

            // Listing range query
            if (isset($filter->start_listing) and isset($filter->end_listing)) {
                $end_listing = mysqli_real_escape_string($tcon, $filter->end_listing);
                $start_listing = mysqli_real_escape_string($tcon, $filter->start_listing);
                if ($start_listing != '' and $end_listing != '') {
                    $listing_query = " HAVING total_listings >= $start_listing AND total_listings <= $end_listing";
                }
            }

            // Credit used range query
            if (isset($filter->start_credit_used) and isset($filter->end_credit_used)) {
                $end_credit_used = mysqli_real_escape_string($tcon, $filter->end_credit_used);
                $start_credit_used = mysqli_real_escape_string($tcon, $filter->start_credit_used);
                if ($start_credit_used != '' and $end_credit_used != '') {
                    $credit_used_query = " HAVING total_credit_used >= $start_credit_used AND total_credit_used <= $end_credit_used";
                }
            }

            // Lead range query
            if (isset($filter->start_lead) and isset($filter->end_lead)) {
                $end_lead = mysqli_real_escape_string($tcon, $filter->end_lead);
                $start_lead = mysqli_real_escape_string($tcon, $filter->start_lead);
                if ($start_lead != '' and $end_lead != '') {
                    $lead_query = " HAVING total_leads >= $start_lead AND total_leads <= $end_lead";
                }
            }
        }

        // Simplified query without dynamic lead source columns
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
            LEFT JOIN listing_cost_1 lc ON lc.email = user.email " . $dated_query . " " . $portal_query . "
            LEFT JOIN deal_internal_share dis ON dis.agentID = user.userID
            LEFT JOIN deal d ON d.id = dis.dealID
            LEFT JOIN deal_accounts_calc dac ON dac.dealID = d.id
            WHERE user.id <> ''
                AND user.status <> 'DEA'
                " . $search_query . " " . $agent_query . " " . $fy_query . "
            GROUP BY user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
            " . $cost_query . " " . $lead_query . " " . $net_query . " " . $listing_query . " " . $deal_query . " " . $credit_used_query . "
            " . $price_query . " " . $gross_query . " " . $pf_query . " " . $by_query . "
            ORDER BY " . $sort_by . " " . $sort . "
            LIMIT " . $offset . ", " . $page_size;

        // Execute query with error handling
        $items = $dbase->queryToWhile_2($query);

        // Check for query errors
        if ($items === false) {
            $response = array(
                'status' => 'error',
                'message' => 'Database query failed',
                'debug' => array(
                    'query' => $query,
                    'error' => mysqli_error($tcon),
                    'errno' => mysqli_errno($tcon)
                )
            );
            echo json_encode($response);
            exit;
        }

        $whole_array = [];
        foreach (array_filter($items) as $item_key => $item_val) {
            $email = $item_val['email'];
            $listing_cost = $item_val['total_expenses'];

            $addit = $listing_cost * 0.25;
            $addit_2 = $addit + $listing_cost;

            $temp_array = array(
                'total_expenses' => $addit_2,
                'net_indus' => $item_val['net_indus'],
                'gross_commission' => $item_val['gross_commission'],
                'total_sales' => $item_val['total_deals'],  // Changed from total_deals to total_sales
                'total_credit_used' => $item_val['total_credit_used'],
                'property_value' => $item_val['property_value'],
                'leads' => $item_val['total_leads'],  // Changed from total_leads to leads
                'total_listings' => $item_val['total_listings'],
                'userID' => $item_val['userID'],
                'email' => $item_val['email'],
                'name' => $item_val['name'],
                'dp' => $item_val['dp'],
                'phone' => $item_val['phone'],
                'gender' => $item_val['gender'],
                'start_date' => $item_val['start_date'],
                'end_date' => $item_val['end_date'],
                'property_finder_listings' => $item_val['property_finder_listings'],
                'bayut_listings' => $item_val['bayut_listings'],
                'property_finder_leads' => $item_val['property_finder_leads'],
                'bayut_leads' => $item_val['bayut_leads'],
                'property_finder_cost' => $item_val['property_finder_cost'],
                'bayut_cost' => $item_val['bayut_cost'],
                'property_finder_credit_used' => $item_val['property_finder_credit_used'],
                'bayut_credit_used' => $item_val['bayut_credit_used'],
                'property_finder_deals' => $item_val['property_finder_deals'],
                'bayut_deals' => $item_val['bayut_deals'],
                'property_finder_value' => $item_val['property_finder_value'],
                'bayut_value' => $item_val['bayut_value'],
                'property_finder_commission' => $item_val['property_finder_commission'],
                'bayut_commission' => $item_val['bayut_commission'],
                'property_finder_net' => $item_val['property_finder_net'],
                'bayut_net' => $item_val['bayut_net']
            );

            if ($temp_array != null) {
                array_push($whole_array, $temp_array);
            }
        }

        // Get total count for pagination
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

        $total_count = $count_query['total_count'] ?? 0;

        // Get current user info
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        $response = array(
            'status' => 'success',
            'list' => $whole_array,
            'count' => count($whole_array),
            'total_count' => $total_count,
            'CU' => $cUser,
            'debug' => array(
                'query_execution' => array(
                    'query_length' => strlen($query),
                    'items_count' => is_array($items) ? count($items) : 'not_array',
                    'items_type' => gettype($items),
                    'whole_array_count' => count($whole_array),
                    'filtered_array_count' => count(array_filter($whole_array))
                ),
                'column_mapping_fix' => array(
                    'total_deals_changed_to' => 'total_sales',
                    'total_leads_changed_to' => 'leads',
                    'frontend_expectations' => array(
                        'total_listings' => '✅',
                        'total_credit_used' => '✅',
                        'total_expenses' => '✅',
                        'leads' => '✅ (fixed)',
                        'total_sales' => '✅ (fixed)',
                        'property_value' => '✅',
                        'gross_commission' => '✅',
                        'net_indus' => '✅'
                    )
                ),
                'simplified_version' => 'Dynamic lead source columns removed for debugging'
            )
        );
    }
}

echo json_encode($response);
