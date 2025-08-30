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
        $dated_query = '';
        $type_query = '';
        $from_query = '';
        $payment_mode_query = '';

        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND (  invoice_claim.id LIKE '%" . $keyw . "%') ";
                }
            }


            if (isset($filter->from)) {
                $from = mysqli_real_escape_string($tcon, $filter->from);
                if ($from != '') {
                    $from_query = " AND invoice_claim.user_id = '$from'  ";
                }
            }


            if (isset($filter->payment_mode)) {
                $payment_mode = mysqli_real_escape_string($tcon, $filter->payment_mode);
                if ($payment_mode != '') {
                    $payment_mode_query = " AND (  invoice_claim.payment_mode = '$payment_mode') ";
                }
            }
        }

        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `invoice_claim` LEFT JOIN `invoices` ON invoices.id = invoice_claim.invoiceID WHERE invoice_claim.id<>'' " . $search_query . " " . $payment_mode_query . " " . $from_query . " " . $type_query . " " . $dated_query . " ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT user.first_name,user.last_name ,invoice_claim.payment_mode,invoice_claim.created_date,invoice_claim.id,invoice_claim.status,invoice_claim.user_id,invoice_claim.user_type,invoice_claim.total_amount ,invoice_claim.status,invoice_claim.payment_date FROM `invoice_claim` LEFT JOIN `invoices` ON invoices.id = invoice_claim.invoiceID LEFT JOIN `user` ON user.userID=invoice_claim.created_by WHERE invoice_claim.id<>'' " . $search_query . " " . $payment_mode_query . " " . $from_query . " " . $type_query . " " . $dated_query . "  GROUP BY invoice_claim.id ORDER BY invoice_claim.id " . $sort . " LIMIT  " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                if (isset($item_val) and $item_val['id'] !== null) {
                    $user_type = $item_val['user_type'];
                    $user_id = $item_val['user_id'];
                    $user_data=[];
                    if ($user_type == 'customer') {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` AS `phone` ,`id`,`gender` FROM `customer` WHERE `id`='$user_id' ");
                    } elseif ($user_type == 'agent' or $user_type == 'referral' or $user_type == 'other' ) {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`id`,`gender` FROM `external_user` WHERE `id`='$user_id' ");
                    }
                    $temp_array = array('user_type' => $item_val['user_type'],'first_name' => $item_val['first_name'],'last_name' => $item_val['last_name'], 'payment_mode' => $item_val['payment_mode'], 'status' => $item_val['status'], 'user_data' => $user_data, 'user_type' => $item_val['user_type'], 'total_amount' => $item_val['total_amount'], 'payment_date' => $item_val['payment_date'], 'id' => $item_val['id']);
                    if ($temp_array != null) {
                        array_push($whole_array, $temp_array);
                    }
                }
            }
        }
        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success');
    }
}
echo json_encode($response);
