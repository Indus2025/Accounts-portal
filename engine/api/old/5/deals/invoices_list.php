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

$pagesize = 50;
$page = 1;
$from = 0;
$sort = " DESC ";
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


        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }
        if (isset($data->sort)) {
            $sort = mysqli_real_escape_string($tcon, $data->sort);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }



        $search_query = '';
        $category_query = '';

        $dated_query = '';
        $type_query = '';
        $invoice_to_query = '';
        $commission_type_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND (  invoices.invoice_number LIKE '%" . $keyw . "%' OR deal.building_name LIKE '%" . $keyw . "%' OR deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }


            if (isset($filter->invoice_to)) {
                $invoice_to = mysqli_real_escape_string($tcon, $filter->invoice_to);
                if ($invoice_to != '') {
                    $invoice_to_query = " AND deal.first_party = '$invoice_to'  ";
                }
            }


            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoices` LEFT JOIN `deal` ON deal.id = invoices.dealID WHERE invoices.id<>'NO' " . $search_query . " " . $category_query . " " . $commission_type_query . " " . $type_query . " " . $dated_query . " ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT invoices.total_amount AS `invoice_amount` ,invoices.is_valid,invoices.status,invoices.invoice_date,invoices.due_date,invoices.invoice_number,invoices.percentage AS `invoice_percentage`,invoices.bank_account,deal.ref_number ,user.gender,user.last_name AS `created_by_lname`,user.first_name AS `created_by_fname`,user.dp ,deal.completion,deal.location AS `community_name` ,invoices.id AS `invoiceID`, deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `invoices` LEFT JOIN `deal` ON deal.id = invoices.dealID  LEFT JOIN `user` ON user.userID=deal.created_by WHERE invoices.id<>'NO' " . $search_query . " " . $category_query . " " . $dated_query . " " . $commission_type_query . " " . $type_query . "  GROUP BY invoices.id ORDER BY invoices.id " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                if (isset($item_val) and $item_val['id'] !== null) {
                    $first_party = $item_val['first_party'];
                    $second_party = $item_val['second_party'];
                    $first_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id`FROM `customer` WHERE `id`='$first_party' ");
                    $second_party_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id` FROM `customer` WHERE `id`='$second_party' ");

                    $invoiceID = $item_val['invoiceID'];

                    $claim_row = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum`,SUM(`percentage`) AS `percent_sum` FROM `reciept_voucher_item` WHERE `refID`='$invoiceID' ");
                    $claimed_amount = $claim_row['sum'];
                    $remaining_to_claim = $item_val['invoice_amount'] - $claimed_amount;
                    $claimed_percentage = $claim_row['percent_sum'];
                    
                    $dealID = $item_val['id'];

                    $temp_array = array('is_valid' => $item_val['is_valid'], 'claimed_percentage' => $claimed_percentage, 'claimed_amount' => $claimed_amount, 'remaining_to_claim' => $remaining_to_claim, 'invoice_amount' => $item_val['invoice_amount'], 'building_name' => $item_val['building_name'], 'status' => $item_val['status'], 'bank_account' => $item_val['bank_account'], 'due_date' => $item_val['due_date'], 'invoice_date' => $item_val['invoice_date'], 'invoice_number' => $item_val['invoice_number'], 'invoiceID' => $item_val['invoiceID'], 'invoice_percentage' => $item_val['invoice_percentage'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'deal_date' => $item_val['deal_date'], 'sp_name' => $second_party_query['name'], 'fp_name' => $first_party_query['name'], 'location' => $item_val['community_name'], 'project_name' => $item_val['project_name'], 'id' => $item_val['id'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'first_party_phone' => $first_party_query['phone_1'], 'second_party_phone' => $second_party_query['phone_1'], 'first_party' => $first_party_query['id'], 'second_party' => $second_party_query['id']);

                    if ($temp_array != null) {
                        array_push($whole_array, $temp_array);
                    }
                }
            }
        }
        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='invoice' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'columns' => $expl_column);
    }
}
echo json_encode($response);
