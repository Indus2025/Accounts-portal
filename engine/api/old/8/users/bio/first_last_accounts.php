<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");


include "dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$created_date = date("Y-m-d H:i");

$pagesize = 50;
$page = 1;
$from = 0;
$sort = " DESC ";



$response = array('status' => 'fail', 'items' => []);
$current_date = date("Y-m-d");


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);


    if ($key_ == 'Xb7TuhRxbz4TCaq9') {

        

        if (isset($data->filter)) {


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



            $filter = json_decode($data->filter);


            $emp_query = "";
            if (isset($filter->emp_code)) {
                $emp_code_filter = mysqli_real_escape_string($tcon, $filter->emp_code);
                if ($emp_code_filter != '') {
                    $emp_query = " AND `emp_code`='$emp_code_filter' ";
                }
            }

            $branch_query = "";
            if (isset($filter->branch)) {
                $branch_filter = mysqli_real_escape_string($tcon, $filter->branch);
                if ($branch_filter != '') {
                    $branch_query = " AND `branch`='$branch_filter' ";
                }
            }
            
            
             $search_query = "";
            if (isset($filter->search)) {
                $search_filter = mysqli_real_escape_string($tcon, $filter->search);
                if ($search_filter != '') {
                    $search_query = " AND ( first_last.name LIKE '%" . $search_filter . "%' OR first_last.emp_code = '$search_filter' ) ";
                }
            }

            $date_query = "";
            $date_type = '';

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $date_type = isset($filter->date_type) ? mysqli_real_escape_string($tcon, $filter->start_date) : $filter->date_type;
                $start_date_filter = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date_filter = mysqli_real_escape_string($tcon, $filter->end_date);

                if ($date_type == '') {
                    if ($start_date_filter != '' and $end_date_filter != '') {
                        $date_query = " AND DATE(first_last.dated) >= '" . $start_date_filter . "' AND DATE(first_last.dated)<= '" . $end_date_filter . "' ";
                    }
                } else {
                    if ($start_date_filter != '' and $end_date_filter != '') {
                        $date_query = " AND DATE(first_last.created_date) >= '" . $start_date_filter . "' AND DATE(first_last.created_date)<= '" . $end_date_filter . "' ";
                    }
                }
            }
        }


        $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `first_last` WHERE `name`<>'' " . $date_query . " " . $emp_query . " " . $branch_query . " ".$search_query."  ");



        $loop = $dbase->querytoWhile_2("SELECT `id`, `dated`, `emp_code`, `name`, `first_punch`, `last_punch`,`branch`,`created_date`,TIME(`last_punch`) AS `last_punch_time`,TIME(`first_punch`) AS `first_punch_time` FROM `first_last` WHERE `name`<>'' " . $date_query . " " . $emp_query . " ".$search_query." " . $branch_query . "   GROUP BY `id` ORDER BY `id` DESC  LIMIT " . $from . " , " . $pagesize . " ");

        

        $final_array = [];
        foreach (array_filter($loop) as $key => $value) {

            $created_date = $value['created_date'];
            $date = $value['dated'];
            $id = $value['id'];
            $emp_code = $value['emp_code'];
            $last_punch = $value['last_punch'];
            $first_punch = $value['first_punch'];
            $name = $value['name'];
            $branch = $value['branch'];

            $last_punch_time = $value['last_punch_time'];
            $first_punch_time = $value['first_punch_time'];

            $show_in_hm = $dbase->dateAnyFormat($first_punch, 'Hi');
            $show_out = $dbase->dateAnyFormat($last_punch, 'h:i A');
            $show_in_hm =  (int)$show_in_hm;
            $is_late = 'ontime';
            if ($show_in_hm > 915) {
                $is_late = 'late';
            }
            $hours_array = $dbase->dateDiffer($last_punch, $first_punch);
            $hours = $hours_array['h'] . 'H:' . $hours_array['i'] . 'm';




            $temp = array('is_late' => $is_late, 'id' => $id, 'emp_code' => $emp_code, 'name' => $name, 'first_punch' => $first_punch, 'last_punch' => $last_punch, 'date' => $date, 'branch' => $branch, 'created_date' => $created_date, 'last_punch_time' => $last_punch_time, 'first_punch_time' => $first_punch_time, 'work_hours' => $hours);

            array_push($final_array, $temp);
        }


        $response = array('status' => 'success', 'data' => $final_array, 'count' => $count['count']);
    }
}

echo json_encode($response);
