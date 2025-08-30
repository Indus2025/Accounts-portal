<?php
include "../../db/dBase.php";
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
            $filter = json_decode($data->send);

            if (isset($filter->id)) {
                $id = mysqli_real_escape_string($tcon, $filter->id);


                $internal_share = $dbase->queryToWhile_2("SELECT `comment`,`incentive`,`agent_commission`,`final_agent_amount` ,`id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`, `created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_internal_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $deal_data = $dbase->queryto_fetch_api("SELECT `purchase_price`,`commission_amount`,`gross_commission`,MONTH(`deal_date`) AS `month`,YEAR(`deal_date`) AS `year` FROM `deal` WHERE `id`='$id' ");
                $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $external_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$id'  ");
                $external_share_sum = $external_share_sum_query['sum_amount'];
                // + $external_share_sum_query['sum_vat'];

                $whole_array_internal = [];
                $net_indus_commission = 0;


                foreach (array_filter($internal_share) as $i_share_key => $i_share_value) {

                    $agentID = $i_share_value['agentID'];
                    $agent_details = $dbase->queryto_fetch_api("SELECT `dp`,CONCAT(`first_name`,' ',`last_name`) AS `name`,`id`,`userID`,`join_date`,`pay_type` FROM `user` WHERE `userID` ='$agentID' ");

                    $agent_commission_amount = $dbase->decodePercentage($i_share_value['agent_commission'], $i_share_value['amount_A']);
                    $incentive_amount = $dbase->decodePercentage($i_share_value['incentive'], $i_share_value['amount_A']);

                    $int_temp_array = array('agent_commission_amount' => $agent_commission_amount, 'incentive_amount' => $incentive_amount,'comment' => $i_share_value['comment'] ,'incentive' => $i_share_value['incentive'], 'agent_commission' => $i_share_value['agent_commission'], 'dp' => $agent_details['dp'], 'user_name' => $agent_details['name'], 'final_agent_amount' => $i_share_value['final_agent_amount'], 'percentage_A_I' => $i_share_value['percentage_A_I'], 'percentage_A_A' => $i_share_value['percentage_A_A'], 'dealID' => $i_share_value['dealID'], 'agent' => $i_share_value['agentID'], 'id' => $i_share_value['id'], 'amount_A' => $i_share_value['amount_A'], 'amount_I' => $i_share_value['amount_I']);
                    $net_indus_commission = $net_indus_commission + $i_share_value['amount_I'];
                    array_push($whole_array_internal, $int_temp_array);
                }
            }
            $response = array('status' => 'success', 'CU' => $api_row, 'list' => $whole_array_internal, 'deal_data' => $deal_data, 'other_expenses' => $other_sum['sum'], 'total_ext_amount' => $external_share_sum);
        }
    }
}

echo json_encode($response);
