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

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");
$current_year = date("Y");

$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_main_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.type FROM `user_main_log` LEFT JOIN `user` ON user.userID = user_main_log.userID WHERE user_main_log.token='$key' ");

        $cUser = $api_row['userID'];
        
        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->mode)) {
                
                if($filter->mode=='set_access'){
            
                if (isset($filter->type)) {
            
                if ($filter->type == 'lms_admin') {
                    
                    if($filter->masterID){
                    
                    $masterID = mysqli_real_escape_string($mcon,$filter->masterID);
                    $lms_user = $mbase->queryto_fetch_api("SELECT user.id,user.userID FROM `user` WHERE user.masterEmpID = '$masterID' ");
                    $userID = $lms_user['userID'];
                    
                    $api_key = uniqid();
                    $api_key_in = md5($api_key);
                    
                    $token_repeat_n = $mbase->CountQuery("SELECT  `id` FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='AD' ");
                    
                    if ($token_repeat_n != 0) {
                    $mbase->execute("DELETE FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='AD' ");
                    }
                    $mbase->execute("INSERT INTO `access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`,`type`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser','AD') ");
                    $out_token=$api_key;
                    
                    
                    $response = array('status' => 'success','token' => $out_token);
                    
                        
                    }
                }
                
                if ($filter->type == 'agent') {
                    
                    if($filter->masterID){
                    
                    $masterID = mysqli_real_escape_string($mcon,$filter->masterID);
                    $lms_user = $mbase->queryto_fetch_api("SELECT user.id,user.userID FROM `user` WHERE user.masterEmpID = '$masterID' AND user.type='AG' ");
                    $userID = $lms_user['userID'];
                    
                    $api_key = uniqid();
                    $api_key_in = md5($api_key);
                    
                    $token_repeat_n = $mbase->CountQuery("SELECT  `id` FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='AG' ");
                    
                    if ($token_repeat_n != 0) {
                    $mbase->execute("DELETE FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='AG' ");
                    }
                    $mbase->execute("INSERT INTO `access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`,`type`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser','AG') ");
                    $out_token=$api_key;
                    
                    
                    $response = array('status' => 'success','token' => $out_token);
                    
                        
                    }
                }
                
                if ($filter->type == 'portal') {
                    
                    if($filter->masterID){
                    
                    $masterID = mysqli_real_escape_string($tcon,$filter->masterID);
                    $portal_user = $dbase->queryto_fetch_api("SELECT user.id,user.userID FROM `user` WHERE user.userID = '$masterID' ");
                    $userID = $portal_user['userID'];
                    
                    $api_key = uniqid();
                    $api_key_in = md5($api_key);
                    
                    $token_repeat_n = $dbase->CountQuery("SELECT `id` FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                    
                    if ($token_repeat_n != 0) {
                    $dbase->execute("DELETE FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                    }
                    $dbase->execute("INSERT INTO `user_access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser') ");
                    $out_token=$api_key;
                    
                    
                    $response = array('status' => 'success','token' => $out_token);
                    
                        
                    }
                }
                
                
                if ($filter->type == 'accounts') {
                    
                    if($filter->masterID){
                    
                    $masterID = mysqli_real_escape_string($tcon,$filter->masterID);
                    $acc_user = $dbase->queryto_fetch_api("SELECT user.id,user.userID FROM `user` WHERE user.userID = '$masterID' AND ( user.type='AC' OR user.type='AD' )  ");
                    $userID = $acc_user['userID'];
                    
                    $api_key = uniqid();
                    $api_key_in = md5($api_key);
                    
                    $token_repeat_n = $dbase->CountQuery("SELECT `id` FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                    
                    if ($token_repeat_n != 0) {
                    $dbase->execute("DELETE FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' ");
                    }
                    $dbase->execute("INSERT INTO `user_access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser') ");
                    $out_token=$api_key;
                    
                    
                    $response = array('status' => 'success','token' => $out_token);
                    
                        
                    }
                }
                
                 if ($filter->type == 'telecaller') {
                    
                    if($filter->masterID){
                    
                    $masterID = mysqli_real_escape_string($mcon,$filter->masterID);
                    $lms_user = $mbase->queryto_fetch_api("SELECT user.id,user.userID FROM `user` WHERE user.masterEmpID = '$masterID' AND user.type='EM' ");
                    $userID = $lms_user['userID'];
                    
                    $api_key = uniqid();
                    $api_key_in = md5($api_key);
                    
                    $token_repeat_n = $mbase->CountQuery("SELECT  `id` FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='EM' ");
                    
                    if ($token_repeat_n != 0) {
                    $mbase->execute("DELETE FROM `access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os' AND `type`='EM' ");
                    }
                    $mbase->execute("INSERT INTO `access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`,`type`)VALUES('$userID','$api_key_in','$full_date','$thisip','$os','$browser','EM') ");
                    $out_token=$api_key;
                    
                    
                    $response = array('status' => 'success','token' => $out_token);
                    
                        
                    }
                }
                
                
                
                
}
}
}
}
}
}
echo json_encode($response);