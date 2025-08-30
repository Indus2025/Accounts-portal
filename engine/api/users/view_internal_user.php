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
$current_year = date("Y");

// error_reporting(E_ALL);
// ini_set('display_errors', 1);


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->id) and isset($send->mode)) {
                $id = mysqli_real_escape_string($tcon, $send->id);
                $mode = mysqli_real_escape_string($tcon, $send->mode);
                if ($id != '') {


                    $doc_loop = $dbase->queryToWhile_2("SELECT attachments.created_date,attachments.doc_name,attachments.file_format,attachments.id AS `docID` ,attachments.doc_type,attachments.doc_number,attachments.doc_issued_date,attachments.doc_expiry_date,attachments.doc_issued_authority,attachments.doc_issued_country,attachments.note,attachments.file_1,attachments.verified_date,attachments.verified_by,user.dp,user.first_name  FROM `attachments` LEFT JOIN `user` ON user.userID = attachments.created_by  WHERE attachments.refID ='$id' AND attachments.doc_type<>'' AND attachments.doc_for = 'internal_user' ");

                    $expired_docs = $dbase->queryToWhile_2("SELECT attachments.doc_name,attachments.file_format,attachments.id AS `docID` ,attachments.doc_type,attachments.doc_number,attachments.doc_issued_date,DATE(attachments.doc_expiry_date) AS `expiry_date` ,attachments.doc_issued_authority,attachments.doc_issued_country,attachments.note,attachments.file_1,attachments.verified_date FROM `attachments` WHERE attachments.doc_expiry_date <> '' AND attachments.refID ='$id' AND attachments.doc_type<>'' AND DATE(attachments.doc_expiry_date) < '$current_date' AND attachments.doc_for = 'internal_user'  ");

                    $emirates_id_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`doc_expiry_date` AS `expiry`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='emiratesid' AND `file_1`<>'' AND `doc_for` = 'internal_user'  ");
                    $passport_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`doc_expiry_date` AS `expiry`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='passport' AND `file_1`<>'' AND `doc_for` = 'internal_user'  ");

                    $passport_validity = 'NOTFOUND';
                    if (isset($passport_status['expiry']) AND $emirates_id_status['expiry'] != 'Invalid date' ) {
                        // $passport_validity = $dbase->compareDate($passport_status['expiry'], $current_date);
                    }
                    $id_validity = 'NOTFOUND';
                    if (isset($emirates_id_status['expiry']) AND $emirates_id_status['expiry'] != 'Invalid date' ) {
                        // $id_validity = $dbase->compareDate($emirates_id_status['expiry'], $current_date);
                    }

                    $alert_array = [];
                    if ($id_validity == 'EXPIRED') {
                        array_push($alert_array, array('mode' => 'expired', 'type' => 'id', 'message' => 'Upload ID for the user is expired, please upload a new ID'));
                    }
                    if ($id_validity == 'NOTFOUND') {
                        array_push($alert_array, array('mode' => 'not_found', 'type' => 'id', 'message' => 'ID is not uploded, please upload'));
                    }
                    if ($passport_validity == 'EXPIRED') {
                        array_push($alert_array, array('mode' => 'expired', 'type' => 'passport', 'message' => 'Upload Passport for the user is expired, please upload a new Passport'));
                    }
                    if ($passport_validity == 'NOTFOUND') {
                        array_push($alert_array, array('mode' => 'not_found', 'type' => 'passport', 'message' => 'Passport is not uploded, please upload'));
                    }

                    $bank_details = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='internal_user' ");

                    $user_data = $dbase->queryto_fetch_api("SELECT user.department,user.multiple_factor,user.is_login,user.pay_type,user.emp_id,agent.advance_commission,user.reporting_manager,user.position,agent.commission_percentage ,user.join_date,user.branch,user.salary,agent.brn,user.id,user.userID,user.rank,user.first_name,user.last_name,user.phone,user.email,user.address,user.country,user.gender,user.date_of_birth,user.job,user.biometric_id,user.color,user.dp,user.modified_by,user.modified_date,user.created_by,user.created_date,user.status FROM `user` LEFT JOIN `agent` ON agent.userID = user.id LEFT JOIN `_country` ON _country.iso = user.country WHERE user.id='$id' ");

                    $userID = $user_data['userID'];
                    
                    $created_by=$user_data['created_by'];
                    $modified_by=$user_data['modified_by'];

                    $nationality = $user_data['country'];
                    $nationality_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
                    $items = [];
                    if ($mode == '4') {

                        $items = $dbase->queryToWhile_2("SELECT deal_internal_share.id AS `shareID` , deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I ,deal.id, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name`, deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, DATE(deal.created_date) AS `created_date`, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal_internal_share`  LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  WHERE deal_internal_share.agentID='$userID' ORDER BY deal.id DESC LIMIT 20 ");
                    }
                    $whole_array = [];
                    foreach (array_filter($items) as $item_key => $item_val) {
                        $first_party = $item_val['first_party'];
                        $second_party = $item_val['second_party'];
                        $first_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$first_party' ");
                        $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$second_party' ");
                        $temp_array = array('first_party_name' => $first_party_query['name'], 'second_party_name' => $second_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1']);
                        array_push($whole_array, $temp_array);
                    }

                    $leave_loop = $dbase->queryToWhile_2("SELECT  `title` ,`slug`,`max` FROM `leave_types` WHERE `status`='0'  ");
                    $temp_array = [];
                    $leave_whole = [];
                    foreach (array_filter($leave_loop) as $leave_key => $leave_val) {

                        $l_type = $leave_val['slug'];

                        $requests = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE `requested_by`='$userID' AND YEAR(`from_date`)='$current_year' AND `leave_type`='$l_type' AND `status`='APPROVED' ");
                        $balance = $leave_val['max'] - $requests['count'];
                        $temp_array = array('title' => $leave_val['title'], 'slug' => $leave_val['slug'], 'max' => $leave_val['max'], 'used' => $requests['count'], 'balance' => $balance);
                        array_push($leave_whole, $temp_array);
                    }

                    $permission_set = $dbase->queryto_fetch_api("SELECT `settings`,`request_write`,`request_read`,`attendance_write`,`attendance_read`,`task_read`, `task_write`,`transaction_read`, `transaction_write`, `invoice_read`, `invoice_write`, `voucher_read`, `voucher_write`, `customer_read`, `customer_write`, `employee_read`, `employee_write`, `file_read`, `file_write`, `lms_read`, `lms_write`, `report` FROM `permission_set` WHERE userID='$id' ");

                    $expenses = $dbase->queryToWhile_2("SELECT `id`, `purpose`, `comment`, `userID`, DATE(`dated`) AS `dated` , `amount`, `created_date`, `created_by`, `type` FROM `expenses` WHERE expenses.userID='$userID' ");

                    $total_expenses = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `total` FROM `expenses` WHERE expenses.userID='$userID'  ");
                    
                     $created_by_data = $dbase->queryto_fetch_api("SELECT user.dp,CONCAT(user.first_name,' ',user.last_name) AS `fullname` FROM `user` WHERE `userID`='$created_by' ");
                     $modified_by_data = $dbase->queryto_fetch_api("SELECT user.dp,CONCAT(user.first_name,' ',user.last_name) AS `fullname` FROM `user` WHERE `userID`='$modified_by' ");

                    $response = array(
                        'created_by_data'=>$created_by_data,
                'modified_by_data'=>$modified_by_data,
                        'total_expenses' => $total_expenses['total'],
                        'expenses' => array_filter($expenses),
                        'permission' => $permission_set,
                        'leave_array' => array_filter($leave_whole),
                        'data' => $user_data,
                        'expired_docs' => array_filter($expired_docs),
                        'deals' => array_filter($whole_array),
                        'docs' => array_filter($doc_loop),
                        'alerts_array' => array_filter($alert_array),
                        'nationality_data' => $nationality_data,
                        'bank' => array_filter($bank_details),
                        'passport_validity' => array('validity' => $passport_validity, 'expiry' => $passport_status['expiry']),
                        'id_validity' => array('validity' => $id_validity, 'expiry' => $emirates_id_status['expiry']),
                        'status' => 'success'

                    );
                }
            }
        }
    }
}
echo json_encode($response);
