<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        $keyw_query = '';
        if (isset($data->send)) {
            $send = json_decode($data->send);

            $sort_order = " ORDER BY `agent_amount` DESC ";
            $dated_query = '';
            $developer_query = '';
            $branch_query = '';
            if (isset($send->filter)) {
                $filter = json_decode($send->filter);

                if (isset($filter->start_date) and isset($filter->end_date)) {
                    $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                    $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                    if ($end_date != '' and $start_date != '') {
                        $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date) <= '" . $end_date . "' ";
                    }
                }
                if (isset($filter->developer)) {
                    $developer = mysqli_real_escape_string($tcon, $filter->developer);
                    if ($developer != '') {
                        $developer_query = " AND deal.developer = '" . $developer . "'  ";
                    }
                }

                if (isset($filter->sort)) {
                    $sort = mysqli_real_escape_string($tcon, $filter->sort);
                    if ($sort == 'indus') {
                        $sort_order = " ORDER BY `indus_amount` DESC  ";
                    }
                    if ($sort == 'deal') {
                        $sort_order = " ORDER BY `deal_count` DESC  ";
                    }
                    if ($sort == 'deal') {
                        $sort_order = " ORDER BY `deal_count` DESC  ";
                    }
                }                
                if (isset($filter->branch)) {
                    $branch = mysqli_real_escape_string($tcon, $filter->branch);
                    if ($branch != 'All') {
                        $branch_query = " AND deal.branch = '" . $branch . "'  ";
                    }
                }
            }
            $query_hub = $dated_query . $developer_query . $branch_query;


            $agent_group = $dbase->queryToWhile_2("SELECT SUM(deal_internal_share.amount_I) AS `indus_amount`,SUM(deal.commission_amount) AS `agent_amount` ,user.dp,user.first_name,user.last_name,user.id,user.userID,user.gender,COUNT(*) AS `deal_count` FROM `user` LEFT JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE user.rank='4' " . $query_hub . "  GROUP BY user.id " . $sort_order . " ");

            $whole_array = [];
            $i = 0;
            foreach (array_filter($agent_group) as $agk => $ag_val) {
                $temp_array = [];
                $i = $i + 1;
                $userID = $ag_val['userID'];

                $user_name = $ag_val['first_name'] . ' ' . $ag_val['last_name'];


                $direct_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='direct' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");
                $shared_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='shared' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");

                $rent = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.category='rent' AND deal_internal_share.agentID ='$userID' " . $query_hub . "  ");
                $sale = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE ( deal.category='sale' OR deal.category='resale' ) AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");
                $offplan = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.category='offplan' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");


                $internal_share_qry = $dbase->queryto_fetch_api("SELECT SUM(`amount_A`) AS `amount`,COUNT(*) AS `deal_count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE `agentID`='$userID'  " . $query_hub . " ");
                $internal_share_amt = $internal_share_qry['amount'];
                $deal_count = $internal_share_qry['deal_count'];

                $temp_array = array('commission_amount_offplan' => $offplan['commission_amount'], 'commission_amount_sale' => $sale['commission_amount'], 'commission_amount_rent' => $rent['commission_amount'], 'offplan' => $offplan['count'], 'sale' => $sale['count'], 'rent' => $rent['count'], 'shared_commission' => $shared_count['commission_amount'], 'direct_commission' => $direct_count['commission_amount'], 'shared_deals' => $shared_count['count'], 'direct_deals' => $direct_count['count'], 'score_rank' => $i, 'id' => $ag_val['id'], 'to_indus' => $ag_val['indus_amount'], 'amount' => $ag_val['agent_amount'], 'deal_count' => $deal_count, 'agent_name' => $user_name, 'gender' => $ag_val['gender'], 'userID' => $userID, 'dp' => $ag_val['dp']);
                array_push($whole_array, $temp_array);
            }





            $response = array('whole_array' => array_filter($whole_array), 'status' => 'success');
        }
    }
}




echo json_encode($response);
