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
            $restrict_query = " AND leave_request.requested_by='$cUser' ";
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
                    $search_query = " AND ( leave_request.id LIKE '%" . $search . "%' OR leave_request.leave_type LIKE '%" . $search . "%' OR leave_request.reason LIKE '%" . $search . "%' ) ";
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


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `leave_request` WHERE leave_request.id<>'' " . $search_query . " " . $restrict_query . " " . $type_query . " ");
        $items = $dbase->queryToWhile_2("SELECT leave_request.from_date,leave_request.to_date,leave_types.title,leave_request.modified_date,user.gender,user.first_name AS `created_by_fname` ,user.last_name AS `created_by_lname` ,leave_request.id, user.phone,user.email,leave_request.requested_date,leave_request.modified_by,leave_request.status FROM `leave_request` LEFT JOIN `user` ON user.userID = leave_request.requested_by LEFT JOIN `leave_types` ON leave_types.slug = leave_request.leave_type WHERE leave_request.id <>'' " . $restrict_query . " " . $search_query . "  GROUP BY leave_request.id ORDER BY DATE(leave_request.requested_date),TIME(leave_request.requested_date) DESC  LIMIT " . $from . " , " . $pagesize);

        $whole_array = [];
        $temp_array = [];
        foreach (array_filter($items) as $cus_key => $cus_val) {

            $days_ = $dbase->dateDiffer($cus_val['from_date'], $cus_val['to_date']);
            $days = $days_['d'];
            $temp_array = array(
                'days' => $days,
                'title' => $cus_val['title'],
                'gender' => $cus_val['gender'],
                'from_date' => $cus_val['from_date'],
                'to_date' => $cus_val['to_date'],
                'id' => $cus_val['id'],
                'request_by' => $cus_val['created_by_fname'] . ' ' . $cus_val['created_by_lname'],
                'phone' => $cus_val['phone'],
                'created_date' => $cus_val['requested_date'],
                'modified_date' => $cus_val['modified_date'],
                'status' => $cus_val['status']
            );

            array_push($whole_array, $temp_array);
        }

        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'status' => 'success', 'CU' => $api_row);
    }
}
echo json_encode($response);
