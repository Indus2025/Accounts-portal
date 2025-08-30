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
$currentDate = date("Y-m-d");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_main_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT DATE(user.join_date) AS `join_date` ,user.first_name,user.last_name,user.job,user.dp,user.userID,user.type,CONCAT(user.first_name,' ',user.last_name) AS `fullname` FROM `user_main_log` LEFT JOIN `user` ON user.userID = user_main_log.userID WHERE user_main_log.token='$key' ");

        $cUser = $api_row['userID'];
        
        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->mode)) {
             

                if ($filter->mode == 'view_current_user') {

                    $user_data = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name,user.dp,user.userID,user.job,user.email,user.id FROM `user` WHERE user.userID = '$cUser' ");
                    $response = array('user' => $user_data, 'status' => 'success');
                    
                }
                
                if ($filter->mode == 'account_details') {

                    $user_data = $dbase->queryto_fetch_api("SELECT user.id,CONCAT(m.first_name, ' ', m.last_name) AS rm_name,user.reporting_manager,user.department,user.first_name,user.last_name,user.dp,user.userID,user.job,user.email,user.id,user.gender,user.emp_id,user.biometric_id,user.branch FROM `user` LEFT JOIN `user` m ON user.reporting_manager = m.userID WHERE user.userID = '$cUser' ");
                    $biometric_id=$user_data['biometric_id'];
                    
                    $items = $dbase->queryToWhile_2("SELECT 
        att.employee_id,
        user.branch,user.job,user.dp,
        DATE(att.dated) AS `dated`,
        MIN(att.check_in) AS `first_punch`,DAYNAME(att.dated) AS `day`,
        MAX(att.check_in) AS `last_punch`,
        CONCAT(user.first_name, ' ', user.last_name) AS `fullname`
        FROM `att`
        LEFT JOIN `user` ON user.biometric_id = att.employee_id
        WHERE att.id<>'' AND att.employee_id = '$biometric_id'   
        GROUP BY att.employee_id, DATE(att.dated), user.branch, user.first_name, user.last_name
        ORDER BY att.id DESC
        LIMIT 10");
        
          $today_att=$dbase->queryto_fetch_api("SELECT 
  MIN(check_in) AS first_punch,
  MAX(check_in) AS last_punch
FROM att
WHERE employee_id = '$biometric_id'
  AND DATE(dated) = '$currentDate' ");
  
   $last_punch_exit = $dbase->queryto_fetch_api("
                        SELECT 
                            dated, employee_id, name AS employee_name, company AS company, check_in 
                        FROM att 
                        WHERE employee_id = '$biometric_id' 
                          AND DATE(dated) = '$currentDate' AND `check_out`='end'
                    ");
                   
                    $response = array('user' => $user_data, 'attendance'=>array_filter($items), 'status' => 'success','CU'=>$api_row,'today_att'=>$today_att,'last_punch_exit'=>$last_punch_exit);
                    
                }

                if ($filter->mode == 'validate_password' and isset($filter->password)) {

                    $password = mysqli_real_escape_string($tcon, $filter->password);
                    $password_md5 =  md5($password);
                    $password_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user_login` WHERE `userID`='$cUser' AND `password`='$password_md5' ");
                    $validity = 'NO';
                    if ($password_check['count'] == 1) {
                        $validity = 'YES';
                    }
                    $response = array('validity' => $validity, 'status' => 'success');
                }




            }
            }
    }
}


echo json_encode($response);
