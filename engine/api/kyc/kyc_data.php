<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "../../db/kBase.php";
$kbase = new kBase();
$kcon = $kbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$full_date = date("Y-m-d H:i");
$current_year = date("Y");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");

        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->mode)) {

                if ($filter->mode == 'view_kyc') {

                    $id = mysqli_real_escape_string($kcon, $filter->id);
                    $kyc_details = $kbase->queryto_fetch_api("SELECT kyc.nationality,kyc.fullname,kyc.created_date,kyc.phone,kyc.email,kyc.dob,kyc.status,kyc.gender,kyc.cob,kyc.cor,kyc.current_address,kyc.id_address,kyc.city,kyc.emirates,kyc.zip,kyc.country,kyc.phone_2,kyc.email_2,kyc.passport_number,kyc.passport_type,kyc.passport_issued_date,kyc.passport_expiry_date,kyc.passport_issued_country,kyc.passport_issued_country,kyc.passport_issued_place,kyc.national_id_number,kyc.id_expiry_date,kyc.id_issued_authority,kyc.national_id_country,kyc.ubo,kyc.ubo_name,kyc.employer_name,kyc.employer_address,kyc.employer_designation,kyc.employer_nature,kyc.business_name,kyc.business_countries,kyc.years_in_business,kyc.business_nature,kyc.business_address,kyc.fund_source,kyc.customerID,kyc.employer_operating_countries FROM `kyc` WHERE kyc.id='$id' ");
                    $docs = $kbase->queryToWhile_2("SELECT `file_format`,`doc_name`,`refID`,`doc_type`,`passport_type`,`doc_issued_date`,`doc_expiry_date`,`file_1`,`created_date` FROM `attachments` WHERE `refID`='$id' AND `doc_for`='temp' ");
                    
                    $response = array('status' => 'success', 'kyc_data' => $kyc_details,'docs'=>array_filter($docs));
                }

                if ($filter->mode == 'act_kyc') {
                    if (isset($filter->id)) {

                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $value = mysqli_real_escape_string($tcon, $filter->value);

                        $kbase->execute("UPDATE `kyc` SET `status`='$value' WHERE `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }
            }
        }
    }
}


echo json_encode($response);
