<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "LMS/db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;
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
$package_main = [];
$category = [];
$employees = [];
$branches = [];
$department = [];
$bucket = [];
$expense_type = [];
$expense_category = [];
$source_list=[];
$income_type=[];


if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);

    // check API Validity
    $api_n = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,user.userID,user.dp,user.first_name,user.last_name,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID=user_access_log.userID WHERE user_access_log.token='$key' ");
    if ($api_n['count'] == 1) {
        $cUser = $api_n['userID'];



        if (isset($data->list)) {

            $list = json_decode($data->list, true);

            if (in_array('department', $list)) {
                $department = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='department'  ");
            }
            if (in_array('bucket', $list)) {
                $bucket = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='bucket'  ");
            }

            if (in_array('expense_type', $list)) {
                $expense_type = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='expense_type'  ");
            }
            if (in_array('expense_category', $list)) {
                $expense_category = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='expense_category'  ");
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
                $agent = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `full_name` ,user.first_name,user.last_name,user.id ,user.userID,agent.commission_percentage FROM `user` LEFT JOIN `agent` ON agent.userID = user.id  ORDER BY user.first_name ASC ");
            }
            if (in_array('seniors', $list)) {
                $seniors = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `full_name`,user.first_name,user.last_name, user.userID FROM `user`  WHERE user.position='senior' ORDER BY user.first_name ASC ");
            }
            if (in_array('admin', $list)) {
                $admin = $dbase->queryToWhile_2("SELECT `first_name`,`last_name`, `userID`,`id`, CONCAT(first_name, ' ', last_name) AS `full_name` FROM `user` WHERE `status`<>'DEA' AND `rank`<'4' ORDER BY `first_name` ASC ");
            }
            if (in_array('employees', $list)) {
                $employees = $dbase->queryToWhile_2("SELECT `dp`,`first_name`,`last_name`, `userID`,`id`,`department`, CONCAT(first_name, ' ', last_name) AS `full_name` FROM `user` WHERE `id` <> '' ");
            }
            if (in_array('community', $list)) {
                $community = $dbase->queryToWhile_2("SELECT `id`, `name`, `slug` FROM `_datatypes` WHERE `type`='community' ORDER BY `name` ASC ");
            }
            if (in_array('developer', $list)) {
                $developer = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='developer' ORDER BY `name` ASC ");
            }
            if (in_array('project', $list)) {
                $project = $dbase->queryToWhile_2("SELECT `id`, `title` FROM `project` ORDER BY `title` ASC ");
            }
            if (in_array('external_agent', $list)) {
                $external_agents = $dbase->queryToWhile_2("SELECT `id`, `name`,`address`,`phone`,`email`,`phone` AS `phone_1` FROM `external_user`  WHERE `type`='agent' ORDER BY `name` ASC ");
            }
            if (in_array('external_referral', $list)) {
                $external_referral = $dbase->queryToWhile_2("SELECT `id`, `name`,`address`,`phone`,`email`,`phone` AS `phone_1` FROM `external_user`  WHERE `type`='referral' ORDER BY `name` ASC ");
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
             $internal_agent = $dbase->queryToWhile_2("SELECT `phone` AS `phone_1` ,CONCAT(first_name, ' ', last_name) AS `name`,CONCAT(first_name, ' ', last_name) AS `full_name`,user.id,user.first_name,user.last_name, user.userID,agent.commission_percentage FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.status<>'DEA' ORDER BY user.first_name ASC ");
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
            if (in_array('category', $list)) {
                $category = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='category' ORDER BY `name` ASC ");
                error_log("Category data from _datatypes: " . print_r($category, true));
            }
            if (in_array('branches', $list)) {
                $branches = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='branch' ORDER BY `name` ASC ");
            }
            if (in_array('type', $list)) {
                $property_type = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='property_type' ORDER BY `name` ASC ");
            }
            if (in_array('package_main', $list)) {
                $package_main = $dbase->queryToWhile_2("SELECT `id`, `name` FROM `package_main` ORDER BY `name` ASC ");
            }
                        if (in_array('lead_source', $list)) {
                $source_list = $mbase->queryToWhile_2("SELECT `short`, `name` FROM `_source` ORDER BY `name` ASC ");
                $fy_query = '';
                if (isset($data->filter)) {
                    $filter = json_decode($data->filter, true);
                    if (isset($filter['fy']) && $filter['fy'] != '') {
                        $fy = mysqli_real_escape_string($tcon, $filter['fy']);
                        // Handle multiple financial years (comma-separated)
                        if (strpos($fy, ',') !== false) {
                            $fy_array = explode(',', $fy);
                            $fy_conditions = array();
                            foreach ($fy_array as $year) {
                                $year = trim($year);
                                if ($year != '') {
                                    $fy_conditions[] = "YEAR(deal_date) = '$year'";
                                }
                            }
                            if (!empty($fy_conditions)) {
                                $fy_query = " WHERE (" . implode(' OR ', $fy_conditions) . ") ";
                            }
                        } else {
                            $fy_query = " WHERE YEAR(deal_date) = '$fy' ";
                        }
                    }
                }
                $lead_source_counts = $dbase->queryToWhile_2("SELECT lead_source, COUNT(id) as deal_count FROM deal $fy_query GROUP BY lead_source");
                $lead_source_count_map = array();
                if (is_array($lead_source_counts)) {
                    foreach ($lead_source_counts as $row) {
                        if (isset($row['lead_source'])) {
                            $lead_source_count_map[$row['lead_source']] = (int)$row['deal_count'];
                        }
                    }
                }
                $lead_source_deal_count = array();
                if (is_array($source_list)) {
                    foreach ($source_list as $src) {
                        if (!isset($src['short'])) continue;
                        $count = isset($lead_source_count_map[$src['short']]) ? $lead_source_count_map[$src['short']] : 0;
                        $lead_source_deal_count[] = array(
                            'short' => $src['short'],
                            'name' => $src['name'],
                            'deal_count' => $count
                        );
                    }
                }
                usort($lead_source_deal_count, function($a, $b) {
                    if ($b['deal_count'] === $a['deal_count']) {
                        return strcmp($a['name'], $b['name']);
                    }
                    return $b['deal_count'] - $a['deal_count'];
                });
            }
            if (in_array('income_type', $list)) {
                $income_type = $dbase->queryToWhile_2("SELECT `id`, `name`,`slug` FROM `_datatypes` WHERE `type`='income_type' ORDER BY `name` ASC ");
            }


            $data_out = array('income_type'=>array_filter($income_type),'source_list'=>array_filter($source_list),'expense_type' => array_filter($expense_type), 'expense_category' => array_filter($expense_category), 'bucket' => array_filter($bucket), 'department' => array_filter($department), 'branches' => array_filter($branches), 'package_main' => array_filter($package_main), 'employees' => array_filter($employees), 'category' => array_filter($category), 'groups' => array_filter($groups), 'external_other' => array_filter($external_other), 'leave_types' => array_filter($leave_types), 'developer' => array_filter($developer), 'doc_types' => array_filter($doc_types), 'corp_customer_doc_types' => array_filter($corp_customer_doc_types), 'seniors' => array_filter($seniors), 'bank_list' => array_filter($bank_list), 'industry' => array_filter($industry), 'employment_type' => array_filter($employment_type), 'admin' => array_filter($admin), 'type' =>  array_filter($property_type), 'community' =>  array_filter($community), 'project' => array_filter($project), 'agent' => array_filter($agent), 'external_agents' => array_filter($external_agents), 'external_referral' => array_filter($external_referral), 'internal_agent' => array_filter($internal_agent), 'customer' => array_filter($customer), 'country' => array_filter($country), 'indus_bank_accounts' => array_filter($indus_bank_accounts));
            if (isset($lead_source_deal_count)) {
                $data_out['lead_source_deal_count'] = array_filter($lead_source_deal_count);
            }
            $response = array('status' => 'success', 'data_out' => $data_out, 'CU' => $api_n);
        }
    }
}

echo json_encode(array_filter($response));
