<?php
include "../db/dBase.php";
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
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);
            if (isset($filter->mode)) {



                if ($filter->mode == 'doc_list') {
                    if (isset($filter->refID) and isset($filter->for)) {
                        $for = mysqli_real_escape_string($tcon, $filter->for);
                        $refID = mysqli_real_escape_string($tcon, $filter->refID);

                        $doc_loop = $dbase->queryToWhile_2("SELECT attachments.issued_place,attachments.doc_issued_date,attachments.passport_type,attachments.screening,attachments.refID,attachments.file_format,attachments.doc_name,attachments.id,attachments.created_date,attachments.id AS `docID` ,attachments.doc_type,attachments.doc_number,attachments.doc_issued_date,attachments.doc_expiry_date, attachments.doc_expiry_date AS `expiry` ,attachments.doc_issued_authority AS `issued_authority` ,attachments.doc_issued_country,attachments.note,attachments.file_1,attachments.verified_date,attachments.verified_by,user.dp,user.first_name,user.last_name FROM `attachments` LEFT JOIN `user` ON user.userID = attachments.verified_by WHERE attachments.refID ='$refID' AND attachments.doc_for ='$for' ORDER BY DATE(attachments.created_date) DESC,TIME(attachments.created_date) DESC , attachments.id DESC ");
                        $response = array('list' => array_filter($doc_loop), 'status' => 'success');
                    }
                }
            }
        }
    }
}
echo json_encode($response);
