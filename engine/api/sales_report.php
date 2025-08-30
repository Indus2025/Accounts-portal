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
$current_month = date('m');
$current_year = date('Y');;
$fy = $current_year;




$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.company,user.dp,user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cCompany = $api_row['company'];
        $dated_query = '';
        
        $branch_query='';
        if($cCompany=='indus-speciality'){
        $branch_query = " AND deal.branch = 'indus-specialty'  ";
        }
        
        $fy_query = " AND  YEAR(deal.deal_date) = '$current_year' ";

        if (isset($data->send)) {
            $send = json_decode($data->send);

            if (isset($send->fy)) {
                $fy = mysqli_real_escape_string($tcon, $send->fy);
                $fy_query = " AND  YEAR(deal.deal_date) = '$fy' ";
            }

            if (isset($send->start_date) and isset($send->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $send->start_date);
                $end_date = mysqli_real_escape_string($tcon, $send->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                }
            }

            if ($fy != $current_year) {
                $fy_full_date = $fy . '-12-31';
            } else {
                $fy_full_date = date('Y-m-d');
            }

            if (isset($send->branch)) {
                if ($send->branch != 'all') {
                    $branch = mysqli_real_escape_string($tcon, $send->branch);
                    $branch_query = " AND  user.branch = '$branch' ";
                    $user_join="LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID";
                }
            }

            $status_query = '';
            if (isset($send->status)) {
                if ($send->status != '') {
                    $user_join="LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID";
                    $status = mysqli_real_escape_string($tcon, $send->status);
                    if ($status == 'ACT') {
                        $status_query = " AND  user.status <> 'DEA' ";
                    }
                    if ($status == 'DEA') {
                        $status_query = " AND  user.status = 'DEA' ";
                    }
                }
            }



            $dateA = $fy . '-01-01';
            $dateB = $fy_full_date;
            $agent_query = '';
            if (isset($send->agent)) {

                $agent_combined = '';
                if (is_array($send->agent)) {
                    $user_join="LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID";
                    $agent_len = sizeof($send->agent);
                    if ($agent_len > 0) {
                        for ($si = 0; $si < $agent_len; $si++) {
                            $agent_combined .= "'" . $send->agent[$si] . "',";
                        }
                        $agent_combined = rtrim($agent_combined, ',');
                        $agent_query = " AND user.userID IN ($agent_combined)  ";
                    }
                } else {
                    $agent_combined = $send->agent;
                    $agent_query = " AND user.userID = '$agent_combined'  ";
                }
            }

            $rpm_query = '';
            if (isset($send->rpm)) {
$user_join="LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID";
                $rpm_combined = '';
                if (is_array($send->rpm)) {
                    $rpm_len = sizeof($send->rpm);
                    if ($rpm_len > 0) {
                        for ($si = 0; $si < $rpm_len; $si++) {
                            $rpm_combined .= "'" . $send->rpm[$si] . "',";
                        }
                        $rpm_combined = rtrim($rpm_combined, ',');
                        $rpm_query = " AND user.reporting_manager IN ($rpm_combined)  ";
                    }
                } else {
                    $rpm_combined = $send->rpm;
                    $rpm_query = " AND user.reporting_manager = '$rpm_combined'  ";
                }
            }



            $res_query = " AND deal.cancelled <> 1 AND deal.deleted <> 1 ";
            $query_hub = $branch_query . $agent_query . $fy_query . $dated_query . $res_query . $rpm_query;
            $query_hub_2 = $branch_query . $agent_query  . $dated_query . $rpm_query;
            $query_hub_3 = $fy_query . $dated_query . $res_query ;
            
            $sort_order = " ORDER BY `deal_value` DESC ";

            $users_list = $dbase->queryToWhile_2("SELECT user.status,CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,user.id,user.branch,user.userID  FROM `user` INNER JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE user.userID<>''  " . $branch_query . $fy_query . "  GROUP BY user.id ORDER BY user.first_name ASC ");

            $agent_group = $dbase->queryToWhile_2("SELECT user.email,user.reporting_manager,DATE(user.join_date) AS `join_date`, user.status,SUM(deal.purchase_price) AS `deal_value`, user.dp,user.first_name,user.last_name,user.id,user.branch,user.userID  FROM `user` INNER JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE user.userID<>'' " . $status_query . " " . $query_hub . "  GROUP BY user.userID " . $sort_order . " ");

            // $waste_fellows = [];
            $waste_fellows = $dbase->queryToWhile_2("SELECT user.email,user.reporting_manager,CONCAT(user.first_name,' ',user.last_name) AS `user_name`,DATE(user.join_date) AS `join_date`, user.status, 0 AS `deal_value`, user.dp, user.branch, user.first_name, user.last_name, user.id, user.userID FROM `user` LEFT JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID IS NULL AND user.type = 'AG' " . $status_query . " " . $query_hub_2 . " GROUP BY user.id ORDER BY user.first_name ASC");



            $new_arr = array_merge($agent_group, $waste_fellows);

            $monthly_avg = 0;
            $monthly_net_avg = 0;
            $overall_net_contribution = 0;
            $main_agent_gross = 0;
            $net_indus = 0;

            $whole_array = [];
            $i = 0;
            $total_deals = 0;
            $total_value = 0;
            $total_commission = 0;
            $external_share = 0;
            $gross_commission = 0;
            $total_main_agent_comm = 0;
            $total_main_agent_gross = 0;
            $total_other_agent_gross = 0;
            $total_net_indus = 0;
            $monthly_avg_total = 0;
            $total_internal_share = 0;
            $monthly_avg_net_total = 0;
            $total_overall_net_contribution = 0;
            $total_overall_gross_contribution = 0;
            $listing_cost_table = 0;
            $total_addit_2=0;

            $total_share = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.final_agent_amount) AS `sum`,SUM(deal_internal_share.amount_I) AS `sum_amount_I`,SUM(deal_internal_share.amount_A) AS `sum_amount_A` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID<>'' " . $query_hub . " ");
            $total_net_indus_new = $total_share['sum_amount_I'];
            $total_gross_indus_new = $total_share['sum_amount_A'];


            $numberOfDays = 0;
            foreach (array_filter($new_arr) as $agk => $ag_val) {
                $temp_array = [];

                $i = $i + 1;
                $userID = $ag_val['userID'];
                $email = $ag_val['email'];
                $user_name = $ag_val['first_name'] . ' ' . $ag_val['last_name'];

                $join_date = isset($ag_val['join_date']) ? $ag_val['join_date'] : '';
                if ($join_date != '') {
                    $join_year = date('Y', strtotime($join_date));
                    if ($join_year == $fy) {
                        $dateA = $join_date;
                        $dateB = $fy_full_date;
                    } else {
                        $dateA = $fy . '-01-01';
                        $dateB = $fy_full_date;
                    }
                }

                $fraction =  $dbase->findDateFraction($dateA, $dateB);

                $deal_row = $dbase->queryto_fetch_api("SELECT SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id  LEFT JOIN `user` ON deal_internal_share.agentID = user.userID WHERE deal_internal_share.agentID='$userID' " . $query_hub . " ");


                $main_internal_share_ = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.final_agent_amount) AS `agent_commission_amount`,SUM(deal_internal_share.incentive) AS `incentive`,SUM(deal_internal_share.incentive_amount) AS `incentive_amount`, SUM(deal_internal_share.final_agent_amount) AS `sum`,SUM(deal_internal_share.amount_I) AS `sum_amount_I`,SUM(deal_internal_share.amount_A) AS `sum_amount_A` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE deal_internal_share.agentID='$userID' " . $query_hub . " ");


                $main_agent_incentive_amount = $main_internal_share_['incentive_amount'];
                $main_agent_commission_amount = $main_internal_share_['agent_commission_amount'];


                $main_agent_comm = $main_internal_share_['sum'];

                $main_agent_gross = $main_internal_share_['sum_amount_A'];
                $net_indus = $main_internal_share_['sum_amount_I'];
                $monthly_net_avg = $net_indus / $fraction;

                $other_agent_gross = $deal_row['gross_commission'] -  $main_agent_gross;
                $total_other_agent_gross = $total_other_agent_gross + $other_agent_gross;

                $overall_net_contribution = $dbase->findPercentage($net_indus, $total_net_indus_new);
                $overall_gross_contribution = $dbase->findPercentage($main_agent_gross, $total_gross_indus_new);
                $monthly_avg = $main_agent_gross / $fraction;

                // find expense
                // $listing_expense_ = $dbase->queryto_fetch_api("SELECT SUM(expenses.amount) AS `amount` FROM `expenses` WHERE expenses.userID ='$userID' AND YEAR(expenses.dated)='$fy' AND expenses.expense_type='listing' ");
                // $listing_cost = $listing_expense_['amount'];

                
                $listing_expense_= $dbase->queryto_fetch_api("SELECT SUM(DISTINCT listing_cost.listing_cost) AS `total_cost` FROM `listing_cost` WHERE `email`='$email' GROUP BY listing_cost.userID "); 
                $listing_cost=$listing_expense_['total_cost'];
                
                $addit = $listing_cost * 0.25;
                $addit_2 = $addit + $listing_cost;

                $percent_profit = ($net_indus / $addit_2) * 100;
                $profitability = $net_indus - $addit_2;
                
                $total_addit_2 = $total_addit_2+$addit_2; 

                $rpmID = $ag_val['reporting_manager'];
                $rpm_q = $dbase->queryto_fetch_api("SELECT CONCAT(`first_name`, ' ',`last_name`) AS `full_name` FROM `user` WHERE userID ='$rpmID' ");
                $rpm_name = '';
                if (isset($rpm_q['full_name'])) {
                    $rpm_name = $rpm_q['full_name'];
                }

                $temp_array = array(
                    'profitability'=>$profitability,
                    'rpm_name' => $rpm_name,
                    'reporting_manager' => $rpmID,
                    'listing_cost' => $addit_2,
                    'fra' => $fraction,
                    'A' => $dateA,
                    'B' => $dateB,
                    'status' => $ag_val['status'],
                    'id' => $ag_val['id'],
                    'branch' => $ag_val['branch'],
                    'dp' => $ag_val['dp'],
                    'user_name' => $user_name,
                    'userID' => $userID,
                    'total_deals' => $deal_row['count'],
                    'total_value' => $deal_row['deal_value'],
                    'total_commission' => $deal_row['total_commission'],
                    'total_external' => $deal_row['external_share'],
                    'gross_commission' => $deal_row['gross_commission'],
                    'main_agent_comm' => $main_agent_comm,
                    'main_agent_gross' => $main_agent_gross,
                    'other_agent_gross' => $other_agent_gross,
                    'net_indus' => $main_internal_share_['sum_amount_I'],
                    'monthly_avg' => $monthly_avg,
                    'monthly_net_indus' => $monthly_net_avg,
                    'overall_net_contribution' => $overall_net_contribution,
                    'overall_gross_contribution' => $overall_gross_contribution,
                    'total_addit'=> $total_addit_2,
                    'join' => $join_date,
                    'main_agent_incentive_amount' => $main_agent_incentive_amount,
                    'main_agent_commission_amount' => $main_agent_commission_amount
                );

                array_push($whole_array, $temp_array);

                $total_deals = $deal_row['count'] + $total_deals;
                $total_value = $deal_row['deal_value']  + $total_value;
                $total_commission = $deal_row['total_commission']  + $total_commission;
                $external_share = $external_share + $deal_row['external_share'];
                $gross_commission = $gross_commission + $deal_row['gross_commission'];
                $total_main_agent_comm = $total_main_agent_comm + $main_agent_comm;
                $total_main_agent_gross = $total_main_agent_gross + $main_agent_gross;
                $total_net_indus = $total_net_indus + $net_indus;

                $monthly_avg_total = $total_main_agent_gross / $fraction;
                $monthly_avg_net_total = $total_net_indus / $fraction;

                $total_overall_net_contribution = $total_overall_net_contribution + $overall_net_contribution;
                $total_overall_gross_contribution = $total_overall_gross_contribution + $overall_gross_contribution;
                $listing_cost_table = $listing_cost_table + $listing_cost;
            }

            // $deal_row_footer = $dbase->queryto_fetch_api("SELECT SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM  `deal` LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id LEFT JOIN `deal_internal_share` ON deal_internal_share.dealID = deal.id LEFT JOIN `user` ON deal_internal_share.agentID = user.userID  WHERE deal.id <> '' " . $query_hub . " ");
            
            $qqq="SELECT SUM(deal_accounts_calc.net_indus) AS `net_indus`,SUM(deal_accounts_calc.external_share) AS `external_share` ,COUNT(*) AS `count` ,SUM(deal.purchase_price) AS `deal_value`,SUM(deal.gross_commission) AS `gross_commission` ,SUM(deal.commission_amount) AS `total_commission` ,deal.id AS `dealID` FROM  `deal` LEFT JOIN `deal_accounts_calc` ON deal_accounts_calc.dealID = deal.id WHERE deal.id <> '' ".$branch_query." " . $query_hub_3 . " ";
            
            $deal_row_footer = $dbase->queryto_fetch_api($qqq);

            $listing_footer_overall_ = $dbase->queryto_fetch_api("SELECT SUM(expenses.amount) AS `amount` FROM `expenses` WHERE  YEAR(expenses.dated)='$fy' AND expenses.expense_type='listing' ");
            $listing_footer_overall = $listing_footer_overall_['amount'];

            $total_array = array('total_addit'=>$total_addit_2,'total_deals' => $total_deals, 'total_value' => $total_value, 'total_commission' => $total_commission, 'external_share' => $external_share, 'gross_commission' => $gross_commission, 'total_main_agent_comm' => $total_main_agent_comm, 'total_main_agent_gross' => $total_main_agent_gross,  'total_net_indus' => $total_net_indus, 'monthly_avg_total' => $monthly_avg_total, 'monthly_avg_net_total' => $monthly_avg_net_total, 'total_other_agent_gross' => $total_other_agent_gross, 'total_overall_net_contribution' => $total_overall_net_contribution, 'total_overall_gross_contribution' => $total_overall_gross_contribution, 'listing_cost_overall' => $listing_footer_overall, 'listing_cost_table' => $listing_cost_table);

            $column_pref = '';
            $expl_column = '';

            $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='report' AND `setting_type`='column' ");
            if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
                $expl_column = array_filter(explode(',', $column_pref['setting_value']));
            }


            $response = array('users_list' => array_filter($users_list), 'overall_footer' => $deal_row_footer, 'whole_array' => array_filter($whole_array), 'status' => 'success', 'footer' => $total_array, 'columns' => $expl_column, 'under_dogs' => array_filter($waste_fellows));
        }
    }
}
echo json_encode($response);
