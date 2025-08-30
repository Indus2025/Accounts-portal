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
                            $fy_query = " AND YEAR(deal.deal_date) = '$fy' ";
                        }
                    }

                    $items = $dbase->queryToWhile_2("SELECT
    COALESCE(SUM(listing_cost.total_published), 0) AS `listings`,
    COALESCE(listing_cost.portal, 'Total') AS `portal`,
    COALESCE(SUM(listing_cost.basic), 0) AS `basic`,
    COALESCE(SUM(listing_cost.hot_sale), 0) AS `hot_sale`,
    COALESCE(SUM(listing_cost.hot_rent), 0) AS `hot_rent`,
    COALESCE(SUM(listing_cost.signature_rent), 0) AS `signature_rent`,
    COALESCE(SUM(listing_cost.signature_sale), 0) AS `signature_sale`,
    COALESCE(SUM(listing_cost.featured), 0) AS `featured`,
    COALESCE(SUM(listing_cost.standard), 0) AS `standard`,
    COALESCE(SUM(listing_cost.premium), 0) AS `premium`,
    COALESCE(SUM(listing_cost.credit_used), 0) AS `credit_used`,
    COALESCE(SUM(listing_cost.leads), 0) AS `leads`,
    COALESCE(SUM(listing_cost.listing_cost), 0) AS `listing_cost`
FROM `listing_cost`
WHERE listing_cost.email = '$email'
GROUP BY listing_cost.portal;
");

                    $whole_array = [];
                    foreach (array_filter($items) as $item_val) {

                        $portal = $item_val['portal'];
                        if ($portal == 'du') {

                            $portal = 'dub';
                        }

                        // Modified query to use COUNT(DISTINCT deal_internal_share.dealID)
                        $deal_data = $dbase->queryto_fetch_api("SELECT
    COUNT(DISTINCT deal_internal_share.dealID) AS `sales_count`,
    SUM(deal.purchase_price) AS `purchase_price`,
    SUM(deal.gross_commission) AS `gross_commission`,
    SUM(deal.commission_amount) AS `commission_amount`,
    SUM(deal_accounts_calc.net_indus) AS `net_indus`
FROM `deal_internal_share`
LEFT JOIN `user` ON user.userID = deal_internal_share.agentID
LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID
LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal_internal_share.dealID
WHERE deal.lead_source = '$portal'
  AND user.email = '$email'
  $fy_query
GROUP BY user.userID;
");

                        // Ensure sales_count is set even if no matching rows are found
                        $sales_count = isset($deal_data['sales_count']) ? $deal_data['sales_count'] : 0;
                        $purchase_price = isset($deal_data['purchase_price']) ? $deal_data['purchase_price'] : 0;
                        $gross_commission = isset($deal_data['gross_commission']) ? $deal_data['gross_commission'] : 0;
                        $commission_amount = isset($deal_data['commission_amount']) ? $deal_data['commission_amount'] : 0;
                        $net_indus = isset($deal_data['net_indus']) ? round($deal_data['net_indus']) : 0;
                        $agent_amount = $gross_commission - $net_indus;


                        $addit = $item_val['listing_cost'] * 0.25;
                        $addit_2 = $addit + $item_val['listing_cost'];

                        $percent_profit = ($net_indus / $addit_2) * 100;

                        $profitability = $net_indus - $addit_2;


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

                        array_push($whole_array, $temp_array);
                    }




                    $response = array('status' => 'success', 'items' => array_filter($whole_array), 'q' => $items);
                }
            }
        }
    }
}
echo json_encode($response);
