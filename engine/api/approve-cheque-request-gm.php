<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once '../plugins/lib-swift/swift_required.php';
$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


if (isset($_GET['mode'])) {
    $mode = mysqli_real_escape_string($tcon, $_GET['mode']);
if (isset($_GET['request_id'])) {
    $request_id = mysqli_real_escape_string($tcon, $_GET['request_id']);
    $comment = isset($_GET['comment'])? mysqli_real_escape_string($tcon, $_GET['comment']):'';
    
                    
                    if ($mode == 'verify_cr_md') {
                            $cr_data = $dbase->queryto_fetch_api("SELECT `id` FROM `cheque_request` WHERE `id`='$request_id' ");
                            $refID = $cr_data['id'];
                            $dbase->execute("UPDATE `cheque_request` SET `request_status`='APP_DONE',`approved_note`='$comment',`approved_by`='63c5221ce33f5',`approved_date`='$full_date' WHERE `id`='$request_id' ");
                            $response = array('message' => 'Approved successfully', 'status' => 'success','id'=>$refID);
                    }
                
}
                
     

        }
    


echo json_encode($response);
