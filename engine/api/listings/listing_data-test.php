<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");

$sort = " DESC ";
$sort_by = "user.first_name";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->send)) {
            $filter = json_decode($data->send);

            if (isset($filter->mode)) {
                if ($filter->mode == 'agent_listing_data') {

                    $agent = mysqli_real_escape_string($tcon, $filter->agent);
                    $email = mysqli_real_escape_string($tcon, $filter->email);

                    // Initialize financial year query
                    $fy_query = '';
                    if (isset($filter->fy)) {
                        $fy = mysqli_real_escape_string($tcon, $filter->fy);
                        if ($fy != '') {
                            // Handle multiple years (comma-separated)
                            if (strpos($fy, ',') !== false) {
                                $fy_array = explode(',', $fy);
                                $fy_combined = "'" . implode("','", $fy_array) . "'";
                                $fy_query = " AND YEAR(deal.deal_date) IN ($fy_combined) ";
                            } else {
                                $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                            }
                        }
                    }

                    // Add date filter support for listing data only
                    $date_filter = '';
                    if (isset($filter->start_date) && isset($filter->end_date)) {
                        $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                        $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                        if ($start_date != '' && $end_date != '') {
                            $date_filter = " AND DATE(listing_cost_1.dated) >= '$start_date' AND DATE(listing_cost_1.dated) <= '$end_date' ";
                        }
                    }

                    $items = $dbase->queryToWhile_2("SELECT
    COALESCE(SUM(listing_cost_1.total_published), 0) AS `listings`,
    COALESCE(listing_cost_1.portal, 'Total') AS `portal`,
    COALESCE(SUM(listing_cost_1.basic), 0) AS `basic`,
    COALESCE(SUM(listing_cost_1.hot_sale), 0) AS `hot_sale`,
    COALESCE(SUM(listing_cost_1.hot_rent), 0) AS `hot_rent`,
    COALESCE(SUM(listing_cost_1.signature_rent), 0) AS `signature_rent`,
    COALESCE(SUM(listing_cost_1.signature_sale), 0) AS `signature_sale`,
    COALESCE(SUM(listing_cost_1.featured), 0) AS `featured`,
    COALESCE(SUM(listing_cost_1.standard), 0) AS `standard`,
    COALESCE(SUM(listing_cost_1.premium), 0) AS `premium`,
    COALESCE(SUM(listing_cost_1.credit_used), 0) AS `credit_used`,
    COALESCE(SUM(listing_cost_1.leads), 0) AS `leads`,
    COALESCE(SUM(listing_cost_1.listing_cost), 0) AS `listing_cost`
FROM `listing_cost_1`
WHERE listing_cost_1.email = '$email' $date_filter
GROUP BY listing_cost_1.portal;
");

                    if (!$items) {
                        $response = array('status' => 'fail', 'message' => 'No listing data found for this agent', 'debug' => array('email' => $email));
                        echo json_encode($response);
                        exit;
                    }

                    $whole_array = [];
                    foreach (array_filter($items) as $item_val) {

                        $portal = $item_val['portal'];
                        if ($portal == 'du') {

                            $portal = 'dub';
                        }

                        // Modified query to use COUNT(DISTINCT deal_internal_share.dealID)


                        // Debug: Check if portal mapping is correct
                        $debug_portal = $portal;
                        if ($portal == 'du') {
                            $debug_portal = 'dub';
                        }

                        $deal_data = $dbase->queryto_fetch_api("SELECT
    COALESCE(COUNT(DISTINCT deal_internal_share.dealID), 0) AS `sales_count`,
    COALESCE(SUM(deal.purchase_price), 0) AS `purchase_price`,
    COALESCE(SUM(deal.gross_commission), 0) AS `gross_commission`,
    COALESCE(SUM(deal.commission_amount), 0) AS `commission_amount`,
    COALESCE(SUM(deal_accounts_calc.net_indus), 0) AS `net_indus`
FROM `deal_internal_share`
LEFT JOIN `user` u ON u.userID = deal_internal_share.agentID
LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID
LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal_internal_share.dealID
WHERE deal.lead_source = '$portal'
  AND u.email = '$email'
  $fy_query
GROUP BY u.userID;
");

                        // Ensure sales_count is set even if no matching rows are found
                        $sales_count = isset($deal_data['sales_count']) ? intval($deal_data['sales_count']) : 0;
                        $purchase_price = isset($deal_data['purchase_price']) ? floatval($deal_data['purchase_price']) : 0;
                        $gross_commission = isset($deal_data['gross_commission']) ? floatval($deal_data['gross_commission']) : 0;
                        $commission_amount = isset($deal_data['commission_amount']) ? floatval($deal_data['commission_amount']) : 0;
                        $net_indus = isset($deal_data['net_indus']) ? round(floatval($deal_data['net_indus'])) : 0;
                        $agent_amount = $gross_commission - $net_indus;


                        // $addit = $item_val['listing_cost'] * 0.25;
                        // $addit_2 = $addit + $item_val['listing_cost'];

                        $addit_2 = $item_val['listing_cost'];

                        // Prevent division by zero
                        $percent_profit = ($addit_2 > 0) ? ($net_indus / $addit_2) * 100 : 0;

                        $profitability = $net_indus - $addit_2;


                        // Get dynamic lead source data for ALL lead sources for this agent
                        $lead_source_data = $dbase->queryToWhile_2("SELECT
                            deal.lead_source,
                            COUNT(DISTINCT deal_internal_share.dealID) AS deals,
                            SUM(deal.purchase_price) AS value,
                            SUM(deal.commission_amount) AS commission,
                            SUM(deal_accounts_calc.net_indus) AS net,
                            COALESCE(SUM(listing_cost_1.total_published), 0) AS listings,
                            COALESCE(SUM(listing_cost_1.leads), 0) AS leads,
                            COALESCE(SUM(listing_cost_1.listing_cost), 0) AS cost,
                            COALESCE(SUM(listing_cost_1.credit_used), 0) AS credit_used
                        FROM `deal_internal_share`
                        LEFT JOIN `user` u ON u.userID = deal_internal_share.agentID
                        LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID
                        LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal_internal_share.dealID
                        LEFT JOIN `listing_cost_1` ON listing_cost_1.email = u.email AND listing_cost_1.portal = deal.lead_source
                        WHERE u.email = '$email'
                          AND deal.lead_source IS NOT NULL
                          AND deal.lead_source != ''
                          " . (isset($filter->fy) && $filter->fy != '' ?
                              (strpos($filter->fy, ',') !== false ?
                                  " AND YEAR(deal.deal_date) IN ('" . str_replace(',', "','", mysqli_real_escape_string($tcon, $filter->fy)) . "')" :
                                  " AND YEAR(deal.deal_date) = '" . mysqli_real_escape_string($tcon, $filter->fy) . "'"
                              ) : "") . "
                        GROUP BY deal.lead_source");

                        $dynamic_fields = array();
                        foreach ($lead_source_data as $ls_data) {
                            $lead_source = $ls_data['lead_source'];
                            $dynamic_fields[$lead_source . '_deals'] = $ls_data['deals'];
                            $dynamic_fields[$lead_source . '_value'] = $ls_data['value'];
                            $dynamic_fields[$lead_source . '_commission'] = $ls_data['commission'];
                            $dynamic_fields[$lead_source . '_net'] = $ls_data['net'];
                            $dynamic_fields[$lead_source . '_listings'] = $ls_data['listings'];
                            $dynamic_fields[$lead_source . '_leads'] = $ls_data['leads'];
                            $dynamic_fields[$lead_source . '_cost'] = $ls_data['cost'];
                            $dynamic_fields[$lead_source . '_credit_used'] = $ls_data['credit_used'];
                        }

                        // Add legacy fields for pf and by
                        if ($portal == 'pf') {
                            $dynamic_fields['property_finder_deals'] = $sales_count;
                            $dynamic_fields['property_finder_value'] = $purchase_price;
                            $dynamic_fields['property_finder_commission'] = $commission_amount;
                            $dynamic_fields['property_finder_net'] = $net_indus;
                            $dynamic_fields['property_finder_listings'] = $item_val['listings'];
                            $dynamic_fields['property_finder_leads'] = $item_val['leads'];
                            $dynamic_fields['property_finder_cost'] = $item_val['listing_cost'];
                            $dynamic_fields['property_finder_credit_used'] = $item_val['credit_used'];
                        } elseif ($portal == 'by') {
                            $dynamic_fields['bayut_deals'] = $sales_count;
                            $dynamic_fields['bayut_value'] = $purchase_price;
                            $dynamic_fields['bayut_commission'] = $commission_amount;
                            $dynamic_fields['bayut_net'] = $net_indus;
                            $dynamic_fields['bayut_listings'] = $item_val['listings'];
                            $dynamic_fields['bayut_leads'] = $item_val['leads'];
                            $dynamic_fields['bayut_cost'] = $item_val['listing_cost'];
                            $dynamic_fields['bayut_credit_used'] = $item_val['credit_used'];
                        }

                        $temp_array = array(
                            'percent_profit' => $percent_profit,
                            'profitability' => $profitability,
                            'agent_amount' => $agent_amount,
                            'net_indus' => $net_indus,
                            'addition' => $addit_2,
                            'commission_amount' => $commission_amount,
                            'gross_commission' => $gross_commission,
                            'purchase_price' => $purchase_price,
                            'sales_count' => $sales_count,
                            'listings' => $item_val['listings'],
                            'portal' => $item_val['portal'],
                            'basic' => $item_val['basic'],
                            'hot_sale' => $item_val['hot_sale'],
                            'hot_rent' => $item_val['hot_rent'],
                            'signature_rent' => $item_val['signature_rent'],
                            'signature_sale' => $item_val['signature_sale'],
                            'featured' => $item_val['featured'],
                            'standard' => $item_val['standard'],
                            'premium' => $item_val['premium'],
                            'credit_used' => $item_val['credit_used'],
                            'leads' => $item_val['leads'],
                            'listing_cost' => $item_val['listing_cost']
                        );

                        // Merge dynamic fields with temp array
                        $temp_array = array_merge($temp_array, $dynamic_fields);

                        array_push($whole_array, $temp_array);

                        // Debug: Track portal data for troubleshooting
                        $debug_info['portal_debug'][] = array(
                            'portal' => $item_val['portal'],
                            'mapped_portal' => $portal,
                            'debug_portal' => $debug_portal,
                            'sales_count' => $sales_count,
                            'email' => $email,
                            'fy_query' => $fy_query,
                            'deal_data' => $deal_data
                        );
                    }


                    // Get lead source mapping
                    $lead_source_mapping = array(
                        'ad' => 'Personal Lead',
                        'pf' => 'Property Finder',
                        'by' => 'Bayut',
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

                    $debug_info = array(
                        'agent' => $agent,
                        'email' => $email,
                        'total_portals' => count($whole_array),
                        'portal_data' => $items,
                        'fy_query' => $fy_query,
                        'fy_applied' => isset($filter->fy) ? $filter->fy : 'no fy',
                        'fy_filter_received' => isset($filter->fy) ? $filter->fy : 'none',
                        'fy_query_applied' => $fy_query,
                        'date_filter' => isset($filter->start_date) && isset($filter->end_date) ?
                            array('start_date' => $filter->start_date, 'end_date' => $filter->end_date) : 'no date filter',
                        'sample_deal_query' => "SELECT COUNT(DISTINCT deal_internal_share.dealID) FROM deal_internal_share LEFT JOIN user u ON u.userID = deal_internal_share.agentID LEFT JOIN deal ON deal.id = deal_internal_share.dealID WHERE deal.lead_source = 'pf' AND u.email = '$email' $fy_query",
                        'available_lead_sources' => $dbase->queryToWhile_2("SELECT DISTINCT lead_source FROM deal WHERE lead_source IS NOT NULL AND lead_source != '' LIMIT 10"),
                        'agent_deals_check' => $dbase->queryToWhile_2("SELECT lead_source, COUNT(DISTINCT deal.id) as deal_count FROM deal_internal_share LEFT JOIN user u ON u.userID = deal_internal_share.agentID LEFT JOIN deal ON deal.id = deal_internal_share.dealID WHERE u.email = '$email' $fy_query GROUP BY lead_source"),
                        'lead_source_data_sample' => $dbase->queryToWhile_2("SELECT deal.lead_source, COUNT(DISTINCT deal_internal_share.dealID) AS deals FROM deal_internal_share LEFT JOIN user u ON u.userID = deal_internal_share.agentID LEFT JOIN deal ON deal.id = deal_internal_share.dealID WHERE u.email = '$email' $fy_query GROUP BY deal.lead_source LIMIT 5")
                    );

                    $response = array(
                        'status' => 'success',
                        'items' => array_filter($whole_array),
                        'debug' => $debug_info,
                        'lead_source_mapping' => $lead_source_mapping
                    );
                }
            }
        }
    }
}
echo json_encode($response);
