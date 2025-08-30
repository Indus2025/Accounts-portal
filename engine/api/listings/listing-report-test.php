<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "../LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");

$sort = " DESC ";
$sort_by = "user.first_name";
$fy_query = "";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }
        if (isset($data->sort_by)) {
            $sort_by_ = mysqli_real_escape_string($tcon, $data->sort_by);
            if ($sort_by_ == 'name') {
                $sort_by = 'user.first_name';
            }
            if ($sort_by_ == 'total_value') {
                $sort_by = 'property_value';
            }
            if ($sort_by_ == 'net_indus') {
                $sort_by = 'net_indus';
            }
            if ($sort_by_ == 'cost') {
                $sort_by = 'total_expenses';
            }
            if ($sort_by_ == 'listing') {
                $sort_by = 'total_listings';
            }
            if ($sort_by_ == 'credit') {
                $sort_by = 'total_credit_used';
            }
            if ($sort_by_ == 'lead') {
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
            if ($sort_by_ == 'property_finder') {
                $sort_by = 'property_finder_listings';
            }
            if ($sort_by_ == 'bayut') {
                $sort_by = 'bayut_listings';
            }
        }

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            $search_query = '';
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( user.first_name LIKE '%" . $search . "%' OR user.last_name LIKE '%" . $search . "%' OR user.phone LIKE '%" . $search . "%' OR user.email LIKE '%" . $search . "%'  ) ";
                }
            }
            $portal_query = '';
            if (isset($filter->portal)) {
                $portal = mysqli_real_escape_string($tcon, $filter->portal);
                if ($portal != '') {
                    $portal_query = " AND listing_cost_1.portal = '$portal' ";
                }
            }
            $fy_query = '';
            if (isset($filter->fy)) {
                $fy_combined = mysqli_real_escape_string($tcon, $filter->fy);
                if ($fy_combined != '') {
                    $fy_query = " AND YEAR(deal.deal_date) IN ($fy_combined) ";
                }
            }

            $agent_query='';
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

            $dated_query = '';
            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(listing_cost_1.dated) >= '" . $start_date . "' AND DATE(listing_cost_1.dated) <= '" . $end_date . "' ";
                }
            }

            $cost_query = '';
            if (isset($filter->start_cost) and isset($filter->end_cost)) {
                $end_cost = mysqli_real_escape_string($tcon, $filter->end_cost);
                $start_cost = mysqli_real_escape_string($tcon, $filter->start_cost);
                if ($start_cost != '' and $end_cost != '') {
                    $cost_query = " HAVING total_expenses >= $start_cost AND total_expenses <= $end_cost";
                }
            }

            $listing_query = '';
            if (isset($filter->start_listing) and isset($filter->end_listing)) {
                $end_listing = mysqli_real_escape_string($tcon, $filter->end_listing);
                $start_listing = mysqli_real_escape_string($tcon, $filter->start_listing);
                if ($start_listing != '' and $end_listing != '') {
                    $listing_query = " HAVING total_listings >= $start_listing AND total_listings <= $end_listing";
                }
            }
            $credit_used_query = '';
            if (isset($filter->start_credit_used) and isset($filter->end_credit_used)) {
                $end_credit_used = mysqli_real_escape_string($tcon, $filter->end_credit_used);
                $start_credit_used = mysqli_real_escape_string($tcon, $filter->start_credit_used);
                if ($start_credit_used != '' and $end_credit_used != '') {
                    $credit_used_query = " HAVING total_credit_used >= $start_credit_used AND total_credit_used <= $end_credit_used";
                }
            }
            $lead_query = '';
            if (isset($filter->start_lead) and isset($filter->end_lead)) {
                $end_lead = mysqli_real_escape_string($tcon, $filter->end_lead);
                $start_lead = mysqli_real_escape_string($tcon, $filter->start_lead);
                if ($start_lead != '' and $end_lead != '') {
                    $lead_query = " HAVING total_leads >= $start_lead AND total_leads <= $end_lead";
                }
            }
            $deal_query = '';
            if (isset($filter->start_deal) and isset($filter->end_deal)) {
                $end_deal = mysqli_real_escape_string($tcon, $filter->end_deal);
                $start_deal = mysqli_real_escape_string($tcon, $filter->start_deal);
                if ($start_deal != '' and $end_deal != '') {
                    $deal_query = " HAVING total_deals >= $start_deal AND total_deals <= $end_deal";
                }
            }
            $price_query = '';
            if (isset($filter->start_price) and isset($filter->end_price)) {
                $end_price = mysqli_real_escape_string($tcon, $filter->end_price);
                $start_price = mysqli_real_escape_string($tcon, $filter->start_price);
                if ($start_price != '' and $end_price != '') {
                    $price_query = " HAVING property_value >= $start_price AND property_value <= $end_price";
                }
            }
            $gross_query = '';
            if (isset($filter->start_gross) and isset($filter->end_gross)) {
                $end_gross = mysqli_real_escape_string($tcon, $filter->end_gross);
                $start_gross = mysqli_real_escape_string($tcon, $filter->start_gross);
                if ($start_gross != '' and $end_gross != '') {
                    $gross_query = " HAVING gross_commission >= $start_gross AND gross_commission <= $end_gross";
                }
            }
            $net_query = '';
            if (isset($filter->start_net) and isset($filter->end_net)) {
                $end_net = mysqli_real_escape_string($tcon, $filter->end_net);
                $start_net = mysqli_real_escape_string($tcon, $filter->start_net);
                if ($start_net != '' and $end_net != '') {
                    $net_query = " HAVING net_indus >= $start_net AND net_indus <= $end_net";
                }
            }
            $pf_query = '';
            if (isset($filter->start_pf) and isset($filter->end_pf)) {
                $end_pf = mysqli_real_escape_string($tcon, $filter->end_pf);
                $start_pf = mysqli_real_escape_string($tcon, $filter->start_pf);
                if ($start_pf != '' and $end_pf != '') {
                    $pf_query = " HAVING property_finder_listings >= $start_pf AND property_finder_listings <= $end_pf";
                }
            }
            $by_query = '';
            if (isset($filter->start_by) and isset($filter->end_by)) {
                $end_by = mysqli_real_escape_string($tcon, $filter->end_by);
                $start_by = mysqli_real_escape_string($tcon, $filter->start_by);
                if ($start_by != '' and $end_by != '') {
                    $by_query = " HAVING bayut_listings >= $start_by AND bayut_listings <= $end_by";
                }
            }
        }

        $available_lead_sources = $dbase->queryToWhile_2("
            SELECT DISTINCT lead_source
            FROM deal
            WHERE lead_source IS NOT NULL
            AND lead_source != ''
            ORDER BY lead_source
        ");

        $lead_source_mapping = array(
            'pf' => 'Property Finder',
            'by' => 'Bayut',
            'ad' => 'Personal Lead',
            'other' => 'Other',
            'osl' => 'Outsource',
            'pc' => 'Phone call',
            '99' => '99 Acres',
            'os' => 'Affiliates',
            'adc' => 'Agent Data Calling',
            'conv' => 'Convolo',
            'dc' => 'Data Calling',
            'dub' => 'Dubizzle',
            'email' => 'Email',
            'fb' => 'Facebook',
            'ga' => 'Google Ads',
            'hod' => 'HOD.CO',
            'HZ' => 'Houza Property',
            'ire' => 'IndusRE Website',
            'ig' => 'Instagram',
            'jp' => 'Just Properties',
            'lp' => 'Landing Page',
            'lin' => 'LinKey',
            'li' => 'LinkedIn',
            'mb' => 'Magic Bricks',
            'pix' => 'Pixel',
            'PRO' => 'PropMatch',
            'sm' => 'SMS',
            'sc' => 'SnapChat',
            'TSR' => 'TS Referral',
            'tl' => 'Taboola',
            'tw' => 'Twitter',
            'wa' => 'Whatsapp',
            'zm' => 'Zoom Property'
        );

        $all_lead_sources = [];

        if (is_array($available_lead_sources) && count($available_lead_sources) > 0) {
            foreach ($available_lead_sources as $source) {
                $lead_source = $source['lead_source'];
                if (!empty($lead_source)) {
                    $all_lead_sources[] = $source;
                }
            }
        }


        $dynamic_lead_source_columns = '';
        if (is_array($available_lead_sources) && count($available_lead_sources) > 0) {
            foreach ($available_lead_sources as $source) {
                $lead_source = $source['lead_source'];
                if (!empty($lead_source) && $lead_source != 'pf' && $lead_source != 'by') {
                    $lead_source_safe = mysqli_real_escape_string($tcon, $lead_source);
                    $dynamic_lead_source_columns .= ", COALESCE((SELECT COUNT(DISTINCT deal_internal_share.dealID)
                        FROM deal_internal_share
                        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
                        WHERE deal_internal_share.agentID = user.userID
                          AND deal.lead_source = '$lead_source_safe'
                          " . $fy_query . "), 0) AS " . $lead_source_safe . "_deals";
                    $dynamic_lead_source_columns .= ", COALESCE((SELECT SUM(deal.purchase_price)
                        FROM deal_internal_share
                        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
                        WHERE deal_internal_share.agentID = user.userID
                          AND deal.lead_source = '$lead_source_safe'
                          " . $fy_query . "), 0) AS " . $lead_source_safe . "_value";
                    $dynamic_lead_source_columns .= ", COALESCE((SELECT SUM(deal.gross_commission)
                        FROM deal_internal_share
                        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
                        WHERE deal_internal_share.agentID = user.userID
                          AND deal.lead_source = '$lead_source_safe'
                          " . $fy_query . "), 0) AS " . $lead_source_safe . "_commission";
                    $dynamic_lead_source_columns .= ", COALESCE((SELECT SUM(deal_accounts_calc.net_indus)
                        FROM deal_internal_share
                        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
                        LEFT JOIN deal_accounts_calc ON deal.id = deal_accounts_calc.dealID
                        WHERE deal_internal_share.agentID = user.userID
                          AND deal.lead_source = '$lead_source_safe'
                          " . $fy_query . "), 0) AS " . $lead_source_safe . "_net";
                }
            }
        }

        $items = $dbase->queryToWhile_2("SELECT
    COALESCE(SUM(listing_cost_1.credit_used), 0) AS total_credit_used,
    COALESCE(SUM(listing_cost_1.leads), 0) AS total_leads,
    COALESCE(SUM(listing_cost_1.listing_cost), 0) AS total_expenses,
    COALESCE(SUM(listing_cost_1.total_published), 0) AS total_listings,
    user.userID,
    user.email,
    CONCAT(user.first_name, ' ', user.last_name) AS name,
    user.dp,
    user.phone,
    user.gender,
    MIN(listing_cost_1.dated) AS start_date,
    MAX(listing_cost_1.dated) AS end_date,
    COALESCE((SELECT COUNT(DISTINCT deal_internal_share.dealID)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          " . $fy_query . "), 0) AS total_deals,
    COALESCE((SELECT SUM(deal.purchase_price)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          " . $fy_query . "), 0) AS property_value,
    COALESCE((SELECT SUM(deal.gross_commission)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          " . $fy_query . "), 0) AS gross_commission,
    COALESCE((SELECT SUM(deal_accounts_calc.net_indus)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        LEFT JOIN deal_accounts_calc ON deal.id = deal_accounts_calc.dealID
        WHERE deal_internal_share.agentID = user.userID
          " . $fy_query . "), 0) AS net_indus,
    COALESCE((SELECT SUM(listing_cost_1.total_published) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'pf' " . $dated_query . "), 0) AS property_finder_listings,
    COALESCE((SELECT SUM(listing_cost_1.total_published) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'by' " . $dated_query . "), 0) AS bayut_listings,
    COALESCE((SELECT SUM(listing_cost_1.leads) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'pf' " . $dated_query . "), 0) AS property_finder_leads,
    COALESCE((SELECT SUM(listing_cost_1.leads) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'by' " . $dated_query . "), 0) AS bayut_leads,
    COALESCE((SELECT SUM(listing_cost_1.listing_cost) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'pf' " . $dated_query . "), 0) AS property_finder_cost,
    COALESCE((SELECT SUM(listing_cost_1.listing_cost) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'by' " . $dated_query . "), 0) AS bayut_cost,
    COALESCE((SELECT SUM(listing_cost_1.credit_used) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'pf' " . $dated_query . "), 0) AS property_finder_credit_used,
    COALESCE((SELECT SUM(listing_cost_1.credit_used) FROM listing_cost_1 WHERE listing_cost_1.email = user.email AND listing_cost_1.portal = 'by' " . $dated_query . "), 0) AS bayut_credit_used,
    COALESCE((SELECT COUNT(DISTINCT deal_internal_share.dealID)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'pf'
          " . $fy_query . "), 0) AS property_finder_deals,
    COALESCE((SELECT COUNT(DISTINCT deal_internal_share.dealID)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'by'
          " . $fy_query . "), 0) AS bayut_deals,
    COALESCE((SELECT SUM(deal.purchase_price)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'pf'
          " . $fy_query . "), 0) AS property_finder_value,
    COALESCE((SELECT SUM(deal.purchase_price)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'by'
          " . $fy_query . "), 0) AS bayut_value,
    COALESCE((SELECT SUM(deal.gross_commission)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'pf'
          " . $fy_query . "), 0) AS property_finder_commission,
    COALESCE((SELECT SUM(deal.gross_commission)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'by'
          " . $fy_query . "), 0) AS bayut_commission,
    COALESCE((SELECT SUM(deal_accounts_calc.net_indus)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        LEFT JOIN deal_accounts_calc ON deal.id = deal_accounts_calc.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'pf'
          " . $fy_query . "), 0) AS property_finder_net,
    COALESCE((SELECT SUM(deal_accounts_calc.net_indus)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        LEFT JOIN deal_accounts_calc ON deal.id = deal_accounts_calc.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND deal.lead_source = 'by'
          " . $fy_query . "), 0) AS bayut_net
    " . $dynamic_lead_source_columns . "
FROM
    listing_cost_1
LEFT JOIN
    user ON listing_cost_1.email = user.email
WHERE
    user.id <> ''
    AND user.status <> 'DEA'
     " . $search_query . " " . $agent_query . " " . $portal_query . " " . $dated_query . "
GROUP BY
    user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
    " . $cost_query . " " . $lead_query . " " . $net_query . "  " . $listing_query . " " . $deal_query . " " . $credit_used_query . "
    " . $price_query . " " . $gross_query . " " . $pf_query . " " . $by_query . "
ORDER BY
    " . $sort_by . " " . $sort . " LIMIT 50
");

        $whole_array = [];
        $temp_array = [];
        $first_row_keys = [];

        foreach (array_filter($items) as $item_key => $item_val) {
            if (empty($first_row_keys)) {
                $first_row_keys = array_keys($item_val);
            }

            $email=$item_val['email'];
            $listing_cost=$item_val['total_expenses'];

            $addit = $listing_cost * 0.25;
            $addit_2 = $addit + $listing_cost;

            $temp_array = array(
                'total_expenses'=>$addit_2,
                'net_indus' => $item_val['net_indus'],
                'gross_commission' => $item_val['gross_commission'],
                'total_deals' => $item_val['total_deals'],
                'total_credit_used' => $item_val['total_credit_used'],
                'property_value' => $item_val['property_value'],
                'total_leads' => $item_val['total_leads'],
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

            // Add dynamic lead source data
            if (is_array($available_lead_sources) && count($available_lead_sources) > 0) {
                foreach ($available_lead_sources as $source) {
                    $lead_source = $source['lead_source'];
                    if (!empty($lead_source) && $lead_source != 'pf' && $lead_source != 'by') {
                        $temp_array[$lead_source . '_deals'] = isset($item_val[$lead_source . '_deals']) ? $item_val[$lead_source . '_deals'] : 0;
                        $temp_array[$lead_source . '_value'] = isset($item_val[$lead_source . '_value']) ? $item_val[$lead_source . '_value'] : 0;
                        $temp_array[$lead_source . '_commission'] = isset($item_val[$lead_source . '_commission']) ? $item_val[$lead_source . '_commission'] : 0;
                        $temp_array[$lead_source . '_net'] = isset($item_val[$lead_source . '_net']) ? $item_val[$lead_source . '_net'] : 0;
                    }
                }
            }

            if ($temp_array != null) {
                array_push($whole_array, $temp_array);
            }
        }

        $debug_info = array(
            'total_records' => count($whole_array),
            'optimization' => 'Enhanced with dynamic lead source support - FY filter fixed',
            'lead_sources_count' => count($all_lead_sources),
            'lead_sources' => array_map(function($source) { return $source['lead_source']; }, $all_lead_sources),
            'available_lead_sources_count' => count($available_lead_sources),
            'available_lead_sources' => array_map(function($source) { return $source['lead_source']; }, $available_lead_sources),
            'fy_query_applied' => $fy_query,
            'dynamic_columns_length' => strlen($dynamic_lead_source_columns),
            'query_result_columns' => $first_row_keys,
            'sample_data_keys' => count($whole_array) > 0 ? array_keys($whole_array[0]) : [],
            'lead_source_mapping' => $lead_source_mapping,
            'formatted_lead_sources' => array_map(function($source) use ($lead_source_mapping) {
                $slug = $source['lead_source'];
                return array(
                    'slug' => $slug,
                    'name' => isset($lead_source_mapping[$slug]) ? $lead_source_mapping[$slug] : ucfirst($slug)
                );
            }, $all_lead_sources)
        );

        $response = array(
            'list' => array_filter($whole_array),
            'count' => count($whole_array),
            'CU' => $api_row,
            'status' => 'success',
            'debug' => $debug_info
        );
    }
}
echo json_encode($response);
