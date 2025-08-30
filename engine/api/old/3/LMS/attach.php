<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");

$whole_array = [];

$data = json_decode(file_get_contents("php://input"));

if(isset($_POST['APIKEY'])){
$key_ = mysqli_real_escape_string($tcon, $_POST['APIKEY']);
$key = md5($key_);



    // check API Validity
    $api_n = $mbase->countQuery("SELECT `id` FROM `access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $mbase->queryto_fetch_api("SELECT user.emp_id,user.type,user.userID,user.rank,user.name,user.dp,user.job FROM `access_log` LEFT JOIN `user` ON user.userID = access_log.userID  WHERE access_log.token='$key' ");
         $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
         $emp_id = $api_row['emp_id'];

        $acc_user_row = $dbase->queryto_fetch_api("SELECT user.id FROM `user` WHERE `emp_id`='$emp_id' ");
        $acc_user_id=$acc_user_row['id'];
                

        if (isset($_FILES['file'])) {
                                if (isset($_POST['data'])) {
                                    
                                $data_decoded = json_decode($_POST['data']);
                                if(isset($data_decoded->ref)){
                                    $ref = isset($data_decoded->ref) ? mysqli_real_escape_string($tcon, $data_decoded->ref) : '';
                                    $title = isset($data_decoded->file_title) ? mysqli_real_escape_string($tcon, $data_decoded->file_title) : '';
                                    $type = isset($data_decoded->type) ? mysqli_real_escape_string($tcon, $data_decoded->type) : '';
                                    $mode = isset($data_decoded->mode) ? mysqli_real_escape_string($tcon, $data_decoded->mode) : '';
                                    $for = isset($data_decoded->for) ? mysqli_real_escape_string($tcon, $data_decoded->for) : '';
                                    $id_type='cdf';
                                    $id_number='';
                                    if($ref!=''){
                                    
                                 $path='../../uploads/temp/';
                                 $accepted_array=array('jpg', 'jpeg', 'png', 'JPG', 'PNG','xlsx','pdf','doc','docx','csv');  }
                                 $title='CDF';
                                     
                                $img = $_FILES['file']['name'];
                                $fileTmpPath = $_FILES['file']['tmp_name'];
                                $extension = pathinfo($img, PATHINFO_EXTENSION);
                                $extension = strtolower($extension);
                                $file_format=$extension;
                                 
                                  $attach = $dbase->file_upload('file', $path,   $accepted_array );
                                 
                            if ($attach != false) {
                                $newfile="uploads/temp/".$attach['status'];
                                $docID = $dbase->execute_return_id("INSERT INTO `attachments` ( `doc_name`,`file_format`,`doc_for`,`refID`, `doc_type`, `doc_number`,`doc_expiry_date`, `file_1`,
                                `updated_user_type`,`created_date`,`created_by` ) VALUES ('$title',
                                '$file_format','$for','$ref','$id_type','$id_number','$id_expiry_date','$attach','$cUser','$full_date','$cUser')");
                                    
                                $response = array('status' => 'success');
                                }
                                }
                                }
                                }
                                }
                            }





    




echo json_encode($response);


