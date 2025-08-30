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

$pagesize = 20;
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
                    $search_query = " AND (  reciept_voucher.id LIKE '%" . $keyw . "%') ";
                }
            }

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(reciept_voucher.payment_date) >= '" . $start_date . "' AND DATE(reciept_voucher.payment_date)<= '" . $end_date . "' ";
                }
            }


            if (isset($filter->rec_from)) {
                $rec_from = mysqli_real_escape_string($tcon, $filter->rec_from);
                if ($rec_from != '') {
                    $from_query = " AND reciept_voucher.user_id = '$rec_from'  ";
                }
            }
            
            if (isset($filter->ref)) {
                $ref = mysqli_real_escape_string($tcon, $filter->ref);
                if ($ref != '') {
                    $ref_query = " AND (  reciept_voucher.id LIKE '%" . $ref . "%') ";
                    
                }
            }
            


            if (isset($filter->payment_mode)) {
                $payment_mode = mysqli_real_escape_string($tcon, $filter->payment_mode);
                if ($payment_mode != '') {
                    $payment_mode_query = " AND (reciept_voucher.payment_mode = '$payment_mode') ";
                }
            }
        }

        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `reciept_voucher` WHERE reciept_voucher.id<>'' " . $search_query . " " . $payment_mode_query . " " . $from_query . " " . $type_query . " " . $dated_query . " ".$ref_query." ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT reciept_voucher.vat_percentage,reciept_voucher.TT_number,reciept_voucher.cheque_number,reciept_voucher.cheque_date,reciept_voucher.comment,user.dp,user.first_name,user.last_name ,reciept_voucher.payment_mode,reciept_voucher.created_date,reciept_voucher.id,reciept_voucher.status,reciept_voucher.user_id,reciept_voucher.user_type,reciept_voucher.total_amount ,reciept_voucher.status,reciept_voucher.payment_date,reciept_voucher.bank FROM `reciept_voucher` LEFT JOIN `user` ON user.userID=reciept_voucher.created_by WHERE reciept_voucher.id<>'' " . $search_query . " " . $payment_mode_query . " ".$ref_query." " . $from_query . " " . $type_query . " " . $dated_query . "  GROUP BY reciept_voucher.id ORDER BY reciept_voucher.id " . $sort . " LIMIT  " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                if (isset($item_val) and $item_val['id'] !== null) {

                    $recieptID = $item_val['id'];



                    $user_type = $item_val['user_type'];
                    $user_id = $item_val['user_id'];
                    $user_data = [];
                    if ($user_type == 'customer') {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone_1` AS `phone` ,`id`,`gender` FROM `customer` WHERE `id`='$user_id' ");
                    } elseif ($user_type == 'agent' or $user_type == 'referral' or $user_type == 'other') {
                        $user_data = $dbase->queryto_fetch_api("SELECT `name`,`phone`,`id`,`gender` FROM `external_user` WHERE `id`='$user_id' ");
                    }
                    $temp_array = array(
                        'dp' => $item_val['dp'],
                        'TT_number' => $item_val['TT_number'], 'cheque_number' => $item_val['cheque_number'], 'cheque_date' => $item_val['cheque_date'], 'comment' => $item_val['comment'], 'bank' => $item_val['bank'],  'user_type' => $item_val['user_type'], 'first_name' => $item_val['first_name'], 'last_name' => $item_val['last_name'], 'payment_mode' => $item_val['payment_mode'], 'status' => $item_val['status'], 'user_data' => $user_data, 'user_type' => $item_val['user_type'], 'total_amount' => $item_val['total_amount'], 'payment_date' => $item_val['payment_date'], 'id' => $item_val['id'],'vat' => $item_val['vat_percentage']
                    );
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
