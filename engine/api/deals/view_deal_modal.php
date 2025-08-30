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
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $filter = json_decode($data->send);


            if (isset($filter->id)) {
                $id = mysqli_real_escape_string($tcon, $filter->id);

$deal_data = $dbase->queryto_fetch_api("SELECT deal.completion,deal.branch,deal.source,deal.lms_id,deal.community,deal.ref_number, deal.first_party, deal.second_party, deal.property_type, deal.developer,deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom,deal.purchase_price,deal.commission_percentage,deal.deal_date,deal.VAT_percentage,deal.commission_type,deal.VAT_amount,deal.final_VAT,deal.commission_amount,deal.gross_commission FROM `deal` WHERE deal.id = '$id' ");

$developer=mysqli_real_escape_string($tcon,$deal_data['developer']);
$community = mysqli_real_escape_string($tcon,$deal_data['community']);

$developer_data=$dbase->queryto_fetch_api("SELECT _datatypes.name,_datatypes.slug FROM `_datatypes` WHERE _datatypes.type='developer' AND `slug`='$developer' ");
                                    
$community_data=$dbase->queryto_fetch_api("SELECT _datatypes.name,_datatypes.slug FROM `_datatypes` WHERE _datatypes.type='community' AND `slug`='$community' ");
                                
                                

                $firs_party = $deal_data['first_party'];
                $secon_party = $deal_data['second_party'];
                $first_party = $dbase->queryto_fetch_api("SELECT `initial`,`TRN`,`phone_1`,`email`,`name`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2`,`profile_completion` FROM `customer` WHERE `id` = '$firs_party' ");
                $second_party = $dbase->queryto_fetch_api("SELECT `TRN`,`phone_1`,`email`,`address_1`,DATE(`date_of_birth`) AS `date_of_birth`,`name`,`id`,`customer_type`,`nationality`,`gender`,`address_1`,`address_2`,`profile_completion` FROM `customer` WHERE `id` = '$secon_party' ");

                $attachment_loop = $dbase->queryToWhile_2("SELECT  attachment_types.slug FROM `attachments` LEFT JOIN `attachment_types` ON attachment_types.slug=attachments.doc_type WHERE attachments.doc_for='deal' AND attachments.refID='$id' GROUP BY attachments.id ");

                $deal_category = $deal_data['category'];
                $attachment_type_loop = $dbase->queryToWhile_2("SELECT attachment_types.is_required,attachment_types.slug,attachment_types.title,attachment_types.type FROM `attachment_types` WHERE attachment_types.doc_for='deal' AND attachment_types.type='$deal_category' ");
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

                $joint_party_1 = $dbase->queryToWhile_2("SELECT joint_party.userID  FROM `joint_party` WHERE joint_party.dealID='$id'  AND joint_party.type  ='first_party' ");
                $joint_party_2 = $dbase->queryToWhile_2("SELECT joint_party.userID  FROM `joint_party` WHERE joint_party.dealID='$id'  AND joint_party.type  ='second_party' ");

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
                $param_list_out = $dbase->getDealParam($id);
                $param_list = $param_list_out['list'];
                $total_par_score = $param_list_out['score'];
                $attachment_count = sizeof(array_filter($attachment_loop));
                   $deal_invoice_list = $dbase->queryToWhile_2("SELECT invoices.amount,invoices.status,invoices.id, invoices.invoice_number, invoices.percentage, invoices.note, invoices.invoice_date, invoices.due_date FROM `invoices`  WHERE invoices.dealID ='$id'  ");

                $response = array('invoice_list'=>array_filter($deal_invoice_list),'total_parameter_score' => $total_par_score, 'param_list' => array_filter($param_list), 'joint_party_1' => array_filter($join_array_1), 'joint_party_2' => array_filter($join_array_2), 'CU' => $api_row, 'missing_docs' => array_filter($missing_array), 'first_party' => $first_party, 'second_party' => $second_party, 'data' => $deal_data, 'attachment_count' => $attachment_count, 
               'developer'=> $developer_data,
                'community'=>$community_data,
                'status' => 'success');
            }
        }
    }
}

echo json_encode($response);
