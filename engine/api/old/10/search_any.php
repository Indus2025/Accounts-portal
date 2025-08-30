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



        if (isset($data->mode)) {


            if ($data->mode == 'employees') {


                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query = " AND ( user.first_name LIKE '%" . $keyw . "%' OR  user.last_name LIKE '%" . $keyw . "%' OR user.phone LIKE '%" . $keyw . "%' OR user.email LIKE '%" . $keyw . "%' OR user.id = '" . $keyw . "' OR user.first_name LIKE '%" . $keyw . "%' OR user.last_name LIKE '%" . $keyw . "%' ) ";
                    }
                }

                $items = $dbase->queryToWhile_2("SELECT user.job,user.userID,user.id,DATE(user.date_of_birth) AS `dob` ,user.first_name ,user.phone,user.email,user.last_name FROM `user` WHERE user.id <>'' " . $keyw_query . " ");
                $response = array('data' => array_filter($items), 'status' => 'success');
            }


            if ($data->mode == 'customer') {


                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query = " AND ( customer.name LIKE '%" . $keyw . "%' OR customer.phone_1 LIKE '%" . $keyw . "%' OR customer.email LIKE '%" . $keyw . "%' OR customer.id = '" . $keyw . "' OR customer.id = '$keyw'  ) ";
                    }
                }



                $items_ = $dbase->queryToWhile_2("SELECT customer.id,DATE(customer.date_of_birth) AS `dob` ,customer.address_1,customer.name AS `name` ,customer.phone_1,customer.email,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.gender,customer.address_2 FROM `customer` WHERE customer.id <>'' " . $keyw_query . " ");
                $customer_whole = [];
                $temp = [];
                foreach (array_filter($items_) as $item_key => $item) {
                    $id =  $item['id'];
                    $passport = $dbase->queryto_fetch_api("SELECT `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments`  WHERE `refID`='$id' AND `doc_for`='customer' AND `doc_type`='passport'  ");



                    $temp = array(
                        'passport' => isset($passport['doc_number']) ? $passport['doc_number'] : '',
                        'dob' => $item['dob'], 'name' => $item['name'],
                        'nationality' => $item['nationality'],
                        'id' => $item['id'],
                        'email' => $item['email'],
                        'phone' => $item['phone_1'],
                        'address' => $item['address_1']
                    );
                    array_push($customer_whole, $temp);
                }

                $response = array('data' => array_filter($customer_whole), 'status' => 'success');
            }
        }
    }
}


echo json_encode($response);
