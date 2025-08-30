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
$current_year = date("Y");
$sort = " DESC ";
$sort_by = " att.id";

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.id FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $id = $api_row['id'];

        $user_data = $dbase->queryto_fetch_api("SELECT user.biometric_id,user.phone,_country.nicename ,user.created_date,user_login.id AS `loginID` ,user.profile_completion,user.position,user.reporting_manager,user.salary,user.branch,user.join_date,user.date_of_birth,user.gender,user.country,user.address,user.emp_id,user_login.username,user.first_name,user.last_name,user.dp,user.color,user.userID,user.job,user.email,user.rank,user.id FROM `user` LEFT JOIN `user_login` ON user.userID = user_login.userID LEFT JOIN `_country` ON _country.iso =user.country WHERE user.userID = '$cUser' ");

        $bank_accounts = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='internal_user' ");

        $access_log = $dbase->queryToWhile_2("SELECT  `ip`, `os`, `type`, `browser`, `status`, `dated` FROM `user_access_log` WHERE `userID`='$cUser' ");

        $leave_loop = $dbase->queryToWhile_2("SELECT  `title` ,`slug`,`max` FROM `leave_types` WHERE `status`='0'  ");
        
        $biometric_id= $user_data['biometric_id'];
          $items = $dbase->queryToWhile_2("SELECT 
        att.employee_id,
        user.branch,user.job,user.dp,
        DATE(att.dated) AS `dated`,
        MIN(att.check_in) AS `first_punch`,
        MAX(att.check_in) AS `last_punch`,
        CONCAT(user.first_name, ' ', user.last_name) AS `fullname`
    FROM `att`
    LEFT JOIN `user` ON user.biometric_id = att.employee_id
    WHERE att.id<>'' AND att.employee_id = '$biometric_id'   
    GROUP BY att.employee_id, DATE(att.dated), user.branch, user.first_name, user.last_name
    ORDER BY $sort_by $sort
    LIMIT 10");
        
        $temp_array = [];
        $leave_whole = [];
        foreach (array_filter($leave_loop) as $leave_key => $leave_val) {

            $l_type = $leave_val['slug'];

            $requests = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE `requested_by`='$cUser' AND YEAR(`from_date`)='$current_year' AND `leave_type`='$l_type' AND `status`='APPROVED' ");
            $balance = $leave_val['max'] - $requests['count'];
            $temp_array = array('title' => $leave_val['title'], 'slug' => $leave_val['slug'], 'max' => $leave_val['max'], 'used' => $requests['count'], 'balance' => $balance);
            array_push($leave_whole, $temp_array);
        }


        $response = array('attendance'=>array_filter($items),'leave_array' => array_filter($leave_whole), 'user_data' => $user_data, 'status' => 'success', 'bank' => array_filter($bank_accounts), 'access_log' => array_filter($access_log));
    }
}





echo json_encode($response);
