<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


$out_st = 'NO';
$out_token = '';

// user Details
$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();
$api_key=uniqid();
$out_name='';


$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$data = json_decode(file_get_contents("php://input"));


    if (isset($data->send)) {
        $send = json_decode($data->send);
        if (isset($send->extAppID)) {

            $extAppID = mysqli_real_escape_string($tcon, $send->extAppID);
            $user_data = $dbase->queryto_fetch_api("SELECT user.type,user_login.username,user_login.password,user.userID FROM `user` LEFT JOIN `user_login` ON user.userID = user_login.userID WHERE user.userID='$extAppID' AND user.status<>'DEA' AND ( user.type='AC' OR user.type='AD' ) ");
        

                $username = mysqli_real_escape_string($tcon, $user_data['username']);
                $password = mysqli_real_escape_string($tcon, $user_data['password']);

                $check_user_n = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE `username`='$username' AND `status`=0 ");
                if ($check_user_n == 1) {

                    $check_u = $dbase->queryto_fetch_api("SELECT `id` FROM `user_login` WHERE `username`='$username' AND `status`=0 ");
                    $ufound = $check_u['id'];


                    $check_pass_n = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE  `id`='$ufound' AND `password`='$password'  ");
                    if ($check_pass_n == 1) {
                        $check_p = $dbase->queryto_fetch_api("SELECT user.id,user.userID,CONCAT(user.first_name,' ',user.last_name) AS `name` ,user.dp,user.email FROM `user` LEFT JOIN `user_login` ON user_login.userID = user.userID WHERE user_login.id='$ufound' AND user_login.password ='$password' ");
                        $userID = $check_p['userID'];
                        if ($userID != '') {

                            $token_repeat_n = $dbase->CountQuery("SELECT  `id` FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");

                            $out_st = 'YES';
                            $out_token = $api_key;
                            $out_name = $check_p['name'];;
                            $out_msg = 'Hi ' . $out_name . ', welcome back. ';

                            $api_key_in = md5($api_key);
                            
                            if ($token_repeat_n > 0) {
                                $dbase->execute("DELETE FROM `user_access_log` WHERE ( `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ) OR `userID`='' ");
                            }
                            if (isset($userID) AND $userID != '') {
                            $dbase->execute("INSERT INTO `user_access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`,`type`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser','') ");
                            }
                                
                            } else {
                            $out_msg = 'Access denied, something went wrong';
                        }
                    } else {
                        $out_msg = 'Access denied, wrong password';
                    }
                } else {
                    $out_msg = 'Access denied, not authorized';
                }
            }
        }
    


$out = array('status' => $out_st, 'token' => $out_token, 'name' => $out_name,'repeat'=>$token_repeat_n,'userID'=>$userID);
echo json_encode(array_filter($out));
