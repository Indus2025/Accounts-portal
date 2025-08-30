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


$page = 1;
$from = 0;
$whole_array = [];

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];


        if (isset($data->send)) {

            if (isset($data->page)) {
                $page = mysqli_real_escape_string($tcon, $data->page);
                if ($page == '' or $page == 0) {
                    $from = 0;
                } else {
                    $from = ($page - 1) * $pagesize;
                }
            }

            $send = json_decode($data->send);

            $agent = mysqli_real_escape_string($tcon, $send->agent);
            $search_query = '';


            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.deleted<>'1' AND deal_internal_share.agentID ='$agent' " . $search_query . "  ");


            if ($count['count'] > 0) {
                $items = $dbase->queryToWhile_2("SELECT deal.branch,deal.ref_number ,user.gender,user.last_name AS `created_by_lname`,user.first_name AS `created_by_fname`,user.dp ,deal.completion,deal.location AS `community_name` ,deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID   LEFT JOIN `user` ON user.userID=deal.created_by WHERE deal_internal_share.agentID ='$agent'  " . $search_query . "  ORDER BY `id` DESC LIMIT " . $from . " , 20");


                $whole_array = [];
                foreach (array_filter($items) as $item_key => $item_val) {
                    $first_party = $item_val['first_party'];
                    $second_party = $item_val['second_party'];
                    $first_party_query = $dbase->queryto_fetch_api("SELECT `initial`,`name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$first_party' ");
                    $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`,`email` FROM `customer` WHERE `id`='$second_party' ");



                    $created_by_name = $item_val['created_by_fname'] . ' ' . $item_val['created_by_lname'];
                    $dealID = $item_val['id'];

                    $external_share_sum = 0;
                    $external_share_sum_query = $dbase->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");
                    if ($external_share_sum_query['sum_amount'] > 0) {
                        $external_share_sum = $external_share_sum_query['sum_amount'];
                    }

                    $internal_share = $dbase->queryToWhile_2("SELECT  user.first_name,deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I FROM `deal_internal_share` LEFT JOIN `user` ON user.userID=deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID'  ");

                    $net_amount = 0;
                    if (isset($item_val['commission_amount']) and isset($item_val['VAT_amount'])) {
                        $net_amount = (float) $item_val['commission_amount'] + (float) $item_val['VAT_amount'];
                    }
                    $temp_array = array('commission_amount' => $item_val['commission_amount'], 'branch' => $item_val['branch'], 'internal_share' => array_filter($internal_share), 'external_sum' => $external_share_sum, 'net_amount' => $net_amount, 'vat_percentage' => $item_val['VAT_percentage'], 'unit_number' => $item_val['unit_number'], 'vat' => $item_val['VAT_amount'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'completion' => $item_val['completion'], 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_query['name'], 'fp_name' => $first_party_query['name'], 'size' => $item_val['size'], 'size_unit' => $item_val['size_unit'], 'location' => $item_val['community_name'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_initial' => $first_party_query['initial'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1'], 'first_party_email' => $first_party_query['email'], 'second_party_email' => $second_party_query['email'], 'first_party' => $first_party_query['id'], 'second_party' => $second_party_query['id']);

                    if ($temp_array != null) {
                        array_push($whole_array, $temp_array);
                    }
                }
            }


            $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success');
        }
    }
}
echo json_encode($response);
