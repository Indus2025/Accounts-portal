<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "../LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'FAIL');

$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();

$data = json_decode(file_get_contents("php://input"));

$username = $data->username;
$password = md5($data->password);
$api_key = uniqid();


if ( $username != '' and $password != '') {
    
        $check_u = $dbase->queryto_fetch_api("SELECT `id`,`userID` FROM `user_login` WHERE `username`='$username' AND `status`=0 ");
        $ufound = $check_u['id'];

        $check_pass_n = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE  `id`='$ufound' AND `password`='$password'  ");
        if ($check_pass_n == 1) {
    
    
            $check_p = $dbase->queryto_fetch_api("SELECT user.userID,user_login.userID,user.first_name,user.last_name,user.dp,user.id FROM `user_login` LEFT JOIN `user` ON user.userID = user_login.userID WHERE user_login.id='$ufound' ");
            $userID = $check_p['userID'];
            $uid = $check_p['id'];
            if ($userID != '') {
                $token_repeat_n = $dbase->CountQuery("SELECT  `id` FROM `user_main_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");

                $api_key_in = md5($api_key);
                if ($token_repeat_n != 0) {
                    $dbase->execute("DELETE FROM `user_main_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                }
                $dbase->execute("INSERT INTO `user_main_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser') ");

                $out_st = 'true';
                $out_token = $api_key;
                $out_msg = 'Hi ' . $check_p['first_name'] . ', welcome back. ';
                $out_name = $check_p['first_name'] . ' ' . $check_p['last_name'];
                $out_DP = $check_p['dp'];
                
                $response = array( 'status'=>$out_st ,'token'=>$out_token, 'name' => $out_name,'dp'=>$out_DP);   
                
                
            } else {
                $out_msg = 'Access denied, something went wrong';
            }
        } else {
            $out_msg = 'Access denied, wrong password';
        }
    } else {
        $out_msg = 'Access denied, not authorized';
    }
      


echo json_encode(array_filter($response));
