<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

include "db/mBase.php";
$mbase = new mBase();
$mcon = $mbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail');
$current_date = date("Y-m-d");

$whole_array = [];

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $mbase->countQuery("SELECT `id` FROM `access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $mbase->queryto_fetch_api("SELECT user.emp_id,user.type,user.userID,user.rank FROM `access_log` LEFT JOIN `user` ON user.userID = access_log.userID  WHERE access_log.token='$key' ");
         $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $emp_id = $api_row['emp_id'];

            $emp_row = $dbase->queryto_fetch_api("SELECT `userID` FROM `user` WHERE `emp_id`='$emp_id' ");
            $ac_us_id = $emp_row['userID'];
        if (isset($data->id)) {
            


            if (isset($data->id)) {
                $id = mysqli_real_escape_string($tcon, $data->id);


                $deal_data = $dbase->queryto_fetch_api("SELECT deal.completion,developer.title AS `developer_name`,community.title AS  `community_name`,deal.branch,deal.source,deal.lms_id,deal.community,deal.ref_number, deal.first_party, deal.second_party, deal.property_type, deal.developer,deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom,deal.purchase_price,deal.commission_percentage,deal.deal_date,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` LEFT JOIN `community` ON community.id = deal.community LEFT JOIN `developer` ON developer.id = deal.developer  WHERE deal.id = '$id' ");

                $firs_party = $deal_data['first_party'];
                $secon_party = $deal_data['second_party'];
                $first_party = $dbase->queryto_fetch_api("SELECT `initial`,`TRN`,`phone_1`,`email`,`name`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$firs_party' ");
                $second_party = $dbase->queryto_fetch_api("SELECT `TRN`,`phone_1`,`email`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`name`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$secon_party' ");

                $external_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `user_type`, `userID`, `percentage`,`share_amount`,`VAT`,VAT_amount ,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_external_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $whole_array = [];
                $total_ext_vat = 0;
                $total_ext_amount = 0;
                $total_ext_percentage = 0;

                foreach (array_filter($external_share) as $e_share_key => $e_share_value) {
                    $user_id = $e_share_value['userID'];
                    $user_type = $e_share_value['user_type'];

                    $user_name = '';
                    if ($user_id != '') {
                        if ($e_share_value['user_type'] == 'agent' or $e_share_value['user_type'] == 'referral') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `external_user` WHERE `id` ='$user_id' AND `type`='$user_type' ");
                            $user_name = $user_details['name'];
                        } elseif ($e_share_value['user_type'] == 'customer') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `customer` WHERE `id` ='$user_id' ");
                            $user_name = isset($user_details['name']) ? $user_details['name'] : '';
                        }
                    }

                    $temp_array = array('user_name' => $user_name, 'percentage' => $e_share_value['percentage'], 'VAT' => $e_share_value['VAT'], 'dealID' =>
                    $e_share_value['dealID'], 'user_type' => $e_share_value['user_type'], 'share_amount' => $e_share_value['share_amount'], 'vat_amount' => $e_share_value['VAT_amount'], 'userID' => $e_share_value['userID'], 'id' => $e_share_value['id']);
                    array_push($whole_array, $temp_array);

                    $total_ext_vat = $total_ext_vat + $e_share_value['VAT_amount'];
                    $total_ext_amount = $total_ext_amount + $e_share_value['share_amount'];
                    $total_ext_percentage = $total_ext_percentage + $e_share_value['percentage'];
                }


                $internal_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`, `amount_A`, `percentage_A_I`, `amount_I`, `created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_internal_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

               
                $other_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `purpose`, `amount`,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $whole_array_internal = [];
                $net_indus_commission = 0;
                foreach (array_filter($internal_share) as $i_share_key => $i_share_value) {

                    $agentID = $i_share_value['agentID'];
                    $agent_details = $dbase->queryto_fetch_api("SELECT `first_name` AS `name`,`id` FROM `user` WHERE `userID` ='$agentID' ");

                    $int_temp_array = array('user_name' => $agent_details['name'], 'percentage_A_I' => $i_share_value['percentage_A_I'], 'percentage_A_A' => $i_share_value['percentage_A_A'], 'dealID' => $i_share_value['dealID'], 'agent' => $i_share_value['agentID'], 'id' => $i_share_value['id'], 'amount_A' => $i_share_value['amount_A'], 'amount_I' => $i_share_value['amount_I']);
                    $net_indus_commission = $net_indus_commission + $i_share_value['amount_I'];
                    array_push($whole_array_internal, $int_temp_array);
                }

                $attachment_loop = $dbase->queryToWhile_2("SELECT attachments.file_format,attachment_types.slug,attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='deal' AND attachments.refID='$id' GROUP BY attachments.id ");


                // checking whats missing
                $deal_category = $deal_data['category'];
                $attachment_type_loop = $dbase->queryToWhile_2("SELECT attachment_types.is_required,attachment_types.slug,attachment_types.title,attachment_types.type  FROM `attachment_types` WHERE attachment_types.doc_for='deal' AND attachment_types.type='$deal_category' ");
                $missing_array = [];
                foreach (array_filter($attachment_type_loop) as $aty_key => $aty_value) {

                    $aty_slug = $aty_value['slug'];
                    $exi = $dbase->searchForId($aty_slug, $attachment_loop);
                    $tmp = [];
                    if ($exi == 'NO') {
                        $tmp = array('title' => $aty_value['title'], 'type' => $aty_value['type'], 'slug' => $aty_value['slug'], 'message' => $aty_value['title'] . " document is not uploaded", 'is_required' => $aty_value['is_required']);
                        array_push($missing_array, $tmp);
                    }
                }

                $joint_party_1 = $dbase->queryToWhile_2("SELECT joint_party.dealID,joint_party.userID,joint_party.type,joint_party.created_date,joint_party.created_by  FROM `joint_party` WHERE joint_party.dealID='$id'  AND joint_party.type  ='first_party' ");
                $joint_party_2 = $dbase->queryToWhile_2("SELECT joint_party.dealID,joint_party.userID,joint_party.type,joint_party.created_date,joint_party.created_by  FROM `joint_party` WHERE joint_party.dealID='$id'  AND joint_party.type  ='second_party' ");

                $join_array_1 = [];
                $temp1 = array();
                foreach (array_filter($joint_party_1) as $key_j1 => $value_j1) {
                    $v1 = $value_j1['userID'];
                    $temp1 = array('id' => $v1);
                    array_push($join_array_1, $temp1);
                }
                $join_array_2 = [];
                $temp2 = array();
                foreach (array_filter($joint_party_2) as $key_j2 => $value_j2) {
                    $v2 = $value_j2['userID'];
                    $temp2 = array('id' => $v2);
                    array_push($join_array_2, $temp2);
                }
                $total_internal_sharing=sizeof($whole_array_internal);
                
                
                  $external_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `user_type`, `userID`, `percentage`,`share_amount`,`VAT`,VAT_amount ,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_external_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $total_ext_vat = 0;
                $total_ext_amount = 0;
                $total_ext_percentage = 0;
                $whole_array = [];
                foreach (array_filter($external_share) as $e_share_key => $e_share_value) {
                    $user_id = $e_share_value['userID'];
                    $user_type = $e_share_value['user_type'];

                    $user_name = '';
                    if ($user_id != '') {
                        if ($e_share_value['user_type'] == 'agent' or $e_share_value['user_type'] == 'referral') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `external_user` WHERE `id` ='$user_id' AND `type`='$user_type' ");
                            $user_name = $user_details['name'];
                        } elseif ($e_share_value['user_type'] == 'customer') {
                            $user_details = $dbase->queryto_fetch_api("SELECT `name`,`id` FROM `customer` WHERE `id` ='$user_id' ");
                            $user_name = isset($user_details['name']) ? $user_details['name'] : '';
                        }
                    }

                    $temp_array = array('user_name' => $user_name, 'percentage' => $e_share_value['percentage'], 'VAT' => $e_share_value['VAT'], 'dealID' =>
                    $e_share_value['dealID'], 'user_type' => $e_share_value['user_type'], 'share_amount' => $e_share_value['share_amount'], 'vat_amount' => $e_share_value['VAT_amount'], 'userID' => $e_share_value['userID'], 'id' => $e_share_value['id']);
                    array_push($whole_array, $temp_array);

                    $total_ext_vat = $total_ext_vat + $e_share_value['VAT_amount'];
                    $total_ext_amount = $total_ext_amount + $e_share_value['share_amount'];
                    $total_ext_percentage = $total_ext_percentage + $e_share_value['percentage'];
                }


                $internal_share = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `agentID`, `percentage_A_A`,`final_agent_amount`, `amount_A`, `percentage_A_I`, `amount_I`, `created_date`, `created_by`, `modified_date`, `modified_by` FROM `deal_internal_share` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $other_loop = $dbase->queryToWhile_2("SELECT `id`, `dealID`, `purpose`, `amount`,`created_date`, `created_by`, `modified_date`, `modified_by` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $other_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");

                $whole_array_internal = [];
                $net_indus_commission = 0;
                foreach (array_filter($internal_share) as $i_share_key => $i_share_value) {

                    $int_temp_array = array('percentage_A_I' => $i_share_value['percentage_A_I'], 'percentage_A_A' => $i_share_value['percentage_A_A'], 'dealID' => $i_share_value['dealID'], 'agent' => $i_share_value['agentID'], 'id' => $i_share_value['id'], 'amount_A' => $i_share_value['amount_A'], 'amount_I' => $i_share_value['amount_I']);
                    $net_indus_commission = $net_indus_commission + $i_share_value['amount_I'];
                    array_push($whole_array_internal, $int_temp_array);
                }

                $internal_other_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                if ($internal_other_expense_sum['sum'] > 0) {
                    $net_indus_commission = $net_indus_commission - $internal_other_expense_sum['sum'];
                }



                $indus_profit = $net_indus_commission;
                $additional_expense_sum = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `additional_expenses` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                if ($additional_expense_sum['sum'] > 0) {
                    $indus_profit = $net_indus_commission - $additional_expense_sum['sum'];
                }

                $final_indus_profit = $indus_profit;
                $manager_commission = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `deal_manager_fee` WHERE `dealID`='$id' ORDER BY `id` DESC ");
                $manager_commission_loop = $dbase->queryToWhile_2("SELECT deal_manager_fee.id,deal_manager_fee.amount,user.first_name  FROM `deal_manager_fee` LEFT JOIN `user` ON user.userID = deal_manager_fee.manager WHERE deal_manager_fee.dealID='$id' ORDER BY deal_manager_fee.id DESC ");
                if ($manager_commission['sum'] > 0) {
                    $final_indus_profit = $indus_profit - $manager_commission['sum'];
                }


                $finance = array('internal_other_expense' => $internal_other_expense_sum['sum'], 'manager_fee_loop' => array_filter($manager_commission_loop), 'manager_commission' => $manager_commission['sum'], 'final_indus_profit' => $final_indus_profit, 'additional_expenses' => $additional_expense_sum['sum'], 'indus_profit' => $indus_profit, 'net_indus_commission' => $net_indus_commission, 'gross_commission' => $deal_data['gross_commission'], 'data' => $deal_data, 'internal_share' => $whole_array_internal, 'external_share' => $whole_array, 'total_ext_amount' => $total_ext_amount, 'total_ext_vat' => $total_ext_vat, 'total_ext_percentage' => $total_ext_percentage, 'other_loop' => array_filter($other_loop), 'other_sum' => $other_sum['sum']);
                
                
$finance=[];
                $response = array('finance'=>$finance,'total_internal_sharing'=>$total_internal_sharing,'joint_party_1' => array_filter($join_array_1), 'joint_party_2' => array_filter($join_array_2), 'CU' => $api_row, 'missing_docs' => array_filter($missing_array),  'net_indus_commission' => $net_indus_commission, 'gross_commission' => $deal_data['gross_commission'], 'first_party' => $first_party, 'second_party' => $second_party, 'data' => $deal_data, 'internal_share' => $whole_array_internal, 'external_share' => $whole_array, 'total_ext_amount' => $total_ext_amount, 'total_ext_vat' => $total_ext_vat, 'total_ext_percentage' => $total_ext_percentage, 'attachments' => array_filter($attachment_loop), 'other_loop' => array_filter($other_loop), 'other_sum' => $other_sum['sum'], 'status' => 'success');
            }
        }
    }
}

echo json_encode($response);
