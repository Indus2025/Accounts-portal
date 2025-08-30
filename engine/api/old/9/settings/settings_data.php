<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.first_name,user.last_name,user.dp FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;


                if ($mode == 'get_backup_data') {

                    $deal = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` ");
                    $internal_share = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` ");
                    $external_share = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_external_share` ");
                    $internal_expense = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `internal_expenses` ");
                    $additional_expense = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `additional_expenses` ");
                    $other_expenses = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `other_expenses` ");
                    $payment_voucher = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `payment_voucher` ");
                    $reciept_voucher = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `reciept_voucher` ");
                    $invoice = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoices` ");
                    $customer = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` ");
                    $user = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` ");
                    $agent = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `agent` ");
                    $emp_bank_details = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `bank_details` WHERE `user_type`='internal_user' ");
                    $cus_bank_details = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `bank_details` WHERE `user_type`='customer' ");
                    $cash_request = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cash_request`  ");
                    $leave_request = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request`  ");

                    $attachments = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `attachments`  ");

                    $deal_total = $deal['count'] + $internal_share['count'] + $additional_expense['count'] + $external_share['count'] + $internal_expense['count'] + $other_expenses['count'] + $payment_voucher['count'] + $reciept_voucher['count'] + $invoice['count'];
                    $customer_total = $cus_bank_details['count'] + $customer['count'];

                    $employee_total = $user['count'] + $emp_bank_details['count'] + $agent['count'] + $cash_request['count'] + $leave_request['count'];

                    $total = $deal['count'] + $internal_share['count'] + $external_share['count'] + $additional_expense['count'] + $internal_expense['count'] + $other_expenses['count'] + $payment_voucher['count'] + $reciept_voucher['count'] + $invoice['count'] + $customer['count'] + $user['count'] + $emp_bank_details['count'] + $cus_bank_details['count'] + $agent['count'] + $cash_request['count'] + $leave_request['count'] + $attachments['count'];


                    $response = array('status' => 'success', 'total' => $total, 'deal_total' => $deal_total, 'customer_total' => $customer_total, 'employee_total' => $employee_total, 'attachments_total' => $attachments['count'], 'invoice_total' => $invoice['count']);
                }



                


            }
        }
    }
}
echo json_encode($response);
