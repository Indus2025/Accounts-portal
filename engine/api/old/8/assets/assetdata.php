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

                if ($mode == 'rename_folder') {

                    if (isset($send->folder_name) && isset($send->id)) {
                        $name = mysqli_real_escape_string($tcon, $send->folder_name);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_folder` SET `name`='$name', `modified_date`='$full_date', `modified_by`='$cUser' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'rename_file') {
                    if (isset($send->file_name) && isset($send->id)) {
                        $name = mysqli_real_escape_string($tcon, $send->file_name);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files` SET `file_name`='$name', `modified_date`='$full_date', `modified_by`='$cUser' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'make_private') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files`  SET `privacy`='private' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }
                if ($mode == 'make_public') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files`  SET `privacy`='public' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }
                if ($mode == 'delete_folder') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_folder`  SET `status`='DEL' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'set_file_password') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $password_ = mysqli_real_escape_string($tcon, $send->password);
                        $password = md5($password_);
                        $dbase->execute("UPDATE `locker_files`  SET `password`='$password',`is_lock`='YES' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'remove_file_password') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `locker_files`  SET `password`='',`is_lock`='' WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'unlock_file_view') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $password_ = mysqli_real_escape_string($tcon, $send->password);
                        $password = md5($password_);
                        $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `locker_files` WHERE `id`='$id' AND `password`='$password' ");
                        $pass_count = $check['count'];
                        if ($pass_count == 1) {
                            $log_status = 'GOOD';
                        } else {
                            $log_status = 'BAD';
                        }
                        $response = array('status' => 'success', 'validity' => $log_status);
                    }
                }

                if ($mode == 'delete_file') {
                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $file_data = $dbase->queryto_fetch_api("SELECT `url` FROM `locker_files`  WHERE `id`='$id'  ");

                        $path = '../../uploads/assets/';
                        if (file_exists($path . $file_data['url'])) {
                            unlink($path . $file_data['url']);
                        }
                        $dbase->execute("DELETE FROM `locker_files` WHERE `id`='$id'  ");
                        $response = array('status' => 'success');
                    }
                }
            }
        }
    }
}
echo json_encode($response);
