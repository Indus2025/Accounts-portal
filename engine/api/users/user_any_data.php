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
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.id FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $id = $api_row['id'];

if (isset($data->send)) {
    $send = json_decode($data->send);
    $mode = $send->mode; 
    if($mode=='getuserdata'){
        $user_data = $dbase->queryto_fetch_api("SELECT user.biometric_id,user.phone,_country.nicename ,user.created_date,user_login.id AS `loginID` ,user.profile_completion,user.position,user.reporting_manager,user.salary,user.branch,user.join_date,user.date_of_birth,user.gender,user.country,user.address,user.emp_id,user_login.username,user.first_name,user.last_name,user.dp,user.color,user.userID,user.job,user.email,user.rank,user.id FROM `user` LEFT JOIN `user_login` ON user.userID = user_login.userID LEFT JOIN `_country` ON _country.iso =user.country WHERE user.userID = '$cUser' ");
        
          $response = array('user_data' => $user_data, 'status' => 'success');
    }
    
    
    if($mode=='get_joint_party'){
    
        if(isset($send->party)) {
        $party = mysqli_real_escape_string($tcon, $send->party);
        $delaID = mysqli_real_escape_string($tcon, $send->id);
        
          $list = $dbase->queryToWhile_2("SELECT customer.customer_type,customer.created_date,customer.gender,customer.is_resident,customer.nationality,customer.name ,joint_party.userID,customer.phone_1 AS `phone` ,customer.email,customer.gender  FROM `joint_party` LEFT JOIN `customer` ON customer.id =  joint_party.userID WHERE joint_party.dealID='$delaID' AND joint_party.type  ='$party' ");
        
        
        
          $response = array('list' => array_filter($list), 'status' => 'success');
         }
    }
    
    
    
    
    
}
    }
    
}





echo json_encode($response);
