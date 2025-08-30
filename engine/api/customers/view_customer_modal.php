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

            $param_done_data = $dbase->checkCustomerCompletion($id);
            $param_done = $param_done_data['list'];
            $score = $param_done_data['score'];

            $doc_loop = $dbase->queryToWhile_2("SELECT attachments.created_date,attachments.doc_name,attachments.file_format,attachments.id AS `docID` ,attachments.doc_type,attachments.doc_number,attachments.doc_issued_date,attachments.doc_expiry_date,attachments.doc_issued_authority,attachments.doc_issued_country,attachments.note,attachments.file_1,attachments.verified_date,attachments.verified_by,user.dp,user.first_name  FROM `attachments` LEFT JOIN `user` ON user.userID = attachments.created_by  WHERE attachments.refID ='$id' AND attachments.doc_for ='customer' AND attachments.doc_type<>'' ");

            $expired_docs = $dbase->queryToWhile_2("SELECT attachments.doc_name,attachments.file_format,attachments.id AS `docID` ,attachments.doc_type,attachments.doc_number,attachments.doc_issued_date,DATE(attachments.doc_expiry_date) AS `expiry_date` ,attachments.doc_issued_authority,attachments.doc_issued_country,attachments.note,attachments.file_1,attachments.verified_date FROM `attachments` WHERE  attachments.doc_expiry_date <> '' AND attachments.doc_for ='customer' AND attachments.refID ='$id' AND attachments.doc_type<>'' AND DATE(attachments.doc_expiry_date) < '$current_date' ");

            $emirates_id_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`doc_expiry_date` AS `expiry`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='emiratesid' AND `file_1`<>'' ");
            $passport_status = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,`doc_expiry_date` AS `expiry`  FROM `attachments` WHERE `refID` ='$id' AND `doc_type`='passport' AND `file_1`<>'' ");

            $passport_validity = 'NOTFOUND';
            if (isset($passport_status['expiry'])) {
                $passport_validity = $dbase->compareDate($passport_status['expiry'], $current_date);
            }
            $id_validity = 'NOTFOUND';
            if (isset($emirates_id_status['expiry'])) {
                $id_validity = $dbase->compareDate($emirates_id_status['expiry'], $current_date);
            }
            $alert_array = [];
            if ($id_validity == 'EXPIRED') {
                array_push($alert_array, array('mode' => 'expired', 'type' => 'emiratesid', 'message' => 'Uploaded ID is expired, please upload the new ID', 'title' => 'Emirates ID'));
            }
            if ($id_validity == 'NOTFOUND') {
                array_push($alert_array, array('mode' => 'not_found', 'type' => 'emiratesid', 'message' => 'ID is not uploded, please upload', 'title' => 'Emirates ID'));
            }
            if ($passport_validity == 'EXPIRED') {
                array_push($alert_array, array('mode' => 'expired', 'type' => 'passport', 'message' => 'Uploaded passport is expired, please upload the new passport', 'title' => 'Passport'));
            }
            if ($passport_validity == 'NOTFOUND') {
                array_push($alert_array, array('mode' => 'not_found', 'type' => 'passport', 'message' => 'Passport is not uploded', 'title' => 'Passport'));
            }
            if ($score <= 45) {
                array_push($alert_array, array('mode' => 'Incomplete', 'type' => 'profile', 'message' => 'Customer profile is incomplete and data is insufficient'));
            }

            $bank_details = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='customer' ");

            $customer = $dbase->queryto_fetch_api("SELECT customer.city,customer.zip,customer.current_resident,customer.current_employer,customer.birth_place,customer.work_location,customer.premium,customer.fund_source,customer.emirate,customer.is_resident,customer.designation,_industry.risk_score AS `industry_risk` ,_employment_type.risk_score AS `employment_risk` ,_employment_type.title AS `employment_title` ,_industry.title AS `industry_title` ,_country.risk_rating,_country.risk_score AS `country_risk`,customer.employment_type,customer.industry,customer.corporate_type,customer.TRN,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth`,customer.corporate_type,customer.TRN,_country.nicename AS `country_name` ,customer.ref_number,customer.profile_completion,customer.name,customer.name,customer.customer_type,customer.gender,customer.date_of_birth,customer.nationality,customer.address_1,customer.address_2,customer.phone_1,customer.phone_2,customer.email,customer.email_2,customer.employment_type,customer.industry,customer.created_date,customer.created_by,customer.modified_date,customer.modfied_by,customer.customer_status FROM `customer` LEFT JOIN `_country` ON _country.iso = customer.nationality LEFT JOIN `_employment_type` ON _employment_type.id = customer.employment_type LEFT JOIN `_industry` ON _industry.id = customer.industry  WHERE customer.id='$id' ");

            $fund_source = 'other';
            if (isset($customer['fund_source']) and $customer['fund_source'] != '') {
                $fund_source = $customer['fund_source'];
            }
            $fund_source_risk = $dbase->fundSourceScore($fund_source);

            $nationality = $customer['nationality'];
            $nationality_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
            

            $work_location = $customer['work_location'];
            $work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");
            $work_risk = isset($work_location_data['risk_score']) ? $work_location_data['risk_score'] : 5;

            $birth_place = $customer['birth_place'];
            $birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");
            $birth_risk = isset($birth_place_data['risk_score']) ? $birth_place_data['risk_score'] : 5;

            $current_resident = $customer['current_resident'];
            $current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");
            $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 5;

            $screening = 0;
            $screen_doc = $dbase->queryto_fetch_api("SELECT attachments.screening  FROM `attachments` WHERE `refID` ='$id' AND attachments.doc_type='screening_report' ORDER BY DATE(`created_date`) DESC ,TIME(`created_date`) DESC ");
            if (isset($screen_doc['screening']) and $screen_doc['screening'] != '') {
                $screening = $dbase->screenScore($screen_doc['screening']);
            }
        
            // $percentage_risk =  $dbase->calculateRisk2(
            //     $customer['country_risk'],
            //     $customer['industry_risk'],
            //     $customer['employment_risk'],
            //     $resident_risk,
            //     $birth_risk,
            //     $work_risk,
            //     $screening,
            //     $fund_source_risk
            // );
            
            $percentage_risk_ = $dbase->queryto_fetch_api("SELECT  `completion`,`score`,`risk` FROM `aml_screening` WHERE `refID`='$id' AND `type`='customer' ");
            $percentage_risk=$percentage_risk_['score'];
            $risk=$percentage_risk_['risk'];
            

            $items = $dbase->queryToWhile_2("SELECT  deal.id, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, DATE(deal.created_date) AS `created_date`, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal`  WHERE ( deal.first_party= '$id' OR deal.second_party= '$id' ) GROUP BY deal.id ORDER BY deal.id DESC LIMIT 10 ");

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $first_party = $item_val['first_party'];
                $second_party = $item_val['second_party'];
                $first_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$first_party' ");
                $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$second_party' ");
                $temp_array = array('first_party_name' => $first_party_query['name'], 'second_party_name' => $second_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1']);
                array_push($whole_array, $temp_array);
            }

            $invoices = $dbase->queryToWhile_2("SELECT invoices.status,bank_details.bank_name,bank_details.account_number,bank_details.account_name,bank_details.branch_name,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date, invoices.dealID, invoices.bank_account FROM `invoices` LEFT JOIN `bank_details` ON invoices.bank_account = bank_details.id  WHERE invoices.is_valid<>'NO' AND invoices.to_user ='$id' ORDER BY DATE(invoices.invoice_date) DESC,TIME(invoices.invoice_date) DESC  ");


            $deal_sum_first = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`, SUM(deal.purchase_price) AS `total_value` FROM `deal` WHERE deal.first_party = '$id' ");
            $deal_sum_second = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`, SUM(deal.purchase_price) AS `total_value` FROM `deal` WHERE deal.second_party = '$id' ");

            $deal_counts = array('first_party_count' => $deal_sum_first['count'], 'first_party_sum' => $deal_sum_first['total_value'], 'second_party_count' => $deal_sum_second['count'], 'second_party_sum' => $deal_sum_second['total_value']);

            $created_by_data = $dbase->queryto_fetch_api("SELECT user.dp,customer.created_date,CONCAT(user.first_name,' ',user.last_name) AS `fullname` FROM `customer` LEFT JOIN `user` ON user.userID = customer.created_by WHERE customer.id='$id' ");
            $modified_by_data = $dbase->queryto_fetch_api("SELECT user.dp,customer.modified_date,CONCAT(user.first_name,' ',user.last_name) AS `fullname` FROM `customer` LEFT JOIN `user` ON user.userID = customer.modfied_by WHERE customer.id='$id' ");

// $dbase->checkAMLFull($id);
            $response = array(
                'created_by_data'=>$created_by_data,
                'modified_by_data'=>$modified_by_data,
                'parameters_done' => array_filter($param_done),
                'fund_source_risk' => $fund_source_risk,
                'percentage_risk' => round($percentage_risk),
                'data' => array_filter($customer),
                'expired_docs' => array_filter($expired_docs),
                'deal_count' => $deal_counts,
                'deals' => array_filter($whole_array),
                'docs' => array_filter($doc_loop),
                'alerts_array' => array_filter($alert_array),
                'nationality_data' => $nationality_data,
                'work_location_data' => $work_location_data,
                'current_resident_data' => $current_resident_data,
                'birth_place_data' => $birth_place_data,
                'bank' => array_filter($bank_details),
                'passport_validity' => array('validity' => $passport_validity, 'expiry' => $passport_status['expiry']),
                'id_validity' => array('validity' => $id_validity, 'expiry' => $emirates_id_status['expiry']),
                'invoices' => array_filter($invoices),
                'screening_risk' => $screen_doc,
                'screening_score' => $screening,
                'status' => 'success'

            );
        }
    }
}
echo json_encode($response);
