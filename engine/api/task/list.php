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


        $restric_query = "  ";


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

        $title_query = '';
        $search_query = '';
        $added_by_query = '';
        $status_query = '';
        $dated_query = '';
        $main_query = '';
        $assignee_query = '';
        $department_query = '';
        $complexity_query = '';
        $priority_query = '';
        $due_query = '';
        $spec_date_query = '';
        $created_by_query = '';
        $bucket_query = '';
        $type_query = '';




        if (isset($data->filter)) {
            $filter = json_decode($data->filter);
            if (isset($filter->type)) {
                $type = mysqli_real_escape_string($tcon, $filter->type);
                if ($type == '') {
                    $type = 'mytask';
                }
            } else {
                $type = 'mytask';
            }


            if (isset($filter->search)) {
                $keyw = mysqli_real_escape_string($tcon, $filter->search);
                if ($keyw != '') {
                    $search_query = " AND ( task_main.comment LIKE '%" . $keyw . "%' OR task_main.title LIKE '%" . $keyw . "%' ) ";
                }
            }

            if (isset($filter->start_date) and isset($filter->end_date)) {
                $start_date = mysqli_real_escape_string($tcon, $filter->start_date);
                $end_date = mysqli_real_escape_string($tcon, $filter->end_date);
                if ($start_date != '' and $end_date != '') {
                    $dated_query = " AND DATE(task_main.created_date) >= '" . $start_date . "' AND DATE(task_main.created_date)<= '" . $end_date . "' ";
                }
            }
            if (isset($filter->start_due) and isset($filter->end_due)) {
                $start_due = mysqli_real_escape_string($tcon, $filter->start_due);
                $end_due = mysqli_real_escape_string($tcon, $filter->end_due);
                if ($start_due != '' and $end_due != '') {
                    $due_query = " AND DATE(task_main.due_date) >= '" . $start_due . "' AND DATE(task_main.due_date)<= '" . $end_due . "' ";
                }
            }
            if (isset($filter->spec_date)) {
                $spec_date = mysqli_real_escape_string($tcon, $filter->spec_date);
                if ($spec_date != '') {
                    $spec_date_query = " AND DATE(task_main.task_date) = '" . $spec_date . "' ";
                }
            }
            if (isset($filter->created_by)) {
                $created_by = mysqli_real_escape_string($tcon, $filter->created_by);
                if ($created_by != '') {
                    $created_by_query = " AND task_main.created_by = '" . $created_by . "' ";
                }
            }
            if (isset($filter->assignee)) {
                $assignee = mysqli_real_escape_string($tcon, $filter->assignee);
                if ($assignee != '') {
                    $assignee_query = " AND task_main.assignee = '" . $assignee . "' ";
                }
            }
            if (isset($filter->status)) {
                $status = mysqli_real_escape_string($tcon, $filter->status);
                if ($status != '') {
                    $status_query = " AND task_main.status = '" . $status . "' ";
                }
            }
            if (isset($filter->department)) {
                $department = mysqli_real_escape_string($tcon, $filter->department);
                if ($department != '') {
                    $department_query = " AND task_main.department = '" . $department . "' ";
                }
            }
            if (isset($filter->complexity)) {
                $complexity = mysqli_real_escape_string($tcon, $filter->complexity);
                if ($complexity != '') {
                    $complexity_query = " AND task_main.complexity = '" . $complexity . "' ";
                }
            }
            if (isset($filter->priority)) {
                $priority = mysqli_real_escape_string($tcon, $filter->priority);
                if ($priority != '') {
                    $priority_query = " AND task_main.priority = '" . $priority . "' ";
                }
            }
            if (isset($filter->bucket)) {
                $bucket = mysqli_real_escape_string($tcon, $filter->bucket);
                if ($bucket != '') {
                    $bucket_query = " AND task_main.bucket = '" . $bucket . "' ";
                }
            }
            if (isset($filter->title)) {
                $title = mysqli_real_escape_string($tcon, $filter->title);
                if ($title != '') {
                    $title_query = " AND ( task_main.title LIKE '%" . $title . "%' ) ";
                }
            }
        }





        $limitt_q = "GROUP BY task_main.id ORDER BY task_main.toplist DESC, DATE(task_main.task_date) DESC ,TIME(task_main.task_date) DESC ,DATE(task_main.due_date) DESC ,TIME(task_main.due_date) ASC , task_main.id DESC LIMIT " . $from . " , " . $pagesize;
        $query_hub =  $restric_query . $search_query .  $added_by_query . $status_query . $title_query  . $priority_query .$type_query  . $due_query . $bucket_query . $assignee_query;

        $mytask_q = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.is_deleted<>'YES' AND ( task_main.created_by = '$cUser' OR task_main.assignee = '$cUser' ) " . $query_hub . " ");

        $assigned_q = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE  task_main.is_deleted<>'YES' AND task_main.assignee = '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " ");
        $tagged_q = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` LEFT JOIN `task_tag` ON task_main.id = task_tag.taskID WHERE task_main.is_deleted<>'YES' AND task_tag.userID = '$cUser' AND task_main.assignee <> '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " ");

        $counter_group = array('myt' => $mytask_q['count'], 'ass' => $assigned_q['count'], 'tag' => $tagged_q['count']);


        if ($type == 'mytask') {
            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.is_deleted<>'YES' AND ( task_main.created_by = '$cUser' OR task_main.assignee = '$cUser' ) " . $query_hub . " ");
            $list = $dbase->queryToWhile_2("SELECT task_main.toplist,task_main.id,_datatypes.name AS `bucket_name`,task_main.bucket ,task_main.finish_date,task_main.start_date,CONCAT(created_by_user.first_name,' ',created_by_user.last_name) AS `created_by_fullname`,created_by_user.dp AS `created_by_dp`,DATE(task_main.task_date) AS `task_date`,task_main.comment,task_main.assignee,task_main.complexity,task_main.department,task_main.have_sub,task_main.main,user.dp,CONCAT(user.first_name,' ',user.last_name) AS `assignee_name`,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `task_tag` ON task_main.id = task_tag.taskID LEFT JOIN `user` ON user.userID=task_main.assignee LEFT JOIN `user` created_by_user ON created_by_user.userID = task_main.created_by LEFT JOIN `_datatypes` ON _datatypes.slug=task_main.bucket WHERE task_main.is_deleted<>'YES' AND (task_main.created_by = '$cUser' OR task_main.assignee = '$cUser') " . $query_hub . " " . $limitt_q . " ");
        }
        if ($type == 'assigned') {
            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE  task_main.is_deleted<>'YES' AND task_main.assignee = '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " ");
            $list = $dbase->queryToWhile_2("SELECT task_main.toplist,task_main.id,_datatypes.name AS `bucket_name`,task_main.bucket ,task_main.finish_date,task_main.start_date,CONCAT(created_by_user.first_name,' ',created_by_user.last_name) AS `created_by_fullname`,created_by_user.dp AS `created_by_dp`,DATE(task_main.task_date) AS `task_date`,task_main.comment,task_main.assignee,task_main.complexity,task_main.department,task_main.have_sub,task_main.main,user.dp,CONCAT(user.first_name,' ',user.last_name) AS `assignee_name`,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `task_tag` ON task_main.id = task_tag.taskID LEFT JOIN `user` ON user.userID=task_main.assignee LEFT JOIN `user` created_by_user ON created_by_user.userID = task_main.created_by LEFT JOIN `_datatypes` ON _datatypes.slug=task_main.bucket WHERE  task_main.is_deleted<>'YES' AND task_main.assignee = '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " " . $limitt_q . " ");
        }
        if ($type == 'tagged') {
            $count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` LEFT JOIN `task_tag` ON task_main.id = task_tag.taskID WHERE task_main.is_deleted<>'YES' AND task_tag.userID = '$cUser' AND task_main.assignee <> '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " ");

            $list = $dbase->queryToWhile_2("SELECT task_main.toplist,task_main.id,_datatypes.name AS `bucket_name`,task_main.bucket ,task_main.finish_date,task_main.start_date,CONCAT(created_by_user.first_name,' ',created_by_user.last_name) AS `created_by_fullname`,created_by_user.dp AS `created_by_dp`,DATE(task_main.task_date) AS `task_date`,task_main.comment,task_main.assignee,task_main.complexity,task_main.department,task_main.have_sub,task_main.main,user.dp,CONCAT(user.first_name,' ',user.last_name) AS `assignee_name`,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `task_tag` ON task_main.id = task_tag.taskID LEFT JOIN `user` ON user.userID=task_main.assignee LEFT JOIN `user` created_by_user ON created_by_user.userID = task_main.created_by LEFT JOIN `_datatypes` ON _datatypes.slug=task_main.bucket WHERE task_main.is_deleted<>'YES' AND task_tag.userID = '$cUser' AND task_main.assignee <> '$cUser' AND task_main.created_by <> '$cUser' " . $query_hub . " " . $limitt_q . " ");
        }

        $column_pref = '';
        $expl_column = '';

        $column_pref = $dbase->queryto_fetch_api("SELECT `setting_value` FROM `setting_preference` WHERE `userID`='$cUser' AND `module`='task' AND `setting_type`='column' ");
        if (isset($column_pref['setting_value']) and $column_pref['setting_value'] != '') {
            $expl_column = array_filter(explode(',', $column_pref['setting_value']));
        }


        $response = array('count' => $count['count'], 'list' => array_filter($list), 'CU' => $api_row, 'status' => 'success', 'counter' => $counter_group,'columns' => $expl_column);
    }
}

echo json_encode($response);
