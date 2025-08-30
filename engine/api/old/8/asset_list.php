<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


$data = json_decode(file_get_contents("php://input"));
$response = array('status' => 'FAIL');
$property_type = [];
$community = [];
$agent = [];
$project = [];
$external_agents = [];
$external_referral = [];
$internal_agent = [];
$admin = [];
$customer = [];
$employment_type = [];
$industry = [];
$country = [];
$bank_list = [];
$indus_bank_accounts = [];
$seniors = [];
$corp_customer_doc_types = [];
$doc_types = [];
$developer = [];
$leave_types = [];
$external_other = [];
$groups = [];

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);

    // check API Validity 
    $api_n = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,user.userID,user.dp,user.first_name,user.last_name,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID=user_access_log.userID WHERE user_access_log.token='$key' ");
    if ($api_n['count'] == 1) {
        $cUser = $api_n['userID'];



        if (isset($data->list)) {

            $list = json_decode($data->list, true);


            if (in_array('type', $list)) {
                $property_type = $dbase->queryToWhile_2("SELECT `name`, `slug`, `short` FROM `_property_type` WHERE `status`='0' ORDER BY `name` ASC ");
            }
            if (in_array('corp_customer_doc_types', $list)) {
                $corp_customer_doc_types = $dbase->queryToWhile_2("SELECT `doc_for`, `type`, `category`, `slug`, `title`, `is_required` FROM `attachment_types` WHERE `doc_for`='customer' AND `type`='corp' ORDER BY `title` ASC ");
            }
            if (in_array('bank_list', $list)) {
                $bank_list = $dbase->queryToWhile_2("SELECT `name`, `id` FROM `_bank_list` ORDER BY `name` ASC ");
            }
            if (in_array('country', $list)) {
                $country = $dbase->queryToWhile_2("SELECT `id`, `iso`, `name`, `nicename`, `iso3`, `numcode`, `phonecode`, `country_score`, `risk_score`, `risk_rating` FROM `_country` ORDER BY `name` ASC ");
            }
            if (in_array('agent', $list)) {
                $agent = $dbase->queryToWhile_2("SELECT user.first_name,user.last_name, user.userID,agent.commission_percentage FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.status<>'1' AND user.rank='4' ORDER BY user.first_name ASC ");
            }
            if (in_array('seniors', $list)) {
                $seniors = $dbase->queryToWhile_2("SELECT user.first_name,user.last_name, user.userID FROM `user`  WHERE user.position='senior' ORDER BY user.first_name ASC ");
            }
            if (in_array('admin', $list)) {
                $admin = $dbase->queryToWhile_2("SELECT `first_name`,`last_name`, `userID` FROM `user` WHERE `status`<>'1' AND `rank`<'4' ORDER BY `first_name` ASC ");
            }
            if (in_array('community', $list)) {
                $community = $dbase->queryToWhile_2("SELECT `id`, `title`, `slug` FROM `community` WHERE `status`='G' ORDER BY `title` ASC ");
            }
            if (in_array('developer', $list)) {
                $developer = $dbase->queryToWhile_2("SELECT `id`, `title` FROM `developer` WHERE `status`='G' ORDER BY `title` ASC ");
            }
            if (in_array('project', $list)) {
                $project = $dbase->queryToWhile_2("SELECT `id`, `title` FROM `project` ORDER BY `title` ASC ");
            }
            if (in_array('external_agent', $list)) {
                $external_agents = $dbase->queryToWhile_2("SELECT `id`, `name`,`address`,`phone`,`email` FROM `external_user`  WHERE `type`='agent' ORDER BY `name` ASC ");
            }
            if (in_array('external_referral', $list)) {
                $external_referral = $dbase->queryToWhile_2("SELECT `id`, `name`,`address`,`phone`,`email` FROM `external_user`  WHERE `type`='referral' ORDER BY `name` ASC ");
            }
            if (in_array('external_other', $list)) {
                $external_other = $dbase->queryToWhile_2("SELECT `id`, `name`,`address`,`phone`,`email` FROM `external_user`  WHERE `type`='other' ORDER BY `name` ASC ");
            }
            if (in_array('industry', $list)) {
                $industry = $dbase->queryToWhile_2("SELECT `id`, `title`, `risk_score` FROM `_industry` ORDER BY `title` ASC ");
            }
            if (in_array('employment_type', $list)) {
                $employment_type = $dbase->queryToWhile_2("SELECT `id`, `title`, `risk_score`, `risk_rating` FROM `_employment_type` ORDER BY `title` ASC ");
            }
            if (in_array('internal_agent', $list)) {
                $internal_agent = $dbase->queryToWhile_2("SELECT user.id,user.first_name,user.last_name, user.userID,agent.commission_percentage FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.status<>'DEA' AND user.rank='4' ORDER BY user.first_name ASC ");
            }
            if (in_array('indus_bank_accounts', $list)) {
                $indus_bank_accounts = $dbase->queryToWhile_2("SELECT `id`, `customerID`, `user_type`, `account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `user_type`='indus' ");
            }
            if (in_array('customer', $list)) {
                $customer = $dbase->queryToWhile_2("SELECT customer.id,customer.ref_number,customer.name,customer.customer_type,customer.date_of_birth,customer.nationality,customer.address_1,customer.address_2,customer.phone_1,customer.profile_completion FROM `customer` WHERE customer.id <> '' ORDER BY customer.name ASC ");
            }
            if (in_array('doc_types', $list)) {
                $doc_types = $dbase->queryToWhile_2("SELECT `doc_for`, `type`, `category`, `slug`, `title`, `is_required` FROM `attachment_types` ");
            }
            if (in_array('leave_types', $list)) {
                $leave_types = $dbase->queryToWhile_2("SELECT `id`, `title`, `slug`, `max` FROM `leave_types` WHERE `status`=0 ");
            }
            if (in_array('groups', $list)) {
                $groups = $dbase->queryToWhile_2("SELECT `id`, `name`, `slug` FROM `task_group`  ");
            }
            


            $data_out = array('groups' => array_filter($groups), 'external_other' => array_filter($external_other), 'leave_types' => array_filter($leave_types), 'developer' => array_filter($developer), 'doc_types' => array_filter($doc_types), 'corp_customer_doc_types' => array_filter($corp_customer_doc_types), 'seniors' => array_filter($seniors), 'bank_list' => array_filter($bank_list), 'industry' => array_filter($industry), 'employment_type' => array_filter($employment_type), 'admin' => array_filter($admin), 'type' =>  array_filter($property_type), 'community' =>  array_filter($community), 'project' => array_filter($project), 'agent' => array_filter($agent), 'external_agents' => array_filter($external_agents), 'external_referral' => array_filter($external_referral), 'internal_agent' => array_filter($internal_agent), 'customer' => array_filter($customer), 'country' => array_filter($country), 'indus_bank_accounts' => array_filter($indus_bank_accounts));
            $response = array('status' => 'success', 'data_out' => $data_out, 'CU' => $api_n);
        }
    }
}

echo json_encode(array_filter($response));
