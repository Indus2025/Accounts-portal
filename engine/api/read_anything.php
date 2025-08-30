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
$current_year = date("Y");

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.company, user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");

        $cUser = $api_row['userID'];
        $cCompany = $api_row['company'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->mode)) {
                if ($filter->mode == 'search_customer') {


                    $items_ = $dbase->queryToWhile_2("SELECT customer.id,DATE(customer.date_of_birth) AS `dob` ,customer.address_1,customer.name AS `name` ,customer.phone_1,customer.email,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.gender,customer.address_2 FROM `customer` WHERE customer.id <>'' " . $keyw_query . " ");
                    $customer_whole = [];
                    $temp = [];
                    foreach (array_filter($items_) as $item_key => $item) {
                        $id =  $item['id'];
                        $passport = $dbase->queryto_fetch_api("SELECT `id`, `doc_for`, `refID`, `doc_type`, `doc_number`, `doc_issued_date`, `doc_expiry_date`, `doc_issued_authority`, `doc_issued_country`, `note`, `file_1`, `verified_by`, `verified_date`, `created_by`, `created_date`, `updated_user_type` FROM `attachments`  WHERE `refID`='$id' AND `doc_for`='customer' AND `doc_type`='passport'  ");



                        $temp = array(
                            'passport' => isset($passport['doc_number']) ? $passport['doc_number'] : '',
                            'dob' => $item['dob'],
                            'name' => $item['name'],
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



                if ($filter->mode == 'view_current_user') {

                    $user_data = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name,user.dp,user.color,user.userID,user.job,user.type,user.company,user.email,user.rank,user.id FROM `user` WHERE user.userID = '$cUser' ");
                    $response = array('user' => $user_data, 'status' => 'success');
                }

                if ($filter->mode == 'check_customer_name' and isset($filter->name)) {
                    $name = mysqli_real_escape_string($tcon, $filter->name);
                    $check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` WHERE `name` = '$name' ");
                    $validity = true;
                    if ($check['count'] > 0) {
                        $validity = false;
                    }
                    $response = array('validity' => $validity, 'status' => 'success');
                }

                if ($filter->mode == 'last_customer_id') {
                    $id_check = $dbase->queryto_fetch_api("SELECT MAX(`id`) AS `maxid` FROM `customer` ");
                    $mxid = $id_check['maxid'];
                    $response = array('last_customer_id' => $mxid, 'status' => 'success');
                }
                if ($filter->mode == 'customer_count') {
                    $id_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `customer` ");
                    $mxid = $id_check['count'];
                    $response = array('last_customer_id' => $mxid, 'status' => 'success');
                }
                if ($filter->mode == 'deal_count') {
                    $id_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` ");
                    $mxid = $id_check['count'];
                    $response = array('deal_count' => $mxid, 'status' => 'success');
                }

                if ($filter->mode == 'validate_password' and isset($filter->password)) {

                    $password = mysqli_real_escape_string($tcon, $filter->password);
                    $password_md5 =  md5($password);
                    $password_check = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `user_login` WHERE `userID`='$cUser' AND `password`='$password_md5' ");
                    $validity = 'NO';
                    if ($password_check['count'] == 1) {
                        $validity = 'YES';
                    }
                    $response = array('validity' => $validity, 'status' => 'success');
                }



                if ($filter->mode == 'last_deal_id') {
                    $id_check = $dbase->queryto_fetch_api("SELECT MAX(`id`) AS `maxid` FROM `deal` ");
                    if (isset($id_check['maxid'])) {
                        $mxid = $id_check['maxid'];
                    } else {
                        $mxid = 1;
                    }
                    $response = array('last_deal_id' => $mxid, 'status' => 'success');
                }


                if ($filter->mode == 'get_next_deal_id' and isset($filter->fy)) {
                    $fy = mysqli_real_escape_string($tcon, $filter->fy);
                    if($cCompany=='indus-speciality'){ 
                    $obj = $dbase->getNextDealIDNew($fy,$cCompany);
                    }
                    if($cCompany=='indus'){
                    $obj = $dbase->getNextDealID($fy);
                    }
                    $response = array( 'c'=>$cCompany, 'next_id' => $obj['next_id'], 'status' => 'success', 'new_ref' => $obj['new_ref']);
                }



                if ($filter->mode == 'get_lms_connection') {

                    $connect_data = $dbase->queryto_fetch_api("SELECT user_connect.userID,user.userID,user.id,user_connect.appID FROM `user` LEFT JOIN `user_connect` ON user_connect.masterID=user.userID WHERE user.userID = '$cUser' AND user_connect.appName='LMS' ");
                    $response = array('lms_connect' => $connect_data, 'status' => 'success');
                }


                if ($filter->mode == 'customer_check_duplicate' and isset($filter->type) and isset($filter->value) and isset($filter->action)) {
                    $type = mysqli_real_escape_string($tcon, $filter->type);
                    $value = mysqli_real_escape_string($tcon, $filter->value);
                    $action = mysqli_real_escape_string($tcon, $filter->action);
                    $query_final = '';
                    $query_part = '';
                    $loop = [];
                    $find_query = array('count' => 0);
                    if ($action == 'add') {
                        if ($type == 'phone') {
                            $value_ = preg_replace('/\D/', '', $value);
                            $phone = ltrim($value_, '0');
                            $query_part = " AND ( `phone_1` LIKE '%" . $phone . "%' OR `phone_2` LIKE '%" . $phone . "%' )  ";
                        }
                        if ($type == 'email') {
                            $query_part = " AND ( customer.email LIKE '%" . $value . "%' OR customer.email_2 LIKE '%" . $value . "%' ) ";
                        }
                        if ($query_part != '') {
                            $query_final = " SELECT COUNT(*) AS `count`,`name`,`phone_1`,`email`,`phone_2`,`email_2` FROM `customer` WHERE `id`<>'' " . $query_part;
                        }
                    }
                    if ($action == 'edit' and isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        if ($type == 'phone') {
                            $value_ = preg_replace('/\D/', '', $value);
                            $phone = ltrim($value_, '0');
                            $query_part = "  ( `phone_1` LIKE '%" . $phone . "%' OR `phone_2` LIKE '%" . $phone . "%' ) AND `id`<>'$id' ";
                        }
                        if ($type == 'email') {
                            $query_part = "  ( customer.email LIKE '%" . $value . "%' OR customer.email_2 LIKE '%" . $value . "%' ) AND `id`<>'$id' ";
                        }
                        if ($query_part != '') {
                            $query_final = " SELECT COUNT(*) AS `count`,`name`,`phone_1`,`email`,`phone_2`,`email_2` FROM `customer` WHERE " . $query_part;
                        }
                    }
                    if ($query_final != '') {
                        $loop = $dbase->queryToWhile_2($query_final);
                        $count = $dbase->queryto_fetch_api($query_final);
                    }
                    $response = array('loop' => array_filter($loop), 'count' => $count['count'], 'status' => 'success');
                }


                if ($filter->mode == 'cash_adv_details' and isset($filter->id)) {

                    $id = mysqli_real_escape_string($tcon, $filter->id);
                    $user_main = $id;

                    $outstanding = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `pending` FROM `cash_request` WHERE `userID`='$user_main' ");
                    $last_request = $dbase->queryto_fetch_api("SELECT DATE(`created_date`) AS `created_date` ,`id`,`reason`,`status`,COUNT(*) AS `count` FROM `cash_request` WHERE `userID`='$user_main' ORDER BY `created_date` DESC LIMIT 1");
                    $before = 'NO';
                    if (isset($last_request['created_date'])) {
                        $before = $dbase->dateDiffer($last_request['created_date'], $full_date);
                    }

                    $response = array(
                        'status' => 'success',
                        'outstanding' => $outstanding['pending'],
                        'last_request' => $last_request,
                        'before' => $before,
                        'CU' => $api_row,
                        'request_count' => $last_request['count']
                    );
                }



                if ($filter->mode == 'view_leave_details') {

                    $id = mysqli_real_escape_string($tcon, $filter->id);

                    $leave_details = $dbase->queryto_fetch_api("SELECT leave_types.title,leave_request.comment,leave_request.id, leave_request.requested_by, leave_request.requested_date, leave_request.leave_type, leave_request.status, leave_request.from_date, leave_request.to_date, leave_request.reason, leave_request.taken_from, leave_request.rejoin_date, leave_request.is_staff_signed, leave_request.manager, leave_request.manager_approval, leave_request.manager_approved_date, leave_request.hr_approval, leave_request.hr_approved_date, leave_request.is_ticket_booked, leave_request.medical, leave_request.modified_date, leave_request.modified_by FROM `leave_request` LEFT JOIN `leave_types` ON leave_types.slug = leave_request.leave_type WHERE leave_request.id='$id' ");

                    $requestID = $leave_details['id'];
                    $requested_by = $leave_details['requested_by'];
                    $manager = $leave_details['manager'];
                    $leave_type = $leave_details['leave_type'];
                    $employee_data = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name,user.job,user.branch,user.emp_id FROM `user` WHERE `userID`='$requested_by' ");
                    $manager_data = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE `userID`='$manager' ");
                    $days_ = $dbase->dateDiffer($leave_details['from_date'], $leave_details['to_date']);
                    $days = $days_['d'] + 1;

                    $history = $dbase->queryToWhile_2("SELECT leave_types.title,leave_request.comment,leave_request.id, leave_request.requested_by, leave_request.requested_date, leave_request.leave_type, leave_request.status, leave_request.from_date, leave_request.to_date, leave_request.reason, leave_request.taken_from, leave_request.rejoin_date, leave_request.is_staff_signed, leave_request.manager, leave_request.manager_approval, leave_request.manager_approved_date, leave_request.hr_approval, leave_request.hr_approved_date, leave_request.is_ticket_booked, leave_request.medical, leave_request.modified_date, leave_request.modified_by FROM `leave_request` LEFT JOIN `leave_types` ON leave_types.slug = leave_request.leave_type WHERE leave_request.requested_by='$requested_by' AND leave_request.leave_type='$leave_type' AND YEAR(leave_request.requested_date)='$current_year'  ");

                    $response = array('history' => array_filter($history), 'manager_data' => $manager_data, 'employee_data' => $employee_data, 'leave_details' => $leave_details, 'status' => 'success', 'days' => $days, 'CU' => $api_row);
                }


                if ($filter->mode == 'deal_parties') {
                    if (isset($filter->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $filter->dealID);
                        $customers_list_fp1 = $dbase->queryToWhile_2("SELECT customer.id,customer.name,customer.phone_1,customer.TRN,customer.address_1,customer.address_2 FROM `deal` LEFT JOIN  `customer` ON deal.first_party = customer.id WHERE deal.id ='$dealID' ");
                        $customers_list_fp2 = $dbase->queryToWhile_2("SELECT customer.id,customer.name,customer.phone_1,customer.TRN,customer.address_1,customer.address_2 FROM `deal` LEFT JOIN  `customer` ON deal.second_party = customer.id WHERE deal.id ='$dealID' ");
                        $join_party = $dbase->queryToWhile_2("SELECT customer.id,customer.name,customer.phone_1,customer.TRN,customer.address_1,customer.address_2 FROM `joint_party` LEFT JOIN  `customer` ON joint_party.userID = customer.id WHERE joint_party.dealID ='$dealID' ");

                        $other_user_data = [];
                        if (isset($filter->type)) {
                            $type = $filter->type;
                            if ($type == 'edit') {
                                $invoiceID = mysqli_real_escape_string($tcon, $filter->invoiceID);
                                $invoice_data = $dbase->queryto_fetch_api("SELECT invoices.to_user FROM `invoices` WHERE invoices.id='$invoiceID' ");
                                $user_id = $invoice_data['to_user'];
                                $other_user_data = $dbase->queryToWhile_2("SELECT external_user.id,external_user.name,external_user.phone AS `phone_1` FROM `external_user` WHERE external_user.id ='$user_id' ");
                            }
                        }

                        $all_parties = array_merge(
                            array_filter($customers_list_fp1),
                            array_filter($customers_list_fp2),
                            array_filter($join_party),
                            array_filter($other_user_data)
                        );

                        $response = array('list' => array_filter($all_parties), 'status' => 'success');
                    }
                }


                if ($filter->mode == 'check_leave') {
                    if (isset($filter->userID) and isset($filter->leave_type)) {

                        $userID = mysqli_real_escape_string($tcon, $filter->userID);
                        $leave_type = mysqli_real_escape_string($tcon, $filter->leave_type);

                        $leave_details = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,  `id`, `requested_by`, `requested_date`, `leave_type`, `status`, `from_date`, `to_date`, `reason`, `taken_from`, `rejoin_date`, `manager`, `manager_approval`, `manager_approved_date`, `hr_approval`, `hr_approved_date`,  `medical`, `modified_date`, `modified_by` FROM `leave_request` WHERE `status` = 'APPROVED' AND  `requested_by`='$userID' AND `leave_type`='$leave_type' AND YEAR(`requested_date`)='$current_year' ");

                        $response = array('leave_details' => $leave_details, 'status' => 'success');
                    }
                }



                if ($filter->mode == 'view_customer') {
                    $id = mysqli_real_escape_string($tcon, $filter->id);
                    $customer_data = $dbase->queryto_fetch_api("SELECT customer.city,customer.zip,customer.current_resident,customer.current_employer,customer.birth_place,customer.work_location,customer.premium,customer.fund_source,customer.emirate,customer.is_resident,_industry.risk_score AS `industry_risk` ,_employment_type.risk_score AS `employment_risk` ,_employment_type.title AS `employment_title` ,_industry.title AS `industry_title` ,_country.risk_rating,_country.risk_score AS `country_risk`,customer.employment_type,customer.industry,customer.ref_number,customer.trn,customer.email,customer.phone_2,customer.initial,customer.designation,customer.address_2,customer.address_1,customer.name ,customer.phone_1,customer.email_2,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.gender FROM `customer` LEFT JOIN `_employment_type` ON _employment_type.id = customer.employment_type LEFT JOIN `_industry` ON _industry.id = customer.industry LEFT JOIN `_country` ON _country.iso = customer.nationality WHERE customer.id='$id' ");
                    $attachments_list = $dbase->queryToWhile_2("SELECT attachments.file_format,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='customer' AND attachments.refID='$id' GROUP BY  attachments.id ");
                    $bank_accounts = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='customer' ");

                    $work_location = $customer_data['work_location'];
                    $work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");
                    $work_risk = isset($work_location_data['risk_score']) ? $work_location_data['risk_score'] : 0;

                    $birth_place = $customer_data['birth_place'];
                    $birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");
                    $birth_risk = isset($birth_place_data['risk_score']) ? $birth_place_data['risk_score'] : 0;


                    $current_resident = $customer_data['current_resident'];
                    $current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");
                    $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 0;

                    $fund_source = 'other';
                    if (isset($customer_data['fund_source']) and $customer_data['fund_source'] != '') {
                        $fund_source = $customer_data['fund_source'];
                    }
                    $fund_source_risk = $dbase->fundSourceScore($fund_source);
                    $screening = 0;
                    $screen_doc = $dbase->queryto_fetch_api("SELECT attachments.screening  FROM `attachments` WHERE `refID` ='$id' AND attachments.doc_type='screening_report' ORDER BY DATE(`created_date`) DESC ,TIME(`created_date`) DESC ");
                    if (isset($screen_doc['screening']) and $screen_doc['screening'] != '') {
                        $screening = $dbase->screenScore($screen_doc['screening']);
                    }

                    $percentage_risk =  $dbase->calculateRisk(
                        $customer_data['country_risk'],
                        $customer_data['industry_risk'],
                        $customer_data['employment_risk'],
                        $resident_risk,
                        $birth_risk,
                        $work_risk,
                        $screening,
                        $fund_source_risk
                    );

                    $contacting_person = $dbase->queryto_fetch_api("SELECT `name`,`email`,`phone`,`company`  FROM `contacting_person` WHERE `customerID` ='$id' ORDER BY DATE(`created_date`) DESC ,TIME(`created_date`) DESC LIMIT 1 ");
                    // checking whats missing
                    $customer_type = $customer_data['customer_type'];
                    $attachment_type_loop = $dbase->queryToWhile_2("SELECT attachment_types.is_required,attachment_types.slug,attachment_types.title,attachment_types.type  FROM `attachment_types` WHERE attachment_types.doc_for='customer' AND attachment_types.type = '$customer_type' ");
                    $missing_array = [];
                    foreach (array_filter($attachment_type_loop) as $aty_key => $aty_value) {

                        $aty_slug = $aty_value['slug'];
                        $exi = $dbase->searchForId($aty_slug, $attachments_list);
                        $tmp = [];
                        if ($exi == 'NO') {
                            $tmp = array('title' => $aty_value['title'], 'type' => $aty_value['type'], 'slug' => $aty_value['slug'], 'message' => $aty_value['title'] . " document is not uploaded", 'is_required' => $aty_value['is_required']);
                            array_push($missing_array, $tmp);
                        }
                    }

                    $response = array('missing_data' => array_filter($missing_array), 'contacting_person' => $contacting_person, 'CU' => $api_row, 'percentage_risk' => $percentage_risk, 'data' => $customer_data, 'status' => 'success', 'attachments_list' => array_filter($attachments_list), 'bank_accounts' => array_filter($bank_accounts));
                }

                if ($filter->mode == 'check-completion') {
                    $id = mysqli_real_escape_string($tcon, $filter->id);
                    $dbase->checkScore($id);
                    $response = array('status' => 'success');
                }


                if ($filter->mode == 'deal_count_by_filter') {


                    $search_query = '';
                    $party_query = '';
                    $category_query = '';
                    $added_by_query = '';
                    $completion_query = '';

                    $dated_query = '';
                    $type_query = '';
                    $first_party_query = '';
                    $second_party_query = '';
                    $agent_query = '';
                    $agent_join = '';

                    $filter_data = $filter->ref;


                    if (isset($filter_data->p)) {
                        $party = mysqli_real_escape_string($tcon, $filter_data->p);
                        if ($party != '') {
                            $party_query = " AND ( deal.first_party = '$party' OR deal.second_party = '$party' ) ";
                        }
                    }

                    if (isset($filter_data->agent)) {
                        $agent = mysqli_real_escape_string($tcon, $filter_data->agent);
                        if ($agent != '') {
                            $agent_join = "LEFT JOIN `deal_internal_share` ON deal.id = deal_internal_share.dealID  ";
                            $agent_query = " AND deal_internal_share.agentID = '$agent' ";
                        }
                    }

                    if (isset($filter_data->first_party)) {
                        $first_party = mysqli_real_escape_string($tcon, $filter_data->first_party);
                        if ($first_party != '') {
                            $first_party_query = " AND deal.first_party = '$first_party' ";
                        }
                    }

                    if (isset($filter_data->second_party)) {
                        $second_party = mysqli_real_escape_string($tcon, $filter_data->second_party);
                        if ($second_party != '') {
                            $second_party_query = " AND deal.second_party = '$second_party' ";
                        }
                    }

                    if (isset($filter_data->added_by)) {
                        $added_by = mysqli_real_escape_string($tcon, $filter_data->added_by);
                        if ($added_by != '') {
                            $added_by_query = " AND ( deal.created_by = '$added_by') ";
                        }
                    }



                    if (isset($filter_data->type)) {
                        $type = mysqli_real_escape_string($tcon, $filter_data->type);
                        if ($type != '') {
                            $type_query = " AND ( deal.property_type = '$type') ";
                        }
                    }



                    if (isset($filter_data->start_date) and isset($filter_data->start_date)) {
                        $start_date = mysqli_real_escape_string($tcon, $filter_data->start_date);
                        $end_date = mysqli_real_escape_string($tcon, $filter_data->end_date);
                        if ($start_date != '' and $end_date != '') {
                            $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                        }
                    }

                    if (isset($filter_data->completion)) {
                        $completion = mysqli_real_escape_string($tcon, $filter_data->completion);
                        if ($completion != '') {
                            switch ($completion) {
                                case 'l30':
                                    $completion_query = " AND deal.completion < '30' ";
                                    break;
                                case 'b3050':
                                    $completion_query = " AND deal.completion>= '30' AND deal.completion < '50' ";
                                    break;
                                case 'b3050':
                                    $completion_query = " AND deal.completion>= '30' AND deal.completion < '50' ";
                                    break;
                                case 'b5075':
                                    $completion_query = " AND deal.completion>= '50' AND deal.completion < '75' ";
                                    break;
                                case 'a75':
                                    $completion_query = " AND deal.completion>=75 ";
                                    break;

                                default:
                                    $completion_query = '';
                                    break;
                            }
                        }
                    }

                    if (isset($filter_data->search)) {
                        $keyw = mysqli_real_escape_string($tcon, $filter_data->search);
                        if ($keyw != '') {
                            $search_query = " AND (  deal.location LIKE '%" . $keyw . "%' ) ";
                        }
                    }

                    if (isset($filter_data->category)) {
                        $category_combined = '';
                        if (is_array($filter_data->category)) {
                            $category_len = sizeof($filter_data->category);
                            if ($category_len > 0) {
                                for ($si = 0; $si < $category_len; $si++) {
                                    $category_combined .= "'" . $filter_data->category[$si] . "',";
                                }
                                $category_combined = rtrim($category_combined, ',');
                                $category_query = " AND deal.category IN ($category_combined) ";
                            }
                        } else {
                            $category_item = mysqli_real_escape_string($tcon, $filter_data->category);
                            $category_query = " AND deal.category = '$category_item' ";
                        }
                    }



                    $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` " . $agent_join . "  WHERE deal.id<>'' " . $search_query . " " . $party_query . " " . $category_query . " " . $added_by_query . " " . $completion_query . " " . $type_query . " " . $agent_query . " " . $first_party_query . " " . $second_party_query . " " . $dated_query . "  ");

                    $response = array('status' => 'success', 'data' => $count['count']);
                }




                if ($filter->mode == 'internal-sharing-data') {

                    if (isset($filter->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $filter->dealID);

                        $dummy_agents = $dbase->queryToWhile_2("SELECT user.dp,user.gender,user.first_name,user.last_name,deal_agent.dealID,deal_agent.agentID,deal_agent.created_date,deal_agent.modified_date,deal_agent.modified_by  FROM `deal_agent` LEFT JOIN `user` ON user.userID=deal_agent.agentID LEFT JOIN `agent` ON agent.userID = user.id WHERE deal_agent.dealID ='$dealID'  ");



                        $response = array(
                            'status' => 'success',
                            'dummy_agents' => array_filter($dummy_agents)
                        );
                    }
                }





                if ($filter->mode == 'get-active-package') {

                    if (isset($filter->dealID) and isset($filter->agent)) {
                        $agent = mysqli_real_escape_string($tcon, $filter->agent);
                        $dealID = mysqli_real_escape_string($tcon, $filter->dealID);

                        $deal_data = $dbase->queryto_fetch_api("SELECT MONTH(`deal_date`) AS `month`,YEAR(`deal_date`) AS `year` FROM `deal` WHERE deal.id ='$dealID'  ");
                        $agent_data = $dbase->queryto_fetch_api("SELECT user.join_date,user.pay_type,user.userID FROM `user` WHERE user.userID ='$agent'  ");
                        $fy = $deal_data['year'];

                        $package = $dbase->getActivePackage2($agent_data, $fy);

                        $response = array(
                            'status' => 'success',
                            'package' => $package
                        );
                    }
                }



                if ($filter->mode == 'check_payment_voucher') {

                    if (isset($filter->payID)) {
                        $payID = mysqli_real_escape_string($tcon, $filter->payID);
                        $dealID = mysqli_real_escape_string($tcon, $filter->dealID);
                        $type_of_pay = mysqli_real_escape_string($tcon, $filter->type_of_pay);

                        $pay_data = $dbase->queryToWhile_2("SELECT payment_voucher.reconciliation,payment_voucher.cheque_name,payment_voucher.TT_number,payment_voucher.cheque_date,payment_voucher.cheque_number,payment_voucher.cheque_number,payment_voucher.paid_by,payment_voucher.user_id,payment_voucher.user_type,payment_voucher.comment,payment_voucher.bank,payment_voucher.ref,payment_voucher.internal_external,payment_voucher.type_of_pay,payment_voucher.id,payment_voucher.total_amount,payment_voucher.payment_mode,payment_voucher.payment_date FROM `payment_voucher` WHERE payment_voucher.dealID ='$dealID' AND payment_voucher.payID ='$payID' AND payment_voucher.type_of_pay = '$type_of_pay' ");

                        $pay_data_total = $dbase->queryto_fetch_api("SELECT SUM(payment_voucher.total_amount) AS `total` FROM `payment_voucher` WHERE payment_voucher.dealID ='$dealID' AND payment_voucher.payID ='$payID' AND payment_voucher.type_of_pay = '$type_of_pay' ");

                        if ($type_of_pay == 'external') {
                            $payable = $dbase->queryto_fetch_api("SELECT deal_external_share.share_amount AS `amount` FROM `deal_external_share` WHERE deal_external_share.dealID ='$dealID' AND deal_external_share.id ='$payID' ");
                        }
                        if ($type_of_pay == 'internal_share') {
                            $payable = $dbase->queryto_fetch_api("SELECT deal_internal_share.final_agent_amount AS `amount` FROM `deal_internal_share` WHERE deal_internal_share.dealID ='$dealID' AND deal_internal_share.id ='$payID' ");
                        }
                        if ($type_of_pay == 'other_external') {
                            $payable = $dbase->queryto_fetch_api("SELECT other_expenses.amount AS `amount` FROM `other_expenses` WHERE other_expenses.dealID ='$dealID' AND other_expenses.id ='$payID' ");
                        }
                        if ($type_of_pay == 'additional_expenses') {
                            $payable = $dbase->queryto_fetch_api("SELECT additional_expenses.amount AS `amount` FROM `additional_expenses` WHERE additional_expenses.dealID ='$dealID' AND additional_expenses.id ='$payID' ");
                        }
                        if ($type_of_pay == 'other_internal') {
                            $payable = $dbase->queryto_fetch_api("SELECT internal_expenses.amount AS `amount` FROM `internal_expenses` WHERE internal_expenses.dealID ='$dealID' AND internal_expenses.id ='$payID' ");
                        }
                        

                        $fy = '2024';
                        $obj = $dbase->getNextPayID($fy);
                        $next_ref = $obj['ref'];

                        $response = array(
                            'default_amount' => $payable['amount'],
                            'next_ref' => $next_ref,
                            'pay_data_total' => $pay_data_total,
                            'status' => 'success',
                            'pay_data' => array_filter($pay_data)
                        );
                    }
                }



                if ($filter->mode == 'other_internal_expenses') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $deal_data = $dbase->queryto_fetch_api("SELECT `purchase_price`,`commission_amount`,`gross_commission` FROM `deal` WHERE `id`='$id' ");
                        $internal_expenses_loop = $dbase->queryToWhile_2("SELECT `amount`,`purpose`,`id`  FROM `internal_expenses`  WHERE `dealID` ='$id' ");
                        $sum_internal_expenses = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `total`   FROM `internal_expenses`  WHERE `dealID` ='$id' ");

                        $internal_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`amount_A`) AS `sum_amount`  FROM `deal_internal_share` WHERE `dealID`='$id'  ");
                        $internal_share_sum = $internal_share_sum_query['sum_amount'];

                        $response = array(
                            'status' => 'success',
                            'deal_data' => $deal_data,
                            'CU' => $api_row,
                            'list' => array_filter($internal_expenses_loop),
                            'internal_expense_sum' => $sum_internal_expenses['total'],
                            'total_int_share_amount' => $internal_share_sum
                        );
                    }
                }



                if ($filter->mode == 'view_internal_user') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);

                        $user_row = $dbase->queryto_fetch_api("SELECT user.department,user.multiple_factor,user.is_login,user.payment_package,user.type,user.pay_type,user.is_login,user.biometric_id,user.emp_id,agent.advance_commission,user.reporting_manager,user.position,user.join_date,user.branch,agent.commission_percentage ,user.salary,agent.brn,DATE(user.date_of_birth) AS `date_of_birth` ,user.address,user.country,user.gender,user.dp,user.job,user.color,user.id,user.first_name,user.last_name,user.last_name,user.phone,user.email,user.userID,user.status,user.rank,user.created_date,user.created_by,user.modified_date,user.created_by FROM `user` LEFT JOIN `agent` ON agent.userID = user.id WHERE user.id = '$id' ");
                        $userID = $user_row['userID'];
                        $login_data = $dbase->queryto_fetch_api("SELECT user_login.username,user_login.password FROM `user` LEFT JOIN `user_login` ON user.userID = user_login.userID WHERE user.id = '$id' ");
                        $internal_shares = $dbase->queryToWhile_2("SELECT deal.location,deal_internal_share.percentage_A_A,deal.purchase_price,deal.deal_date,deal.category FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id =deal_internal_share.dealID  WHERE `agentID` ='$userID' LIMIT 20 ");

                        $attachments_list = $dbase->queryToWhile_2("SELECT attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='internal_user' AND attachments.refID='$id' GROUP BY  attachments.id ");

                        $opening_balance = $dbase->queryto_fetch_api("SELECT `amount` FROM `opening_balance` WHERE `userID` ='$userID' AND `year`='2022' ");
                        $opening_balance_ = isset($opening_balance['amount']) ? $opening_balance['amount'] : '';
                        $bank_accounts = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='internal_user' ");

                        $response = array('opening_balance' => $opening_balance_, 'bank_accounts' => array_filter($bank_accounts), 'attachments_list' => array_filter($attachments_list), 'status' => 'success', 'login_data' => $login_data, 'internal_share' => array_filter($internal_shares), 'user_data' => $user_row, 'CU' => $api_row);
                    }
                }


                if ($filter->mode == 'view_external_user') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);

                        $user_row = $dbase->queryto_fetch_api("SELECT external_user.company,external_user.brn,user.first_name AS `created_by_fname` ,user.last_name AS `created_by_lname` ,_country.nicename AS `nationality_name`,external_user.id, external_user.name,external_user.type,external_user.gender,external_user.date_of_birth,external_user.country,external_user.address,external_user.phone,external_user.email,external_user.last_updated_by,external_user.created_date,external_user.created_by,external_user.last_updated,external_user.status FROM `external_user` LEFT JOIN `_country` ON _country.iso = external_user.country LEFT JOIN `user` ON user.userID = external_user.created_by WHERE external_user.id = '$id' ");



                        $items = $dbase->queryToWhile_2("SELECT  deal.id, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, DATE(deal.created_date) AS `created_date`, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal`  LEFT JOIN `deal_external_share` ON deal.id = deal_external_share.dealID WHERE deal_external_share.userID='$id'  GROUP BY deal.id ORDER BY deal.id DESC LIMIT 10 ");

                        $whole_array = [];
                        foreach (array_filter($items) as $item_key => $item_val) {
                            $first_party = $item_val['first_party'];
                            $second_party = $item_val['second_party'];
                            $first_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$first_party' ");
                            $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` FROM `customer` WHERE `id`='$second_party' ");
                            $temp_array = array('first_party_name' => $first_party_query['name'], 'second_party_name' => $second_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['location'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1']);
                            array_push($whole_array, $temp_array);
                        }




                        $attachments_list = $dbase->queryToWhile_2("SELECT attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='external_user' AND attachments.refID='$id' GROUP BY  attachments.id ");

                        $bank_accounts = $dbase->queryToWhile_2("SELECT `id`,`account_number`, `account_name`, `bank_name`, `branch_name`, `iban_number`, `swift`, `type_currency_account`, `account_type`, `status` FROM `bank_details` WHERE `customerID`='$id' AND `user_type`='external_user' ");



                        $response = array('deals' => array_filter($whole_array), 'bank_accounts' => array_filter($bank_accounts), 'attachments_list' => array_filter($attachments_list), 'status' => 'success', 'user_data' => $user_row);
                    }
                }

                if ($filter->mode == 'phone_1') {

                    if (isset($filter->type) and isset($filter->value)) {
                        $value = $filter->value;
                        $type = mysqli_real_escape_string($tcon, $filter->type);

                        if ($type == 'add') {
                            $phone_ = preg_replace('/\D/', '', $value);
                            $phone_ = ltrim($phone_, '0');
                            $phone = mysqli_real_escape_string($tcon, $phone_);
                            $duplicates = [];
                            if ($phone != '' and strlen($phone) > 6) {
                                $duplicates = $dbase->queryToWhile_2("SELECT customer.id,customer.phone_1,customer.phone_2,customer.name FROM `customer` WHERE 
                                (customer.phone_1 = '$phone' OR  customer.phone_2 = '$phone') LIMIT 20 ");

                                $response = array('status' => 'success', 'duplicates' => array_filter($duplicates));
                            }
                        }
                    }
                }


                if ($filter->mode == 'attachment_list') {

                    $doc_for = mysqli_real_escape_string($tcon, $filter->type);
                    $ref = mysqli_real_escape_string($tcon, $filter->ref);

                    $attachment_loop = $dbase->queryToWhile_2("SELECT attachments.passport_type,attachments.screening,attachments.file_format,attachment_types.slug,attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='$doc_for' AND attachments.refID='$ref'  GROUP BY  attachments.id ORDER BY DATE(attachments.created_date) DESC,TIME(attachments.created_date) DESC ");

                    $response = array('attachments' => array_filter($attachment_loop), 'status' => 'success');
                }


                if ($filter->mode == 'document_types') {

                    if (isset($filter->for)) {
                        $for = mysqli_real_escape_string($tcon, $filter->for);

                        $type = '';
                        $type_query = "";
                        if (isset($filter->type)) {
                            $type = mysqli_real_escape_string($tcon, $filter->type);
                            if ($type != '') {
                                $type_query = "AND attachment_types.type ='$type' ";
                            }
                        }

                        $document_types = $dbase->queryToWhile_2("SELECT attachment_types.id, attachment_types.doc_for, attachment_types.slug, attachment_types.title FROM `attachment_types` WHERE (attachment_types.doc_for='$for' " . $type_query . " ) OR attachment_types.doc_for = 'all'  ");


                        $response = array('CU' => $api_row, 'data' => array_filter($document_types), 'status' => 'success');
                    }
                }


                if ($filter->mode == 'deal_list') {


                    $deal_list = $dbase->queryToWhile_2("SELECT `location`,`id`,`ref_number`,`property_type`,`purchase_price`  FROM `deal` ORDER BY `id` DESC LIMIT 500 ");
                    $response = array('deal_list' => array_filter($deal_list), 'status' => 'success');
                }


                if ($filter->mode == 'kyc') {
                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);

                        $customer_data = $dbase->queryto_fetch_api("SELECT customer.city,customer.zip,_country.nicename,customer.current_resident,customer.current_employer,customer.birth_place,customer.work_location,customer.premium,customer.fund_source,customer.emirate,customer.is_resident,_industry.risk_score AS `industry_risk` ,_employment_type.risk_score AS `employment_risk` ,_employment_type.title AS `employment_title` ,_industry.title AS `industry_title` ,_country.risk_rating,_country.risk_score AS `country_risk`,customer.employment_type,customer.industry,customer.ref_number,customer.trn,customer.email,customer.phone_2,customer.initial,customer.designation,customer.address_2,customer.address_1,customer.name ,customer.phone_1,customer.email_2,customer.id,customer.customer_type,DATE(customer.date_of_birth) AS `date_of_birth` ,customer.nationality,customer.gender FROM `customer` LEFT JOIN `_employment_type` ON _employment_type.id = customer.employment_type LEFT JOIN `_industry` ON _industry.id = customer.industry LEFT JOIN `_country` ON _country.iso = customer.nationality WHERE customer.id='$id' ");

                        $attachments_list = $dbase->queryToWhile_2("SELECT attachments.issued_place,attachments.passport_type,attachments.file_format,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='customer' AND attachments.refID='$id' GROUP BY  attachments.id ");

                        $passport_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name` ,attachments.passport_type,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='passport' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");

                        $nationalID_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name`,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='nationalid' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");

                        $emiratesID_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name`,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='emiratesid' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");

                        $screening_details = $dbase->queryto_fetch_api("SELECT attachments.issued_place,_country.nicename AS `doc_issued_country_name`,attachment_types.slug, attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.screening,attachments.id FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type LEFT JOIN `_country` ON _country.iso=attachments.doc_issued_country WHERE attachments.doc_for='customer' AND attachments.doc_type='screening_report' AND attachments.refID='$id' GROUP BY  attachments.id ORDER BY DATE(`created_date`) DESC , TIME(`created_date`) DESC ");

                        if (isset($emiratesID_details['doc_number']) and $emiratesID_details['doc_number'] != '') {
                            $nationality_card = $emiratesID_details;
                        } else {
                            $nationality_card = $nationalID_details;
                        }

                        $work_location = $customer_data['work_location'];
                        $work_location_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");

                        $birth_place = $customer_data['birth_place'];
                        $birth_place_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");


                        $current_resident = $customer_data['current_resident'];
                        $current_resident_data = $dbase->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");

                        $sign_array = $dbase->queryto_fetch_api("SELECT attachments.file_format, attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='customer' AND attachments.refID='$id' AND  attachments.doc_type='sign' ");


                        $response = array('screening_details' => $screening_details, 'kyc_data' => $customer_data, 'status' => 'success', 'cob' => $birth_place_data, 'cor' => $current_resident_data, 'passport_details' => $passport_details, 'nationalID_details' => $nationality_card, 'sign' => $sign_array);
                    }
                }


                if ($filter->mode == 'get-budget-template') {
                    $template = $dbase->queryToWhile_2("SELECT `id`, `slug`, `title`, `type`, `items` FROM `budget_template` ORDER BY `id` DESC LIMIT 100 ");
                    $response = array('template' => array_filter($template), 'status' => 'success');
                }

                if ($filter->mode == 'get-active-budget-template') {
                    $id = '';
                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                    }
                    // get budget value for operational expenses
                    $template_loop = $dbase->queryToWhile_2("SELECT `id`, `slug`, `title`, `type`, `items` FROM `budget_template` WHERE `status`<>'DEA' ORDER BY `id` ASC LIMIT 100 ");


                    $template = [];
                    $temp = [];
                    foreach (array_filter($template_loop) as $key_tem => $value_tem) {
                        $items = [];
                        if ($value_tem['items'] != '') {
                            $itemsx = explode(',', $value_tem['items']);
                            if (is_array($itemsx)) {
                                $items = $itemsx;
                            }
                        }
                        $slug = $value_tem['slug'];
                        $each_data = $dbase->queryto_fetch_api("SELECT budget_each.amount,budget_each.percentage  FROM `budget_each` WHERE budget_each.mainID ='$id' AND  budget_each.title = '$slug' ");

                        $temp = array('id' => $value_tem['id'], 'amount' => isset($each_data['amount']) ? $each_data['amount'] : '', 'percentage' => isset($each_data['percentage']) ? $each_data['percentage'] : '', 'slug' => $value_tem['slug'], 'title' => $value_tem['title'], 'items' => $items, 'items_og' => $value_tem['items']);
                        array_push($template, $temp);
                    }

                    $response = array('template' => array_filter($template), 'status' => 'success');
                }

                if ($filter->mode == 'deal_internal_data') {

                    if (isset($filter->dealID)) {
                        $dealID = mysqli_real_escape_string($tcon, $filter->dealID);
                        $internalID = mysqli_real_escape_string($tcon, $filter->internalID);

                        $deal_data = $dbase->queryto_fetch_api("SELECT deal.purchase_price,deal.commission_percentage,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount FROM `deal` WHERE deal.id = '$dealID' ");
                        $external_data = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `extSum` FROM `deal_external_share` WHERE `dealID` = '$dealID' ");

                        $internal_share = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name ,deal_internal_share.id, deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I, deal_internal_share.created_date, deal_internal_share.created_by, deal_internal_share.modified_date, deal_internal_share.modified_by FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID' AND deal_internal_share.id='$internalID' ");



                        $response = array('deal_data' => $deal_data, 'external_share_amount' => $external_data['extSum'], 'internal_data' => $internal_share, 'status' => 'success');
                    }
                }

                if ($filter->mode == 'cheque_request_data') {
                    $id = mysqli_real_escape_string($tcon, $filter->id);

                    $data = $dbase->queryto_fetch_api("SELECT cheque_request.approved_note,cheque_request.approved_date,cheque_request.approved_by,cheque_request.verified_date,cheque_request.verified_by,cheque_request.verified_date,cheque_request.required_when,cheque_request.created_date,cheque_request.request_note,cheque_request.dated,cheque_request.payable_to,user.dp,user.first_name,user.last_name ,cheque_request.requested_by,cheque_request.created_date,cheque_request.id,cheque_request.request_status,cheque_request.user_type,cheque_request.amount  FROM `cheque_request` LEFT JOIN `user` ON user.userID=cheque_request.requested_by WHERE cheque_request.id='$id'");

                    $verified_by = $data['verified_by'];
                    $verified_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`phone`,`gender` FROM `user` WHERE `userID`='$verified_by' ");

                    $approved_by = $data['approved_by'];
                    $approved_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`phone`,`gender` FROM `user` WHERE `userID`='$approved_by' ");
                    $list_cheque = $dbase->queryToWhile_2("SELECT CONCAT(user.first_name,' ',user.last_name) AS `full_name`,cheque_request_each.dated,cheque_request_each.id,cheque_request_each.amount,cheque_request_each.created_date FROM `cheque_request_each` LEFT JOIN `user` ON user.userID=cheque_request_each.created_by WHERE cheque_request_each.refID ='$id' ORDER BY cheque_request_each.id DESC ");

                    $user_type = $data['user_type'];
                    $user_id = $data['payable_to'];
                    if ($user_type == 'customer') {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` AS `phone` ,`id`,`gender` FROM `customer` WHERE `id`='$user_id' ");
                    } elseif ($user_type == 'agent' or $user_type == 'referral' or $user_type == 'other') {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`id`,`gender` FROM `external_user` WHERE `id`='$user_id' ");
                    }

                    $response = array('list_cheque'=>array_filter($list_cheque),'status' => 'success', 'CU' => $api_row, 'data' => $data, 'user_data' => $user_data, 'verified_data' => $verified_data, 'approved_data' => $approved_data);
                }

                if ($filter->mode == 'whatsmissing') {
                    if (isset($filter->ref) and isset($filter->type)) {

                        $ref = mysqli_real_escape_string($tcon, $filter->ref);
                        $type = mysqli_real_escape_string($tcon, $filter->type);


                        $list_ = $dbase->getDealParam($ref);
                        $list = $list_['list'];
                        $response = array('status' => 'success', 'list' => array_filter($list));
                    }
                }

                if ($filter->mode == 'get-budget-list') {

                    $list_main = $dbase->queryToWhile_2("SELECT dynamic_budget.id,dynamic_budget.status,dynamic_budget.id,dynamic_budget.title,CONCAT(user.first_name,' ',user.last_name) AS `fullname`,dynamic_budget.created_date FROM `dynamic_budget` LEFT JOIN `user` ON user.userID = dynamic_budget.created_by ORDER BY dynamic_budget.id DESC ");

                    $temp_list = [];
                    $list = [];
                    foreach (array_filter($list_main) as $key_l => $value_l) {
                        $id = $value_l['id'];
                        $details = $dbase->queryToWhile_2("SELECT `id`, `mainID`, `title`, `percentage`, `amount` FROM `budget_each` WHERE `mainID`='$id'");
                        $temp_list = array('id' => $value_l['id'], 'status' => $value_l['status'], 'title' => $value_l['title'], 'fullname' => $value_l['fullname'], 'created_date' => $value_l['created_date'], 'items' => array_filter($details));
                        array_push($list, $temp_list);
                    }

                    $response = array('status' => 'success', 'list' => array_filter($list));
                }


                if ($filter->mode == 'get-budget') {
                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);
                        $main = $dbase->queryto_fetch_api("SELECT `id`, `title`,`created_date` FROM `dynamic_budget` WHERE `id`='$id'");
                        $list = $dbase->queryToWhile_2("SELECT `id`, `mainID`, `title`, `percentage`, `amount` FROM `budget_each` WHERE `mainID`='$id'");
                        $response = array('status' => 'success', 'budget' => array_filter($list), 'main' => $main);
                    }
                }



                if ($filter->mode == 'deal_summary') {

                    $category_group = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,deal.category FROM `deal` GROUP BY deal.category  ");
                    $total_indus = $dbase->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_I) AS `sum`  FROM `deal_internal_share`  ");
                    $turn_over = $dbase->queryto_fetch_api("SELECT SUM(deal.purchase_price) AS `sum`  FROM `deal` ");
                    $transactions = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal`  ");

                    $agent_group = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count` ,user.dp,user.first_name,user.last_name,user.id,user.userID FROM `user` LEFT JOIN `deal_internal_share` ON user.userID=deal_internal_share.agentID WHERE user.rank='4' GROUP BY deal_internal_share.agentID ORDER BY `count` DESC ");

                    $monthly_group = $dbase->querytoWhile_2("SELECT SUM(`purchase_price`) AS 'sum', YEAR(deal.deal_date) AS `YEAR`,MONTH(deal.deal_date) AS `MONTH` FROM `deal` WHERE DATE(deal.deal_date) >= now()-interval 11 MONTH GROUP BY MONTH(deal.deal_date) ORDER BY DATE(deal.deal_date) ASC  ");



                    $whole_array = [];
                    foreach (array_filter($agent_group) as $agk => $ag_val) {

                        $userID = $ag_val['userID'];
                        $user_name = $ag_val['first_name'] . ' ' . $ag_val['last_name'];
                        $deal_count = $ag_val['count'];
                        $deal_sum_ = $dbase->queryto_fetch_api("SELECT SUM(`amount_A`) AS `sum` FROM `deal_internal_share` WHERE `agentID`='$userID'  ");
                        $deal_sum = $deal_sum_['sum'];

                        $temp_array = array('amount' => $deal_sum, 'deal_count' => $deal_count, 'user_name' => $user_name, 'userID' => $userID);
                        array_push($whole_array, $temp_array);
                    }


                    $response = array('category' => array_filter($category_group), 'status' => 'success', 'net_indus_sum' => $total_indus['sum'], 'turn_over' => $turn_over['sum'], 'transactions' => $transactions['count'], 'agent_loop' => array_filter($whole_array), 'monthly_group' => array_filter($monthly_group));
                }
            }
        }
    }
}


echo json_encode($response);
