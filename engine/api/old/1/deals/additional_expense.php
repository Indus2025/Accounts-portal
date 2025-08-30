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
                $additional_expense_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `purpose`, `amount`,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `additional_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $additional_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `additional_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $external_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$id'  ");
                $external_share_sum = $external_share_sum_query['sum_amount'];

                $internal_share = $dbase->queryto_fetch_api("SELECT SUM(`amount_I`) AS `sum`  FROM `deal_internal_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $net_indus_commission = $internal_share['sum'];




                $response = array(
                    'CU' => $api_row,
                    'status' => 'success',
                    'net_indus_commission'=>$net_indus_commission,
                    'deal_data' => $deal_data,
                    'list' => array_filter($additional_expense_loop),
                    'additional_expense_sum' => $additional_expense_sum['sum'],
                    'total_ext_amount' => $external_share_sum
                );
            }
        }
    }
}

echo json_encode($response);
