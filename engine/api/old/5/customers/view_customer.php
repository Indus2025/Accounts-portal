<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($data->id)) {
            $id = mysqli_real_escape_string($tcon, $data->id);
            $score =  $dbase->checkScore($id);

            $emirates_id_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='emiratesid' AND `file_1`<>''  ");
            $passport_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='passport' AND `file_1`<>''  ");

            $bank_details = $dbase->querytoWhile("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='customer' ");

            $customer = $dbase->queryto_fetch_api("SELECT customer.city,customer.zip,customer.birth_place,customer.work_location,customer.premium,customer.fund_source,customer.emirate,customer.initial,customer.customer_type,customer.invoice_name,customer.corporate_type,customer.current_employer,customer.TRN,_country.nicename AS `country_name` ,customer.ref_number,customer.profile_completion,customer.first_name,customer.middle_name,customer.last_name,customer.customer_type,customer.gender,customer.date_of_birth,customer.place_of_birth,customer.nationality,customer.address_1,customer.address_2,customer.zip_code,customer.emirates,customer.mobile_1,customer.mobile_2,customer.phone_1,customer.phone_2,customer.fax,customer.email,customer.email_2,customer.country_of_birth,customer.employment_type,customer.industry,customer.occupation,customer.residential_status,customer.created_date,customer.created_by,customer.modified_date,customer.modfied_by,customer.customer_status FROM `customer` LEFT JOIN `_country` ON _country.iso = customer.nationality WHERE customer.id='$id' ");
            $birth_country = $customer['country_of_birth'];
            $nationality = $customer['nationality'];
            $country_of_birth_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_country' ");
            $nationality_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");

            $deal_data = $dbase->queryToWhile_2("SELECT deal.created_date,customer.first_name, deal.first_party, deal.second_party, deal.property_type, deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project, deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom,deal.purchase_price,deal.commission_percentage,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` LEFT JOIN `customer` ON customer.id = deal.first_party WHERE ( deal.first_party = '$id' OR deal.second_party = '$id' ) ");


            $dbase->execute("UPDATE `customer` SET `profile_completion`='$score' WHERE `id`='$id'  ");
            $response = array(
                'data' => array_filter($customer),
                'deals' => array_filter($deal_data),
                'country_of_birth_data' => $country_of_birth_data,
                'nationality_data' => $nationality_data,
                'bank' => array_filter($bank_details),
                'status' => 'success'
            );
        }
    }
}
echo json_encode($response);
