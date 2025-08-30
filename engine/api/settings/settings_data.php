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


                if ($mode == 'get_param_data') {
                    if (isset($send->param)) {
                        $param = mysqli_real_escape_string($tcon, $send->param);
                        if ($param != '') {
                            $list = $dbase->queryToWhile_2("SELECT `id`, `title`, `type`, `score`, `slug` FROM `_parameters` WHERE `type`='$param' ");
                            $options = $dbase->queryToWhile_2("SELECT `title`,`field_name` AS `slug`  FROM `_parameter_source` WHERE `parameter_type`='$param' ");
                            $response = array('status' => 'success', 'list' => array_filter($list), 'options' => array_filter($options));
                        }
                    }
                }


                if ($mode == 'automations') {
                    $automation_cron =  $dbase->queryToWhile_2("SELECT `email_to`,`last_run`,`note`,`status`,`task` FROM `automations`  ");

                    
                    $list = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `fullname`,user.userID,user.automation,user.id,user.job  FROM `user` WHERE `status`<>'DEA' ORDER BY `first_name` ASC ");
                    $response = array('status' => 'success', 'list' => array_filter($list), 'cron' => array_filter($automation_cron));
                }

                if ($mode == 'table_column') {
                    $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE  `module`='portal_deal' AND `setting_type`='column' ");
                    $expl_column = '';
                    if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
                        $expl_column = array_filter(explode(',', $column_pref['setting_value']));
                    }
                    $response = array('status' => 'success', 'column' => $expl_column);
                }
                if ($mode == 'save_portal_deal_column') {

                    $setting_value_constrct = '';
                    if (isset($send->value) && isset($send->module)) {
                        $value = json_decode($send->value);
                        $module = mysqli_real_escape_string($tcon, $send->module);
                        foreach (array_filter($value) as $key => $value_each) {
                            $setting_value = mysqli_real_escape_string($tcon, $value_each);
                            $setting_value_constrct .= $setting_value . ',';
                        }
                        $setting_value_constrct = trim($setting_value_constrct);
                        $dbase->execute("DELETE FROM `setting_preference` WHERE  `setting_type`='column' AND `module`='$module' ");
                        $dbase->execute("INSERT INTO `setting_preference`( `userID`, `setting_type`, `module`, `created_date`, `created_by`, `setting_value`) VALUES ('$cUser','column','$module','$full_date','','$setting_value_constrct')");
                        $response = array('status' => 'success', 'message' => 'Table column has been updated');
                    }


                    $response = array('status' => 'success');
                }

                if ($mode == 'update_automation_status') {
                    if (isset($send->id) and isset($send->status)) {
                        $status = mysqli_real_escape_string($tcon, $send->status);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        if ($id != '' and $status != '') {
                            $dbase->execute("UPDATE `user` SET `automation`='$status' WHERE `id`='$id' ");
                            $list = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `fullname`,user.userID,user.automation,user.id,user.job  FROM `user` WHERE `status`<>'DEA' ORDER BY `first_name` ASC ");
                            $response = array('status' => 'success', 'list' => array_filter($list));
                        }
                    }
                }





                if ($mode == 'save_parameter') {
                    if (isset($send->param) and isset($send->loop)) {
                        $param = mysqli_real_escape_string($tcon, $send->param);
                        $loop = json_decode($send->loop);
                        if ($param != '') {

                            $dbase->execute("DELETE FROM `_parameters` WHERE `type`='$param'  ");
                            foreach (array_filter($loop) as $key => $value) {

                                $title = mysqli_real_escape_string($tcon, $value->title);
                                $score = mysqli_real_escape_string($tcon, $value->score);

                                $check = $dbase->queryto_fetch_api("SELECT `field_name` FROM `_parameter_source` WHERE `parameter_type`='$param' AND `title` = '$title' ");
                                if (isset($check['field_name'])) {
                                    $slug = $check['field_name'];

                                    $dbase->execute("INSERT INTO `_parameters` ( `title`, `type`, `score`, `slug`,`created_date`,`created_by`) VALUES ('$title','$param','$score','$slug','$full_date','$cUser') ");
                                }
                            }

                            $response = array('status' => 'success');
                        }
                    }
                }
            }
        }
    }
}
echo json_encode($response);
