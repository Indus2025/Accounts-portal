<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$current_date = date("Y-m-d");

$whole_array = [];

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $mbase->countQuery("SELECT `id` FROM `access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $mbase->queryto_fetch_api("SELECT user.emp_id,user.type,user.userID,user.rank,user.name,user.dp,user.job FROM `access_log` LEFT JOIN `user` ON user.userID = access_log.userID  WHERE access_log.token='$key' ");
         $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $emp_id = $api_row['emp_id'];

            $emp_row = $dbase->queryto_fetch_api("SELECT `userID`,`dp` FROM `user` WHERE `emp_id`='$emp_id' ");
            
            $ac_us_id = $emp_row['userID'];
            $dp = $emp_row['dp'];
        

                $response = array('CU'=>$api_row, 'status' => 'success');
            }
        }
    


echo json_encode($response);
