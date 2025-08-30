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
        $api_row = $dbase->queryto_fetch_api("SELECT user.type,user.userID,user.rank FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        $restric_query = '';
        // Agent logged In
        if ($cRank == '4') {
            $restric_query = " AND  ";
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
        $status_query = '';
        $dated_query = '';
        $main_query = '';


        if (isset($data->send)) {
            $send = $data->send;

            if (isset($send->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( deal.ref_number = '$keyw' OR deal.location LIKE '%" . $keyw . "%' ) ";
                }
            }



            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date)<= '" . $end_date . "' ";
                }
            }
        }




        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.main='' " . $search_query . "  " . $added_by_query . "  " . $dated_query . "   ");


        if ($count['count'] > 0) {
            $items = $dbase->queryToWhile_2("SELECT task_main.have_sub,task_main.main,user.dp,user.first_name,user.last_name,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `user` ON user.userID=task_main.assignee WHERE task_main.main='' " . $search_query . "  " . $added_by_query . "  " . $dated_query . "  GROUP BY task_main.id  " . $sort . "  LIMIT " . $from . " , " . $pagesize);

            $whole_array = [];
            foreach (array_filter($items) as $item_key => $item_val) {
                $created_by = $item_val['created_by'];
                $created_by_query = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$created_by' ");
                $created_by_name = $created_by_query['first_name'] . ' ' . $created_by_query['last_name'];
                $assignee_name = $item_val['first_name'] . ' ' . $item_val['last_name'];
                $created_by_gender = $created_by_query['gender'];
                $created_by_dp = $created_by_query['dp'];

                $taskID = $item_val['id'];




                $temp_array = array('have_sub' => $item_val['have_sub'], 'main' => $item_val['main'], 'completion' => $item_val['completion'], 'title' => $item_val['title'], 'dp' => $item_val['dp'], 'assignee_name' => $assignee_name, 'status' => $item_val['status'], 'priority' => $item_val['priority'], 'created_by_gender' => $created_by_gender, 'created_by_dp' => $created_by_dp, 'gender' => $item_val['gender'], 'created_by_name' => $created_by_name, 'due_date' => $item_val['due_date'], 'id' => $taskID, 'created_date' => $item_val['created_date'],);
                if ($temp_array != null) {
                    array_push($whole_array, $temp_array);
                }
            }
        }


        $response = array('list' => array_filter($whole_array), 'count' => $count['count'], 'CU' => $api_row, 'status' => 'success');
    }
}
echo json_encode($response);
