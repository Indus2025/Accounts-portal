<?php
include "../db/dBase.php";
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


            if (isset($_POST['id_data'])) {

                $id_data = json_decode($_POST['id_data']);
                if (isset($id_data->refID) and isset($id_data->for)) {

                    $refID = mysqli_real_escape_string($tcon, $id_data->refID);
                    $for = mysqli_real_escape_string($tcon, $id_data->for);
                    $id_type = isset($id_data->id_type) ? mysqli_real_escape_string($tcon, $id_data->id_type) : '';
                    $id_number = mysqli_real_escape_string($tcon, $id_data->id_number);
                    $id_issued_date = mysqli_real_escape_string($tcon, $id_data->id_issued_date);
                    $id_expiry_date = mysqli_real_escape_string($tcon, $id_data->id_expiry_date);
                    $ref_number = mysqli_real_escape_string($tcon, $id_data->ref_number);
                    $doc_name = isset($id_data->doc_name) ? mysqli_real_escape_string($tcon, $id_data->doc_name) : '';


                    $final_refID = '';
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
                    if ($for == 'cheque_request') {
                        $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cheque_request` WHERE `id`='$refID' ");
                        if ($validate_ref['count'] == 1) {
                            $final_refID = $refID;
                        }
                    }
                    if ($for == 'task') {
                        $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE `id`='$refID' ");
                        if ($validate_ref['count'] == 1) {
                            $final_refID = $refID;
                        }
                    }
                    if ($for == 'leave_request') {
                        $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE `id`='$refID' ");
                        if ($validate_ref['count'] == 1) {
                            $final_refID = $refID;
                        }
                    }



                    if ($final_refID != '') {

                        if ($id_type == '') {
                            $id_type = 'other';
                        }
                        if ($doc_name == '') {
                            $doc_name = 'Unititled';
                        }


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
                        if ($attach != false) {
                            $docID = $dbase->execute_return_id("INSERT INTO `attachments` ( `doc_name`,`file_format`,`doc_for`,`refID`, `doc_type`, `doc_number`, `doc_issued_date`, `doc_expiry_date`, `file_1`,`updated_user_type`,`created_date`,`created_by` ) VALUES ('$doc_name','$file_format','$for','$final_refID','$id_type','$id_number','$id_issued_date','$id_expiry_date','$attach','$cUser','$full_date','$cUser')");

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
}



echo json_encode($response);





if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') die();
