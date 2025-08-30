<?php
include "../../db/dBase.php";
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


                if ($filter->mode == 'customer_quick_view') {

                    if (isset($filter->customerID)) {
                        $customerID = mysqli_real_escape_string($tcon, $filter->customerID);


                        $customer_data = $dbase->queryto_fetch_api("SELECT customer.premium,customer.profile_completion,customer.id,DATE(customer.date_of_birth) AS `dob` ,customer.address_1,customer.name ,customer.phone_1,customer.email,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.employment_type,customer.industry,customer.gender,customer.address_2 FROM `customer` WHERE customer.id = '$customerID' ");
                        $passport = $dbase->queryto_fetch_api("SELECT `id`,`doc_number`,DATE(`doc_expiry_date`) AS `expiry` FROM `attachments` WHERE `doc_for`='customer' AND `doc_type`='passport' AND `refID`='$customerID'  ");
                        $national_id = $dbase->queryto_fetch_api("SELECT `id`,`doc_number`,DATE(`doc_expiry_date`) AS `expiry` FROM `attachments` WHERE `doc_for`='customer' AND `doc_type`='emiratesid' AND `refID`='$customerID' ");

                        $passport_status = '';
                        if (isset($passport['expiry'])) {
                            $passport_status = $dbase->compareDate($passport['expiry'], $full_date);
                        }
                        $id_status = '';
                        if (isset($national_id['expiry'])) {
                            $id_status = $dbase->compareDate($national_id['expiry'], $full_date);
                        }


                        $response = array(
                            'id_status' => $id_status, 'passport_status' => $passport_status,
                            'user_data' => $customer_data, 'status' => 'success', 'passport' => $passport, 'national_id' => $national_id
                        );
                    }
                }
            }
        }
    }
}
echo json_encode($response);
