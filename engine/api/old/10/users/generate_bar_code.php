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
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->userID)) {
                $userID = mysqli_real_escape_string($tcon, $filter->userID);
                $user_data = $dbase->queryto_fetch_api("SELECT  user.emp_id FROM `user`  WHERE user.userID = '$userID' ");
                $emp_id = $user_data['emp_id'];
                $bcode = "barcode.php?codetype=Code128B&size=50&text=" . $emp_id;
                echo "<img alt='testing' src='../../barcode/barcode.php?codetype=Code128B&size=50&text=" . $emp_id . "&print=true'/>";
                $response = array('code' => $bcode, 'status' => 'success');
            }
        }
    }
}

echo json_encode($response);
