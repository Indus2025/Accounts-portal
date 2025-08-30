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


                $deal_data = $dbase->queryto_fetch_api("SELECT deal.purchase_price,deal.commission_percentage,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` WHERE deal.id = '$id' ");

                $external_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `user_type`, `userID`, `percentage`,`share_amount`,`VAT`,VAT_amount ,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_external_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $total_ext_vat = 0;
                $total_ext_amount = 0;
                $total_ext_percentage = 0;
                $whole_array = [];
                foreach (array_filter($external_share) as $e_share_key => $e_share_value) {
                    $user_id = $e_share_value['userID'];
                    $user_type = $e_share_value['user_type'];

                    $user_name = '';
                    if ($user_id != '') {
                        if ($e_share_value['user_type'] == 'agent' or $e_share_value['user_type'] == 'referral') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `external_user` WHERE `id` ='$user_id' AND `type`='$user_type' ");
                            $user_name = $user_details['name'];
                        } elseif ($e_share_value['user_type'] == 'customer') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `customer` WHERE `id` ='$user_id' ");
                            $user_name = isset($user_details['name']) ? $user_details['name'] : '';
                        }
                    }

                    $temp_array = array('user_name' => $user_name, 'percentage' => $e_share_value['percentage'], 'VAT' => $e_share_value['VAT'], 'dealID' =>
                    $e_share_value['dealID'], 'user_type' => $e_share_value['user_type'], 'share_amount' => $e_share_value['share_amount'], 'vat_amount' => $e_share_value['VAT_amount'], 'userID' => $e_share_value['userID'], 'id' => $e_share_value['id']);
                    array_push($whole_array, $temp_array);

                    $total_ext_vat = $total_ext_vat + $e_share_value['VAT_amount'];
                    $total_ext_amount = $total_ext_amount + $e_share_value['share_amount'];
                    $total_ext_percentage = $total_ext_percentage + $e_share_value['percentage'];
                }


                $internal_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`,`final_agent_amount`, `amount_A`, `percentage_A_I`, `amount_I`, `created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_internal_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $other_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `purpose`, `amount`,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $whole_array_internal = [];
                $net_indus_commission = 0;
                foreach (array_filter($internal_share) as $i_share_key => $i_share_value) {

                    $int_temp_array = array('percentage_A_I' => $i_share_value['percentage_A_I'], 'percentage_A_A' => $i_share_value['percentage_A_A'], 'dealID' => $i_share_value['dealID'], 'agent' => $i_share_value['agentID'], 'id' => $i_share_value['id'], 'amount_A' => $i_share_value['amount_A'], 'amount_I' => $i_share_value['amount_I']);
                    $net_indus_commission = $net_indus_commission + $i_share_value['amount_I'];
                    array_push($whole_array_internal, $int_temp_array);
                }

                $internal_other_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                if ($internal_other_expense_sum['sum'] > 0) {
                    $net_indus_commission = $net_indus_commission - $internal_other_expense_sum['sum'];
                }



                $indus_profit = $net_indus_commission;
                $additional_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `additional_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                if ($additional_expense_sum['sum'] > 0) {
                    $indus_profit = $net_indus_commission - $additional_expense_sum['sum'];
                }

                $final_indus_profit = $indus_profit;
                $manager_commission = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `deal_manager_fee` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $manager_commission_loop = $dbase->queryToWhile_2("SELECT deal_manager_fee.id,deal_manager_fee.amount,user.first_name  FROM `deal_manager_fee` LEFT JOIN `user` ON user.userID = deal_manager_fee.manager WHERE deal_manager_fee.dealID='$id' ORDER BY deal_manager_fee.id DESC ");
                if ($manager_commission['sum'] > 0) {
                    $final_indus_profit = $indus_profit - $manager_commission['sum'];
                }


                $response = array('CU' => $api_row, 'internal_other_expense' => $internal_other_expense_sum['sum'], 'manager_fee_loop' => array_filter($manager_commission_loop), 'manager_commission' => $manager_commission['sum'], 'final_indus_profit' => $final_indus_profit, 'additional_expenses' => $additional_expense_sum['sum'], 'indus_profit' => $indus_profit, 'net_indus_commission' => $net_indus_commission, 'gross_commission' => $deal_data['gross_commission'], 'data' => $deal_data, 'internal_share' => $whole_array_internal, 'external_share' => $whole_array, 'total_ext_amount' => $total_ext_amount, 'total_ext_vat' => $total_ext_vat, 'total_ext_percentage' => $total_ext_percentage, 'other_loop' => array_filter($other_loop), 'other_sum' => $other_sum['sum'], 'status' => 'success');
            }
        }
    }
}

echo json_encode($response);
