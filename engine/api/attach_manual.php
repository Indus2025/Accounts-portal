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

    if (isset($_FILES['file'])) {
        if (isset($_POST['refID'])) {


            $refID = isset($_POST['refID']) ? mysqli_real_escape_string($tcon, $_POST['refID']) : '';
            $for = isset($_POST['for']) ? mysqli_real_escape_string($tcon, $_POST['for']) : '';
            $id_type = isset($_POST['id_type']) ? mysqli_real_escape_string($tcon, $_POST['id_type']) : '';
            $doc_name = isset($_POST['title']) ? mysqli_real_escape_string($tcon, $_POST['title']) : '';


            if ($for == 'customer') {
                $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` WHERE `id`='$refID' ");
                if ($validate_ref['count'] == 1) {
                    $final_refID = $refID;
                }
            }
            if ($for == 'deal') {
                $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `id`='$refID' ");
                if ($validate_ref['count'] == 1) {
                    $final_refID = $refID;
                }
            }
            if ($for == 'internal_user') {
                $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user` WHERE `id`='$refID' ");
                if ($validate_ref['count'] == 1) {
                    $final_refID = $refID;
                }
            }
            if ($for == 'external_user') {
                $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `external_user` WHERE `id`='$refID' ");
                if ($validate_ref['count'] == 1) {
                    $final_refID = $refID;
                }
            }



            if ($final_refID != '') {

                if ($id_type == '') {
                    $id_type = 'other';
                }
               


                if ($refID != '') {


                    $path = '../uploads/';
                    if (isset($_FILES['file'])) {
                        $attach = $dbase->file_upload('file', $path, array('jpg', 'jpeg', 'png', 'gif', 'JPG', 'PNG', 'pdf', 'txt', 'msg','xlsx','xls', 'eml','doc','docx','jfif'));
                    }

                    $file_format = '';
                    $attach_ex = explode('.', $attach);
                    if (is_array($attach_ex)) {
                        $attach_ex_size = sizeof($attach_ex);
                        $file_format = $attach_ex[$attach_ex_size - 1];
                    }

                    if($attach!='false'){


                    $docID = $dbase->execute_return_id("INSERT INTO `attachments` ( `doc_name`,`file_format`,`doc_for`,`refID`, `doc_type`,`file_1`,`updated_user_type`,`created_date`,`created_by` ) VALUES ('$doc_name','$file_format','$for','$final_refID','$id_type','$attach','$cUser','$full_date','$cUser')");

                    if ($for == 'deal' and $final_refID != '') {
                        $dbase->checkDealScore($final_refID);
                    }
                    $response = array('status' => 'success', 'message' => 'data saved', 'id' => $docID);
                }
                }
            }
        }
    }
}




echo json_encode($response);
