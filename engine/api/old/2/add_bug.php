<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');

$key_ = mysqli_real_escape_string($tcon, $_POST['APIKEY']);
$key = md5($key_);
// check API Validity

$api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

if ($api_n == 1) {
    $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
    $cUser = $api_row['userID'];
    $cRank = $api_row['rank'];




    $type = isset($_POST['type']) ? mysqli_real_escape_string($tcon, $_POST['type']) : '';
    $for = isset($_POST['for']) ? mysqli_real_escape_string($tcon, $_POST['for']) : '';
    $module = isset($_POST['module']) ? mysqli_real_escape_string($tcon, $_POST['module']) : '';
    $title = isset($_POST['title']) ? mysqli_real_escape_string($tcon, $_POST['title']) : '';
    $comment = isset($_POST['comment']) ? mysqli_real_escape_string($tcon, $_POST['comment']) : '';
    $priority = isset($_POST['priority']) ? mysqli_real_escape_string($tcon, $_POST['priority']) : '';




    if ($priority != '') {


        $refID = $dbase->execute_return_id("INSERT INTO `bug_report`( `title`, `type`, `priority`, `comment`, `module`, `created_date`, `created_by`, `status`, `modified_date`, `modified_by`) VALUES ('$title','$type','$priority','$comment','$module','$full_date','$cUser','NEW','$full_date','$cUser')");

        if (isset($_FILES['file'])) {

            $path = '../uploads/';
            if (isset($_FILES['file'])) {
                $attach = $dbase->file_upload('file', $path, array('jpg', 'jpeg', 'png', 'gif', 'JPG', 'PNG', 'pdf', 'txt', 'msg', 'xlsx', 'xls', 'eml', 'doc', 'docx', 'jfif'));
            }

            $file_format = '';
            $attach_ex = explode('.', $attach);
            if (is_array($attach_ex)) {
                $attach_ex_size = sizeof($attach_ex);
                $file_format = $attach_ex[$attach_ex_size - 1];
            }

            $docID = $dbase->execute_return_id("INSERT INTO `attachments` ( `refID`,`doc_name`,`file_format`,`doc_for`, `doc_type`,`file_1`,`updated_user_type`,`created_date`,`created_by` ) VALUES ('$refID','$title','$file_format','$for','bug','$attach','$cUser','$full_date','$cUser')");
        }


        $response = array('status' => 'success', 'message' => 'data saved');
    }
}





echo json_encode($response);
