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
                $sort_by = 'c.name';
            }
            if ($sort_by_ == 'total_value') {
                $sort_by = 'total_value';
            }
            if ($sort_by_ == 'net_indus') {
                $sort_by = 'net_indus';
            }
            if ($sort_by_ == 'cost') {
                $sort_by = 'total_expenses';
            }
            if ($sort_by_ == 'listing') {
                $sort_by = 'total_listngs';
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
                    $portal_query = " AND listing_cost.portal = '$portal' ";
                }
            }
            $fy_query = '';
            if (isset($filter->fy)) {
                $fy = mysqli_real_escape_string($tcon, $filter->fy);
                if ($fy != '') {
                    $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                }
            }

            $dated_query = '';
            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(listing_cost.dated) >= '" . $start_date . "' AND DATE(listing_cost.dated)<= '" . $end_date . "' ";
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
                    $listing_query = " HAVING total_lisitngs >= $start_listing AND total_lisitngs <= $end_listing";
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
            $dated_query = '';
            if (isset($filter->start_date) and isset($filter->end_date)) {
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " HAVING net_indus >= $start_date AND net_indus <= $end_date";
                }
            }
        }

        $items = $dbase->queryToWhile_2("SELECT
    COALESCE(SUM(listing_cost.credit_used), 0) AS total_credit_used,
    COALESCE(SUM(listing_cost.leads), 0) AS total_leads,
    COALESCE(SUM(listing_cost.listing_cost), 0) AS total_expenses,
    COALESCE((listing_cost.total_published), 0) AS total_listings,
    user.userID,
    user.email,
    CONCAT(user.first_name, ' ', user.last_name) AS name,
    user.dp,
    user.phone,
    user.gender,
    COALESCE((SELECT COUNT(DISTINCT deal_internal_share.dealID)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND YEAR(deal.deal_date) = 2024), 0) AS total_deals,
    COALESCE((SELECT SUM(deal.purchase_price)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND YEAR(deal.deal_date) = 2024), 0) AS property_value,
    COALESCE((SELECT SUM(deal.gross_commission)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND YEAR(deal.deal_date) = 2024), 0) AS gross_commission,
    COALESCE((SELECT SUM(deal_accounts_calc.net_indus)
        FROM deal_internal_share
        LEFT JOIN deal ON deal.id = deal_internal_share.dealID
        LEFT JOIN deal_accounts_calc ON deal.id = deal_accounts_calc.dealID
        WHERE deal_internal_share.agentID = user.userID
          AND YEAR(deal.deal_date) = 2024), 0) AS net_indus
FROM
    listing_cost
LEFT JOIN
    user ON listing_cost.email = user.email
WHERE
    user.id <> ''
    AND user.status <> 'DEA'
     " . $portal_query . " " . $search_query . " " . $agent_query . " " . $dated_query . "
GROUP BY
    user.userID, user.first_name, user.last_name, user.dp, user.phone, user.gender
    " . $cost_query . " " . $lead_query . " " . $net_query . "  " . $listing_query . " " . $deal_query . " " . $credit_used_query . "
    " . $price_query . " " . $gross_query . "
ORDER BY
    " . $sort_by . " " . $sort . " LIMIT 50
");

        $whole_array = [];
        $temp_array = [];
        foreach (array_filter($items) as $item_key => $item_val) {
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
                'gender' => $item_val['gender']
            );

            if ($temp_array != null) {
                array_push($whole_array, $temp_array);
            }
        }

        // Add debugging information
        $debug_info = array(
            'filter' => $filter ?? 'no filter',
            'portal_query' => $portal_query ?? 'no portal query',
            'dated_query' => $dated_query ?? 'no date query',
            'agent_query' => $agent_query ?? 'no agent query',
            'search_query' => $search_query ?? 'no search query',
            'total_records' => count($whole_array),
            'sql_debug' => "Query executed with filters: " . json_encode($filter ?? array())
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
