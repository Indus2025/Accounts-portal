<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT, GET, POST, DELETE, OPTIONS');
header("Content-Type: application/json; charset=UTF-8");
if (array_key_exists('HTTP_ACCESS_CONTROL_REQUEST_HEADERS', $_SERVER)) {
    header('Access-Control-Allow-Headers: '
        . $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']);
} else {
    header('Access-Control-Allow-Headers: origin, x-requested-with, content-type, cache-control');
}



$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');

$customer_insert_ID = '';
if (!empty($_FILES) and isset($_POST['APIKEY'])) {

    if (isset($_POST['APIKEY'])) {
        $key_ = mysqli_real_escape_string($tcon, $_POST['APIKEY']);
        $key = md5($key_);
        // check API Validity
        $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
        if ($api_n == 1) {
            $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
            $cUser = $api_row['userID'];

            $fID = '';
            if (isset($_POST['id'])) {
                $fID = mysqli_real_escape_string($tcon, $_POST['id']);
            }

            $file_name = $_FILES['file']['name'];
            $file_size = $_FILES['file']['size'];

            $path = '../../uploads/assets/';
            if (isset($_FILES['file'])) {
                $attach = $dbase->file_upload('file', $path, array('jpg', 'csv', 'jpeg', 'png', 'gif', 'JPG', 'PNG', 'pdf', 'txt', 'msg', 'xlsx', 'xls', 'eml', 'doc', 'docx', 'jfif'));
            }

            $file_format = '';
            $attach_ex = explode('.', $attach);
            if (is_array($attach_ex)) {
                $attach_ex_size = sizeof($attach_ex);
                $file_format = $attach_ex[$attach_ex_size - 1];
            }
            if ($attach != false) {
                $docID = $dbase->execute_return_id("INSERT INTO `locker_files` ( `folderID`,`size`,`file_name`, `format`, `url`, `created_date`, `created_by`, `modified_by`, `modified_date` ) VALUES ('$fID','$file_size','$file_name','$file_format','$attach','$full_date','$cUser','$cUser','$full_date')");

                $response = array('status' => 'success', 'message' => 'data saved', 'id' => $docID);
            }
        }
    }
}



echo json_encode($response);





if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') die();
