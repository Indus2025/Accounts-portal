<?php
include "../../../db/dBase.php";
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

$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cType = $api_row['type'];

        $restrict_query = "";

        if ($cType != 'HR') {
            $restrict_query = " AND cash_request.userID='$cUser' ";
        }

        if (isset($data->pagesize)) {
            $pagesize = mysqli_real_escape_string($tcon, $data->pagesize);
        }

        if (isset($data->page)) {
            $page = mysqli_real_escape_string($tcon, $data->page);
            if ($page == '' or $page == 0) {
                $from = 0;
            } else {
                $from = ($page - 1) * $pagesize;
            }
        }


        if (isset($data->filter)) {
            $filter = json_decode($data->filter);

            $search_query = '';
            if (isset($filter->search)) {
                $search = mysqli_real_escape_string($tcon, $filter->search);
                if ($search != '') {
                    $search_query = " AND ( cash_request.id LIKE '%" . $search . "%' OR cash_request.reason LIKE '%" . $search . "%' OR cash_request.comment LIKE '%" . $search . "%' ) ";
                }
            }
            $type_query = '';
            if (isset($filter->type)) {
                $customer_type = mysqli_real_escape_string($tcon, $filter->type);
                if ($customer_type != '') {
                    $type_query = " AND customer.customer_type = '$customer_type' ";
                }
            }
        }


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `cash_request` WHERE cash_request.id<>'' " . $search_query . " " . $restrict_query . "  ");
        $items = $dbase->queryToWhile_2("SELECT cash_request.accounts_remark,cash_request.eligibility,cash_request.accountant,user.job,user.branch,user.emp_id,cash_request.created_date,cash_request.comment,cash_request.reason,cash_request.userID,cash_request.request_date,cash_request.approved_by,cash_request.approved_date,cash_request.created_by,cash_request.type,cash_request.amount,cash_request.modified_date,user.gender,user.reporting_manager,user.first_name AS `created_by_fname` ,user.last_name AS `created_by_lname` ,cash_request.id, user.phone,user.email,cash_request.modified_by,cash_request.status FROM `cash_request` LEFT JOIN `user` ON user.userID = cash_request.created_by WHERE cash_request.id <>'' " . $restrict_query . " " . $search_query . "  GROUP BY cash_request.id ORDER BY DATE(cash_request.created_date),TIME(cash_request.created_date) DESC  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        $temp_array = [];
        foreach (array_filter($items) as $cus_key => $cus_val) {

            $created_by = $cus_val['created_by'];
            $created_by_user = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE `userID`='$created_by' ");
            $created_by_name = $created_by_user['first_name'] . ' ' . $created_by_user['last_name'];

            $reporting_manager = $cus_val['reporting_manager'];
            $reporting_manager_q = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE `userID`='$reporting_manager' ");
            $reporting_manager_name = $reporting_manager_q['first_name'] . ' ' . $reporting_manager_q['last_name'];

            $approved_by = $cus_val['approved_by'];
            $approved_by_user = $dbase->queryto_fetch_api("SELECT user.first_name,user.last_name FROM `user` WHERE `userID`='$approved_by' ");
            $approved_by_name = '';
            if (isset($approved_by_user['first_name'])) {
                $approved_by_name = $approved_by_user['first_name'] . ' ' . $approved_by_user['last_name'];
            }


            $temp_array = array(
                'request_date' => $cus_val['request_date'],
                'gender' => $cus_val['gender'],
                'amount' => $cus_val['amount'],
                'accounts_remark' => $cus_val['accounts_remark'],
                'eligibility' => $cus_val['eligibility'],
                'id' => $cus_val['id'],
                'emp_id' => $cus_val['emp_id'],
                'job' => $cus_val['job'],
                'type' => $cus_val['type'],
                'branch' => $cus_val['branch'],
                'requested_by_name' => $cus_val['created_by_fname'] . ' ' . $cus_val['created_by_lname'],
                'phone' => $cus_val['phone'],
                'requested_by' => $cus_val['userID'],
                'created_date' => $cus_val['created_date'],
                'modified_date' => $cus_val['modified_date'],
                'reason' => $cus_val['reason'],
                'comment' => $cus_val['comment'],
                'created_by_name' => $created_by_name,
                'status' => $cus_val['status'],
                'created_by' => $created_by,
                'approved_date' => $cus_val['approved_date'],
                'approved_by_name' => $approved_by_name,                
                'reporting_manager_name' => $reporting_manager_name
            );

            array_push($whole_array, $temp_array);
        }

        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'CU' => $api_row);
    }
}
echo json_encode($response);
