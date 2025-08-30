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


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,CONCAT(user.first_name,' ',user.last_name) AS `name` FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->id) and isset($send->mode)) {
                $id = mysqli_real_escape_string($tcon, $send->id);
                $mode = mysqli_real_escape_string($tcon, $send->mode);
                if ($mode == 'punch_data') {

                    $response = array(
                        'punch_data'=>$punch_data,
                        'CU'=>$api_row,
                        'status' => 'success'
                    );
                    
                    
                }
            }
        }
    }
}
echo json_encode($response);
