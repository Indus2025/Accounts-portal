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
        $api_row = $dbase->queryto_fetch_api("SELECT user.company, user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cCompany = $api_row['company'];
        
         $branch_query='';
    if($cCompany=='indus-speciality'){
        $branch_query = " AND deal.branch = 'indus-specialty'  ";
        }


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
        $added_by_query = '';
        $category_query = '';
        $property_type_query = '';
        $dated_query = '';
        $status_query = '';
        $property_query = '';
        $invoice_to_query = '';
        $comm_type_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND (  invoices.invoice_number LIKE '%" . $keyw . "%' OR deal.building_name LIKE '%" . $keyw . "%' OR deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }

            if (isset($filter->commission_type)) {
                $comm_type = mysqli_real_escape_string($tcon, $filter->commission_type);
                if ($comm_type != '') {
                    $comm_type_query = " AND deal.commission_type = '$comm_type'  ";
                }
            }


            if (isset($filter->invoice_to)) {
                $invoice_to = mysqli_real_escape_string($tcon, $filter->invoice_to);
                if ($invoice_to != '') {
                    $invoice_to_query = " AND invoices.to_user = '$invoice_to'  ";
                }
            }

            if (isset($filter->category)) {
                $category = mysqli_real_escape_string($tcon, $filter->category);
                if ($category != '') {
                    $category_query = " AND (  deal.category = '$category') ";
                }
            }
            if (isset($filter->property_type)) {
                $property_type = mysqli_real_escape_string($tcon, $filter->property_type);
                if ($property_type != '') {
                    $property_type_query = " AND (  deal.property_type = '$property_type') ";
                }
            }

            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($tcon, $filter->status);
                if ($status != '') {
                    $status_query = " AND (  invoices.status = '$status') ";
                }
            }

            if (isset($filter->added_by)) {
                $added_by = mysqli_real_escape_string($tcon, $filter->added_by);
                if ($added_by != '') {
                    $added_by_query = " AND (  invoices.created_by = '$added_by') ";
                }
            }

            if (isset($filter->property)) {
                $property = mysqli_real_escape_string($tcon, $filter->property);
                if ($property != '') {
                    $property_query = " AND (  deal.building_name LIKE '%" . $property . "%' OR deal.project LIKE '%" . $property . "%' OR deal.location LIKE '%" . $property . "%' )  ";
                }
            }

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(invoices.invoice_date) >= '" . $start_date . "' AND DATE(invoices.invoice_date)<= '" . $end_date . "' ";
                }
            }

            $ref_query = '';
            if (isset($filter->start_ref) and isset($filter->end_ref)) {
                $end_ref_ = mysqli_real_escape_string($tcon, $filter->end_ref);
                $start_ref_ = mysqli_real_escape_string($tcon, $filter->start_ref);

                $start_ref = explode('-', $start_ref_)[2];
                $end_ref = explode('-', $end_ref_)[2];

                if ($start_ref != '' and $end_ref != '') {
                    $ref_query = " AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(invoice_number, '-', -1), '-', 1) AS UNSIGNED)
                    BETWEEN '$start_ref' AND '$end_ref' ";
                }
            }
        }


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoices` LEFT JOIN `deal` ON deal.id = invoices.dealID WHERE invoices.id<>'' " . $search_query . " " . $category_query . " " . $comm_type_query . " " . $property_type_query . " ".$branch_query." " . $added_by_query . " " . $ref_query . " " . $property_query . " " . $status_query . " " . $dated_query . " " . $invoice_to_query . " ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT invoices.to_user,invoices.total_amount AS `invoice_amount` ,invoices.is_valid,invoices.status,invoices.invoice_date,invoices.invoice_number,invoices.percentage AS `invoice_percentage`,invoices.bank_account,deal.ref_number ,user.gender,CONCAT(user.first_name,' ',user.last_name) AS `created_by_name`,user.dp ,deal.completion,deal.location AS `community_name` ,invoices.id AS `invoiceID`, deal.id,DATE(deal.deal_date) AS `deal_date`, deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.property_type AS `type` , deal.category, deal.unit_number, deal.property_usage, deal.location, deal.project AS `project_name` , deal.size_unit, deal.size, deal.building_name, deal.building_number, deal.plot_number, deal.bedroom, deal.created_by, deal.created_date, deal.modified_by, deal.modified_date, deal.gross_commission FROM `invoices` LEFT JOIN `deal` ON deal.id = invoices.dealID  LEFT JOIN `user` ON user.userID=invoices.created_by WHERE invoices.id<>'' " . $search_query . " " . $added_by_query . " " . $property_query . " " . $invoice_to_query . " " . $category_query . " " . $status_query . " " . $ref_query . " ".$branch_query." " . $dated_query . " " . $comm_type_query . " " . $property_type_query . "  GROUP BY invoices.id ORDER BY invoices.id " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                if (isset($item_val) and $item_val['id'] !== null) {
                    $to_user = $item_val['to_user'];
                    $to_user_query = $dbase->queryto_fetch_api("SELECT `name`,`phone_1`,`id` FROM `customer` WHERE `id`='$to_user' ");


                    $invoiceID = $item_val['invoiceID'];

                    $claim_row = $dbase->queryto_fetch_api("SELECT SUM(`amount`) AS `sum`,SUM(`percentage`) AS `percent_sum` FROM `reciept_voucher_item` WHERE `refID`='$invoiceID' ");
                    $claimed_amount = $claim_row['sum'];
                    $remaining_to_claim = $item_val['invoice_amount'] - $claimed_amount;
                    $claimed_percentage = $claim_row['percent_sum'];


                    $temp_array = array('dp' => $item_val['dp'], 'created_by_name' => $item_val['created_by_name'], 'is_valid' => $item_val['is_valid'], 'claimed_percentage' => $claimed_percentage, 'claimed_amount' => $claimed_amount, 'remaining_to_claim' => $remaining_to_claim, 'invoice_amount' => $item_val['invoice_amount'], 'building_name' => $item_val['building_name'], 'status' => $item_val['status'], 'bank_account' => $item_val['bank_account'], 'invoice_date' => $item_val['invoice_date'], 'invoice_number' => $item_val['invoice_number'], 'invoiceID' => $item_val['invoiceID'], 'invoice_percentage' => $item_val['invoice_percentage'], 'ref_number' => $item_val['ref_number'], 'gender' => $item_val['gender'], 'deal_date' => $item_val['deal_date'], 'to_user_name' => $to_user_query['name'], 'location' => $item_val['community_name'], 'project_name' => $item_val['project_name'], 'type' => $item_val['type'], 'created_date' => $item_val['created_date'], 'commission_type' => $item_val['commission_type'], 'purchase_price' => $item_val['purchase_price'], 'gross_commission' => $item_val['gross_commission'], 'category' => $item_val['category'], 'commission_amount' => $item_val['commission_amount'], 'commission_percentage' => $item_val['commission_percentage'], 'to_user_phone' => $to_user_query['phone_1'], 'to_user' => $item_val['id']);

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
