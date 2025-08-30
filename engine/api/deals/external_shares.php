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



                $deal_data = $dbase->queryto_fetch_api("SELECT `purchase_price`,`commission_amount`,`gross_commission` FROM `deal` WHERE `id`='$id' ");
                $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $external_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$id'  ");
                $external_share_sum = $external_share_sum_query['sum_amount'];
                // + $external_share_sum_query['sum_vat'];


                $external_share = $dbase->queryToWhile_2("SELECT `comment`,`id`, `dealID`, `user_type`, `userID`, `percentage`,`share_amount`,`VAT`,VAT_amount ,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_external_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $whole_array = [];
                $total_ext_vat = 0;
                $total_ext_amount = 0;
                $total_ext_percentage = 0;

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

                    $temp_array = array('user_name' => $user_name, 'comment' => $e_share_value['comment'],'percentage' => $e_share_value['percentage'], 'VAT' => $e_share_value['VAT'], 'dealID' =>
                    $e_share_value['dealID'], 'user_type' => $e_share_value['user_type'], 'share_amount' => $e_share_value['share_amount'], 'vat_amount' => $e_share_value['VAT_amount'], 'userID' => $e_share_value['userID'], 'id' => $e_share_value['id']);
                    array_push($whole_array, $temp_array);

                    $total_ext_vat = $total_ext_vat + $e_share_value['VAT_amount'];
                    $total_ext_amount = $total_ext_amount + $e_share_value['share_amount'];
                    $total_ext_percentage = $total_ext_percentage + $e_share_value['percentage'];
                }



                $response = array('status' => 'success', 'list' => $whole_array, 'deal_data' => $deal_data, 'other_expenses' => $other_sum['sum'], 'total_ext_amount' => $external_share_sum, 'total_ext_percentage' => $total_ext_percentage, 'total_ext_vat' => $total_ext_vat,'CU'=>$api_row);
            }
        }
    }
}

echo json_encode($response);
