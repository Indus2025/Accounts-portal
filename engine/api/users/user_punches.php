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
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->employee_id) and isset($send->dated)) {
                $employee_id = mysqli_real_escape_string($tcon, $send->employee_id);
                $dated = mysqli_real_escape_string($tcon, $send->dated);
                if ($employee_id != '' AND $dated!='' ) {


                    $loop = $dbase->queryToWhile_2("SELECT att.dated,att.employee_id,att.check_in,user.branch FROM `att` LEFT JOIN `user` ON user.biometric_id=att.employee_id WHERE att.employee_id ='$employee_id' AND att.dated='$dated' ORDER BY att.check_in ASC ");


                    $response = array(
                        'loop'=>array_filter($loop),
                        'status' => 'success'

                    );
                }
            }
        }
    }
}
echo json_encode($response);
