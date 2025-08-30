<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$created_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


if (isset($_POST['APIKEY'])) {
    $key_ = mysqli_real_escape_string($tcon, $_POST['APIKEY']);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];

        if (isset($_POST['customer_data'])) {
            $filter = json_decode($_POST['customer_data']);


            if (isset($filter->first_name)) {



                $id = $filter->id;
                $ref_number = (isset($filter->ref_number) && $filter->ref_number != '') ? $filter->ref_number : '';
                if ($ref_number != '') {



                    $first_name = (isset($filter->first_name) && $filter->first_name != '') ? $filter->first_name : '';
                    $middle_name = (isset($filter->middle_name) && $filter->middle_name != '') ? $filter->middle_name : '';
                    $last_name = (isset($filter->last_name) && $filter->last_name != '') ? $filter->last_name : '';
                    $email_1 = (isset($filter->email_1) && $filter->email_1 != '') ? $filter->email_1 : '';
                    $email_2 = (isset($filter->email_2) && $filter->email_2 != '') ? $filter->email_2 : '';
                    $phone_1 = (isset($filter->phone_1) && $filter->phone_1 != '') ? $filter->phone_1 : '';
                    $phone_2 = (isset($filter->phone_2) && $filter->phone_2 != '') ? $filter->phone_2 : '';
                    $mobile_1 = (isset($filter->mobile_1) && $filter->mobile_1 != '') ? $filter->mobile_1 : '';
                    $mobile_2 = (isset($filter->mobile_2) && $filter->mobile_2 != '') ? $filter->mobile_2 : '';
                    $nationality = (isset($filter->nationality) && $filter->nationality != '') ? $filter->nationality : '';
                    $date_of_birth = (isset($filter->date_of_birth) && $filter->date_of_birth != '') ? $filter->date_of_birth : '';
                    $country_of_birth = (isset($filter->country_of_birth) && $filter->country_of_birth != '') ? $filter->country_of_birth : '';
                    $birth_place = (isset($filter->birth_place) && $filter->birth_place != '') ? $filter->birth_place : '';
                    $work_location = (isset($filter->work_location) && $filter->work_location != '') ? $filter->work_location : '';
                    $address_1 = (isset($filter->address_1) && $filter->address_1 != '') ? $filter->address_1 : '';
                    $address_2 = (isset($filter->address_2) && $filter->address_2 != '') ? $filter->address_2 : '';
                    $address_3 = (isset($filter->address_3) && $filter->address_3 != '') ? $filter->address_3 : '';
                    $zip_code = (isset($filter->zip_code) && $filter->zip_code != '') ? $filter->zip_code : '';
                    $emirates = (isset($filter->emirates) && $filter->emirates != '') ? $filter->emirates : '';
                    $fax = (isset($filter->fax) && $filter->fax != '') ? $filter->fax : '';
                    $current_employer = (isset($filter->current_employer) && $filter->current_employer != '') ? $filter->current_employer : '';
                    $profession = (isset($filter->profession) && $filter->profession != '') ? $filter->profession : '';
                    $occupation = (isset($filter->occupation) && $filter->occupation != '') ? $filter->occupation : '';
                    $residential_status = (isset($filter->residential_status) && $filter->residential_status != '') ? $filter->residential_status : '';
                    $gender = (isset($filter->gender) && $filter->gender != '') ? $filter->gender : '';
                    $corporate_type = (isset($filter->corporate_type) && $filter->corporate_type != '') ? $filter->corporate_type : '';
                    $invoice_name = (isset($filter->invoice_name) && $filter->invoice_name != '') ? $filter->invoice_name : '';

                    $TRN = (isset($filter->TRN) && $filter->TRN != '') ? $filter->TRN : '';
                    // bank details
                    $account_number = (isset($filter->account_number) && $filter->account_number != '') ? $filter->account_number : '';
                    $account_name = (isset($filter->account_name) && $filter->account_name != '') ? $filter->account_name : '';
                    $bank_name = (isset($filter->bank_name) && $filter->bank_name != '') ? $filter->bank_name : '';
                    $branch_name = (isset($filter->branch_name) && $filter->branch_name != '') ? $filter->branch_name : '';
                    $iban_number = (isset($filter->iban_number) && $filter->iban_number != '') ? $filter->iban_number : '';
                    $swift = (isset($filter->swift) && $filter->swift != '') ? $filter->swift : '';
                    $type_currency_account = (isset($filter->type_currency_account) && $filter->type_currency_account != '') ? $filter->type_currency_account : '';
                    $account_type = (isset($filter->account_type) && $filter->account_type != '') ? $filter->account_type : '';
                    $customer_type = (isset($filter->customer_type) && $filter->customer_type != '') ? $filter->customer_type : 'customer';


                    $pc_name = (isset($filter->pc_name) && $filter->pc_name != '') ? $filter->pc_name : '';
                    $pc_phone = (isset($filter->pc_phone) && $filter->pc_phone != '') ? $filter->pc_phone : '';
                    $pc_email = (isset($filter->pc_email) && $filter->pc_email != '') ? $filter->pc_email : '';
                    $pc_company = (isset($filter->pc_company) && $filter->pc_company != '') ? $filter->pc_company : '';


                    if ($customer_type == 'individual') {
                        $corporate_type = '';
                        $invoice_name = '';
                    }


                    $risk_return = '';
                    // if ($nationality != '' or $country_of_birth != '') {
                    //     $country_of_birth_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$country_of_birth' ");
                    //     $nationality_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
                    //     $risk_return = $dbase->checkRisk($nationality_data, $country_of_birth_data);
                    // }


                    $mode = (isset($filter->mode) && $filter->mode != '') ? $filter->mode : 'add';
                    $draft_final = $dbase->checkDraft($filter);


                    if ($first_name != '') {

                        if ($mode == 'add') {
                            $check_ref = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` WHERE `id` = '$id'  ");

                            if ($check_ref['count'] == 0) {
                                $customer_insert_ID = $dbase->execute_return_id("INSERT INTO `customer` (`birth_place`, `work_location`,`ref_number`,`first_name`, `middle_name`, `last_name`, `gender`, `date_of_birth`, `place_of_birth`, `nationality`, `address_1`, `address_2`, `address_3`, `zip_code`, `emirates`, `mobile_1`, `mobile_2`, `phone_1`, `phone_2`, `fax`, `email`, `email_2`, `country_of_birth`, `profession`, `occupation`, `residential_status`, `created_date`, `created_by`, `modified_date`, `modfied_by`, `customer_status`,`TRN`,`current_employer`,`invoice_name`,`corporate_type`,`customer_type`) VALUES ('$birth_place','$work_location','$ref_number','$draft_final','$first_name','$middle_name','$last_name','$gender','$date_of_birth','$place_of_birth','$nationality','$address_1','$address_2','$address_3','$zip_code','$emirates','$mobile_1','$mobile_2','$phone_1','$phone_2','$fax','$email_1','$email_2','$country_of_birth','$profession','$occupation','$residential_status','$created_date','$cUser','$created_date','$cUser','ACT','$TRN','$current_employer','$invoice_name','$corporate_type','$customer_type')");

                                if ($account_number != '' and $account_name != '' and $bank_name != '') {
                                    $dbase->execute("INSERT INTO `bank_details` (`work_location`,`birth_place`,`customerID`,`user_type`, `account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`)VALUES('$work_location','$birth_place','$customer_insert_ID','customer','$account_number','$account_name','$bank_name','$branch_name','$iban_number','$swift','$type_currency_account','$account_type') ");
                                }

                                $final_array = array(
                                    'customer_type' => $customer_type,
                                    'date_of_birth' => $date_of_birth,
                                    'first_name' => $first_name,
                                    'gender' => $gender,
                                    'id' => $customer_insert_ID,
                                    'last_name' => $last_name,
                                    'middle_name' => $middle_name,
                                    'name' => $first_name,
                                    'nationality' => $nationality,
                                    'occupation' => $occupation
                                );

                                if ($customer_type == 'corporate' and $pc_name != '' and ($pc_phone != '' or $pc_email != '')) {
                                    $dbase->execute("INSERT INTO `contact_person` (`name`,`phone`,`email`,`company`,`customerID`,`created_by`,`created_date`)VALUES('$pc_name','$pc_phone','$pc_email','$pc_company','$customer_insert_ID') ");
                                }
                                $response = array('message' => 'Customer added successfully', 'status' => 'success', 'customer' => $final_array);
                            }
                        } else if ($mode == 'edit') {


                            $dbase->execute("UPDATE `customer` SET `first_name`='$first_name', `middle_name`='$middle_name', `last_name`='$last_name', `gender`='$gender', `date_of_birth`='$date_of_birth', `place_of_birth`='$place_of_birth', `nationality`='$nationality', `address_1`='$address_1', `address_2`='$address_2', `address_3`='$address_3', `zip_code`='$zip_code', `emirates`='$emirates', `mobile_1`='$mobile_1', `mobile_2`='$mobile_2', `phone_1`='$phone_1', `phone_2`='$phone_2', `fax`='$fax', `email`='$email_1', `email_2`='$email_2', `country_of_birth`='$country_of_birth', `profession`='$profession', `occupation`='$occupation', `residential_status`='$residential_status', `modified_date`='$created_date', `modfied_by`='$cUser', `customer_status`='ACT',`TRN`='$TRN',`current_employer`='$current_employer',`corporate_type`='$corporate_type',`invoice_name`='$invoice_name',`customer_type`='$customer_type' WHERE `id`='$id' ");

                            $check_bank = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `bank_details` WHERE `customerID` ='$id' ");
                            if ($check_bank['count'] == 0) {
                                $dbase->execute("INSERT INTO `bank_details` (`customerID`, `account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`)VALUES('$id','$account_number','$account_name','$bank_name','$branch_name','$iban_number','$swift','$type_currency_account','$account_type') ");
                            } else {
                                $dbase->execute("UPDATE `bank_details` SET  `account_number`='$account_number', `account_name`='$account_name', `bank_name`='$bank_name', `branch_name`='$branch_name', `iban_number`='$iban_number', `swift`='$swift', `type_currency_account`='$type_currency_account', `account_type`='$account_type' WHERE `customerID`='$id' ");
                            }

                            if ($customer_type == 'corporate' and $pc_name != '' and ($pc_phone != '' or $pc_email != '')) {
                                $dbase->execute("INSERT INTO `contact_person` (`name`,`phone`,`email`,`company`,`customerID`,`created_by`,`created_date`)VALUES('$pc_name','$pc_phone','$pc_email','$pc_company','$id') ");
                            }

                            $score =  $dbase->checkScore($id);

                            $response = array('message' => 'Task added successfully', 'status' => 'success', 'id' => $id);
                        }
                    } else {
                        $response = array('message' => 'Please enter all the mandatory fields', 'status' => 'fail');
                    }
                }
            }
        }
    }
}

echo json_encode($response);
