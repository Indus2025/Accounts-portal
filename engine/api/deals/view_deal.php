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
        $api_row = $dbase->queryto_fetch("SELECT user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $keyw_query = '';
        if (isset($data->send)) {
            $filter = json_decode($data->send);
            if (isset($filter->mode)) {
                if ($filter->mode == 'view_deal') {

                    if (isset($filter->id)) {
                        $id = mysqli_real_escape_string($tcon, $filter->id);


                        $deal_data = $dbase->queryto_fetch_api("SELECT deal.developer,deal.security_deposit,deal.payment_mode,deal.contract_end_date,deal.premise_number,deal.contract_start_date,deal.maid_room,deal.branch,deal.source,deal.lms_id,deal.community,deal.ref_number, deal.first_party, deal.second_party, deal.property_type, deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom,deal.purchase_price,deal.commission_percentage,deal.deal_date,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` WHERE deal.id = '$id' ");

                        $firs_party = $deal_data['first_party'];
                        $secon_party = $deal_data['second_party'];
                        $first_party = $dbase->queryto_fetch_api("SELECT `initial`,`TRN`,`phone_1`,`email`,`name`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$firs_party' ");
                        $second_party = $dbase->queryto_fetch_api("SELECT `TRN`,`phone_1`,`email`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`name`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2` FROM `customer` WHERE `id` = '$secon_party' ");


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
                        
                        
                        // ---------------------------
                        
                        
                        
                        
                        
                        $attachment_loop_cus = $dbase->queryToWhile_2("SELECT attachments.file_format,attachment_types.slug,attachments.doc_number, attachments.doc_issued_date, attachments.created_date,attachments.doc_expiry_date, attachments.doc_issued_authority, attachments.doc_issued_country,attachment_types.title AS `doc_name` ,attachments.id, attachments.doc_for, attachments.refID,attachments.doc_type ,attachments.file_1 FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='customer' AND ( attachments.refID='$first_party' OR attachments.refID='$second_party' ) GROUP BY attachments.id ");
                               
                        
                        $attachment_type_loop_cus = $dbase->queryToWhile_2("SELECT attachment_types.is_required,attachment_types.slug,attachment_types.title,attachment_types.type  FROM `attachment_types` WHERE attachment_types.doc_for='customer' AND  attachment_types.is_required='YES'  ");
                        
                        $missing_loop_cus=[];
                        foreach (array_filter($attachment_type_loop_cus) as $aty_key_cus => $aty_value_cus) {

                           $aty_slug_cus = $aty_value_cus['slug'];
                           $exi_cus = $dbase->searchForId($aty_slug_cus, $attachment_loop_cus);
                            $tmp_cus = [];
                            if ($exi_cus == 'NO') {
                                $tmp_cus = array('title' => $aty_value_cus['title'], 'type' => $aty_value_cus['type'], 'slug' => $aty_value_cus['slug'], 'message' => $aty_value_cus['title'] . " document is not uploaded", 'is_required' => $aty_valuecus_['is_required']);
                                array_push($missing_loop_cus, $tmp_cus);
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
                        $deal_agent_dummy = [];
                        $deal_agent_dummy = $dbase->queryToWhile_2("SELECT user.dp,user.gender,user.email,user.first_name,user.last_name,deal_agent.dealID,deal_agent.agentID,deal_agent.created_date,deal_agent.modified_date,deal_agent.modified_by  FROM `deal_agent` LEFT JOIN `user` ON user.userID=deal_agent.agentID WHERE deal_agent.dealID ='$id'  ");

                        $invoice = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum` FROM `invoices` WHERE invoices.dealID ='$id' AND invoices.is_valid<>'NO' ");
                        $remaining_to_invoice_percentage = 100;
                        $invoiced_amount = 0;
                        if (isset($invoice['sum'])) {
                            $invoiced_amount = $invoice['sum'];
                            $remaining_to_invoice_percentage = 100 - $invoice['sum'];
                        }

                        $deal_invoice_list = $dbase->queryToWhile_2("SELECT invoices.amount,invoices.status,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date FROM `invoices`  WHERE invoices.dealID ='$id'  ");


                        $sent_data = $dbase->queryToWhile_2("SELECT sent_history.type,sent_history.sent_by,sent_history.dealID,sent_history.dated,CONCAT(user.first_name,user.last_name) AS `name` FROM `sent_history` LEFT JOIN `user` ON user.userID = sent_history.sent_by  WHERE sent_history.dealID='$id'   ");


                        $response = array('sent_data'=>array_filter($sent_data),'missing_custom_doc'=>array_filter($missing_loop_cus),'invoice_list' => array_filter($deal_invoice_list), 'invoice_percentage' => $invoiced_amount, 'remaining_to_invoice_percentage' => $remaining_to_invoice_percentage, 'deal_agent_dummy' => array_filter($deal_agent_dummy), 'joint_party_1' => array_filter($join_array_1), 'joint_party_2' => array_filter($join_array_2), 'missing_array' => array_filter($missing_array), 'CU' => $api_row, 'first_party' => $first_party, 'second_party' => $second_party, 'data' => $deal_data, 'status' => 'success');
                    }
                }
            }
        }
    }
}

echo json_encode($response);
