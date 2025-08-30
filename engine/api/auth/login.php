<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
$dated = date("Y-m-d H:i");

$out_st = 'false';
$out_token = '';
$out_name = '';
$out_msg = 'Access denied';
$out_DP = '';
$permission_set = [];

// user Details
$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();

$data = json_decode(file_get_contents("php://input"));

$username = $data->username;
$password = md5($data->password);
$api_key = uniqid();


if ( $username != '' and $password != '') {
    // if($thisip=='5.195.119.252'){
    $check_user_n = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE `username`='$username' AND `status`=0   ");
    if ($check_user_n == 1) {

        $check_u = $dbase->queryto_fetch_api("SELECT `id`,`userID` FROM `user_login` WHERE `username`='$username' AND `status`=0 AND `is_admin`='1'  ");
        $ufound = $check_u['id'];

        $check_pass_n = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE  `id`='$ufound' AND `password`='$password'  ");
        if ($check_pass_n == 1) {
            $check_p = $dbase->queryto_fetch_api("SELECT user.userID,user_login.userID,user.first_name,user.last_name,user.dp,user.id FROM `user_login` LEFT JOIN `user` ON user.userID = user_login.userID WHERE user_login.id='$ufound' ");
            $userID = $check_p['userID'];
            $uid = $check_p['id'];
            if ($userID != '') {

                $token_repeat_n = $dbase->CountQuery("SELECT  `id` FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");

                $api_key_in = md5($api_key);
                if ($token_repeat_n != 0) {
                    $dbase->execute("DELETE FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                }
                $dbase->execute("INSERT INTO `user_access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`)VALUES('$userID','$api_key_in','$dated','$thisip','$os','$browser') ");

                $permission_set = $dbase->queryto_fetch_api("SELECT `request_write`,`request_read`,`attendance_write`,`attendance_read`,`task_read`, `task_write`,`transaction_read`, `transaction_write`, `invoice_read`, `invoice_write`, `voucher_read`, `voucher_write`, `customer_read`, `customer_write`, `employee_read`, `employee_write`, `file_read`, `file_write`, `lms_read`, `lms_write`, `report` FROM `permission_set` WHERE userID='$uid' ");

                $out_st = 'true';
                $out_token = $api_key;
                $out_msg = 'Hi ' . $check_p['first_name'] . ', welcome back. ';
                $out_name = $check_p['first_name'] . ' ' . $check_p['last_name'];
                $out_DP = $check_p['dp'];
            } else {
                $out_msg = 'Access denied, something went wrong';
            }
        } else {
            $out_msg = 'Access denied, wrong password';
        }
    } else {
        $out_msg = 'Access denied, not authorized';
    }
} else {
    $out_msg = 'Access denied, invalid attempt';
}
// }

$out = array('status' => $out_st, 'msg' => $out_msg, 'token' => $out_token, 'name' => $out_name, 'dp' => $out_DP, 'permission_set' => $permission_set);
echo json_encode(array_filter($out));
