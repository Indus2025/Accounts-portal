<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include('../../plugins/upload/class.upload.php');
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
                    $id_type = mysqli_real_escape_string($tcon, $id_data->id_type);
                    $id_number = mysqli_real_escape_string($tcon, $id_data->id_number);
                    $id_issued_date = mysqli_real_escape_string($tcon, $id_data->id_issued_date);
                    $id_expiry_date = mysqli_real_escape_string($tcon, $id_data->id_expiry_date);
                    $ref_number = mysqli_real_escape_string($tcon, $id_data->ref_number);

                    $final_refID = '';
                    if ($for == 'customer') {
                        $validate_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` WHERE `id`='$refID' ");
                        if ($validate_ref['count'] == 1) {
                            $final_refID = $refID;
                        }
                    }
                    if ($for == 'deal') {
                        $validate_ref = $dbase->queryto_fetch("SELECT COUNT(*) AS `count` FROM `deal` WHERE `id`='$refID' ");
                        if ($validate_ref['count'] == 1) {
                            $final_refID = $refID;
                        }
                    }



                    if ($final_refID != '') {
                        if ($id_type != '') {

                            $path = '../../uploads/';
                            if (isset($_FILES['file'])) {
                                $attach = $dbase->file_upload('file', $path, array('jpg', 'jpeg', 'png', 'gif', 'JPG', 'PNG'));
                            }


                            $docID = $dbase->execute_return_id("INSERT INTO `attachments` ( `doc_for`,`refID`, `doc_type`, `doc_number`, `doc_issued_date`, `doc_expiry_date`, `file_1`, `updated_user_type`,`created_date`,`created_by` ) VALUES ('$for','$final_refID','$id_type','$id_number','$id_issued_date','$id_expiry_date','$attach','$cUser','$full_date','$cUser')");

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
