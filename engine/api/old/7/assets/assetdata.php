<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.first_name,user.last_name,user.dp FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;


                if ($mode == 'add_folder') {

                    if (isset($send->folder_name)) {
                        $name = mysqli_real_escape_string($tcon, $send->folder_name);
                        $dbase->execute("INSERT INTO `locker_folder`  (`name`, `status`, `created_date`, `created_by`, `modified_date`, `modified_by`) VALUES ('$name','ACT','$full_date','$cUser','$full_date','$cUser')");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'lock_file') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files`  SET `is_lock`='YES' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }
                if ($mode == 'unlock_file') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files`  SET `is_lock`='' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }
            }
        }
    }
}
echo json_encode($response);
