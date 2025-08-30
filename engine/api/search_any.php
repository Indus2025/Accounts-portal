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

                $items = $dbase->queryToWhile_2("SELECT user.job,user.userID,user.id,DATE(user.date_of_birth) AS `dob` ,user.first_name, CONCAT(user.first_name,' ',user.last_name) AS `name` ,user.phone,user.email,user.last_name FROM `user` WHERE user.id <>'' " . $keyw_query . " ");
                $response = array('data' => array_filter($items), 'status' => 'success');
            }


            if ($data->mode == 'customer') {


                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query = " AND ( customer.name LIKE '%" . $keyw . "%' OR customer.phone_1 LIKE '%" . $keyw . "%' OR customer.email LIKE '%" . $keyw . "%' OR customer.id = '" . $keyw . "' OR customer.id = '$keyw'  ) ";
                    }
                }



                $items_ = $dbase->queryToWhile_2("SELECT customer.id,DATE(customer.date_of_birth) AS `dob` ,CONCAT(customer.address_1 ,' ', customer.address_2) AS `address` ,customer.name AS `name` ,customer.phone_1,customer.email,customer.customer_type AS `type` ,customer.nationality,customer.gender FROM `customer` WHERE customer.id <>'' " . $keyw_query . " ");
                $customer_whole = [];
                $temp = [];
                foreach (array_filter($items_) as $item_key => $item) {
                    $id =  $item['id'];
                    $passport = $dbase->queryto_fetch_api("SELECT `doc_number`, `doc_expiry_date` FROM `attachments`  WHERE `refID`='$id' AND `doc_for`='customer' AND `doc_type`='passport'  ");


                    $temp = array(
                        'passport' => isset($passport['doc_number']) ? $passport['doc_number'] : '',
                        'dob' => $item['dob'], 'name' => $item['name'],
                        'nationality' => $item['nationality'],
                        'id' => $item['id'],
                        'email' => $item['email'],
                        'type' => $item['type'],
                        'phone' => $item['phone_1'],
                        'address' => $item['address']
                    );
                    array_push($customer_whole, $temp);
                }

                $response = array('data' => array_filter($customer_whole), 'status' => 'success');
            }





            // external agent
            if ($data->mode == 'agent') {

                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query_ref = "  AND ( external_user.email LIKE '%" . $keyw . "%' OR external_user.name LIKE '%" . $keyw . "%' OR external_user.id LIKE '%" . $keyw . "%' OR external_user.phone LIKE '%" . $keyw . "%' OR external_user.address LIKE '%" . $keyw . "%'  ) ";
                    }
                }
                $items_external = $dbase->queryToWhile_2("SELECT external_user.id,DATE(external_user.date_of_birth) AS `dob` ,external_user.address,external_user.name ,external_user.phone,external_user.email,external_user.type ,external_user.country AS `nationality`,external_user.gender FROM `external_user` WHERE external_user.type ='agent' " . $keyw_query_ref . " ");
                $response = array('data' => array_filter($items_external), 'status' => 'success');
            }

            if ($data->mode == 'referral') {

                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query_ref = "  AND ( external_user.email LIKE '%" . $keyw . "%' OR external_user.name LIKE '%" . $keyw . "%' OR external_user.id LIKE '%" . $keyw . "%' OR external_user.phone LIKE '%" . $keyw . "%' OR external_user.address LIKE '%" . $keyw . "%'  ) ";
                    }
                }
                $items_external = $dbase->queryToWhile_2("SELECT external_user.id,DATE(external_user.date_of_birth) AS `dob` ,external_user.address,external_user.name ,external_user.phone,external_user.email,external_user.type ,external_user.country AS `nationality`,external_user.gender FROM `external_user` WHERE external_user.type ='referral' " . $keyw_query_ref . " ");
                $response = array('data' => array_filter($items_external), 'status' => 'success');
            }

            if ($data->mode == 'internal_user') {

                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query_ref = "  AND ( user.email LIKE '%" . $keyw . "%' OR user.first_name LIKE '%" . $keyw . "%' OR user.phone LIKE '%" . $keyw . "%' OR user.last_name LIKE '%" . $keyw . "%'  ) ";
                    }
                }
                $items_internal = $dbase->queryToWhile_2("SELECT user.userID, user.id,DATE(user.date_of_birth) AS `dob` ,user.address,CONCAT(user.first_name,' ',user.last_name) AS `name`,user.phone,user.email,user.job AS `type` ,user.country AS `nationality`,user.gender FROM `user` WHERE user.id <>'' " . $keyw_query_ref . " ");
                $response = array('data' => array_filter($items_internal), 'status' => 'success');
            }



      if ($data->mode == 'internal_agent') {

                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query_ref = "  AND ( user.email LIKE '%" . $keyw . "%' OR user.first_name LIKE '%" . $keyw . "%' OR user.phone LIKE '%" . $keyw . "%' OR user.last_name LIKE '%" . $keyw . "%'  ) ";
                    }
                }
                $items_internal = $dbase->queryToWhile_2("SELECT user.userID, user.id,DATE(user.date_of_birth) AS `dob` ,user.address,CONCAT(user.first_name,' ',user.last_name) AS `name`,user.phone,user.email,user.job AS `type` ,user.country AS `nationality`,user.gender FROM `user` WHERE user.type <>'' " . $keyw_query_ref . " ");
                $response = array('data' => array_filter($items_internal), 'status' => 'success');
            }








            if ($data->mode == 'all_users') {


                if (isset($data->key)) {
                    $keyw = mysqli_real_escape_string($tcon, $data->key);
                    if ($keyw != '') {
                        $keyw_query = " AND ( customer.name LIKE '%" . $keyw . "%' OR customer.phone_1 LIKE '%" . $keyw . "%' OR customer.email LIKE '%" . $keyw . "%' OR customer.id = '" . $keyw . "' OR customer.id = '$keyw'  ) ";

                        $keyw_query_ref = "  AND ( external_user.email LIKE '%" . $keyw . "%' OR external_user.name LIKE '%" . $keyw . "%' OR external_user.id LIKE '%" . $keyw . "%' OR external_user.phone LIKE '%" . $keyw . "%' OR external_user.address LIKE '%" . $keyw . "%'  ) ";
                    }
                }



                $query = "
SELECT 
        id,
        DATE(date_of_birth) AS `dob`,
        address,
        name,
        phone,
        email,
        type,
        country AS `nationality`,
        gender
    FROM `external_user`
    WHERE id <> '' " . $keyw_query_ref . "
    
    UNION
    
    SELECT 
        id,
        DATE(date_of_birth) AS `dob`,
        CONCAT(address_1, ' ', address_2) AS `address`,
        name,
        phone_1 AS `phone`,
        email,
        customer_type AS `type`,
        nationality,
        gender
    FROM `customer`
    WHERE id <> '' " . $keyw_query;

                $items_combined = $dbase->queryToWhile_2($query);


                $user_whole = [];
                $temp = [];
                foreach (array_filter($items_combined) as $item_key => $item) {
                    $id =  $item['id'];

                    if ($item['type'] == 'customer') {
                        $passport = $dbase->queryto_fetch_api("SELECT `doc_number`, `doc_expiry_date` FROM `attachments`  WHERE `refID`='$id' AND `doc_for`='customer' AND `doc_type`='passport'  ");
                    }
                    $temp = array(
                        'passport' => isset($passport['doc_number']) ? $passport['doc_number'] : '',
                        'dob' => $item['dob'], 'name' => $item['name'],
                        'nationality' => $item['nationality'],
                        'type' => $item['type'],
                        'id' => $item['id'],
                        'email' => $item['email'],
                        'phone' => $item['phone'],
                        'address' => $item['address']
                    );
                    array_push($user_whole, $temp);
                }


                $response = array('data' => array_filter($user_whole), 'status' => 'success');
            }
        }
    }
}


echo json_encode($response);
