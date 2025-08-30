<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');


$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.first_name,user.last_name,user.dp FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;
                if ($mode == 'add-task') {

                    if (isset($send->user) and isset($send->title) and isset($send->comment) and isset($send->priority)) {

                        $title = mysqli_real_escape_string($tcon, $send->title);
                        $user = mysqli_real_escape_string($tcon, $send->user);
                        $due_date = isset($send->due_date) ? mysqli_real_escape_string($tcon, $send->due_date) : '';
                        $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        $priority = isset($send->priority) ? mysqli_real_escape_string($tcon, $send->priority) : '';
                        $complexity = isset($send->complexity) ? mysqli_real_escape_string($tcon, $send->complexity) : '';

                        $insID = $dbase->execute_return_id("INSERT INTO `task_main`(`title`, `comment`, `priority`, `complexity`, `due_date`, `created_date`, `created_by`, `status`, `assignee`,`assign_date`,`assign_by`) VALUES ('$title','$comment','$priority','$complexity','$due_date','$full_date','$cUser','NEW','$user','$full_date','$cUser')");




                        $response = array('message' => '', 'status' => 'success');
                    }
                }


                if ($mode == 'post_sub_comment') {

                    if (isset($send->comment) and isset($send->id)) {

                        $comment = mysqli_real_escape_string($tcon, $send->comment);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("INSERT INTO `task_sub_comment`(`mainID`, `comment`, `created_date`, `created_by`) VALUES ('$id','$comment','$full_date','$cUser')");

                        $response = array('message' => '', 'status' => 'success');
                    }
                }

                if ($mode == 'post_comment') {

                    if (isset($send->comment) and isset($send->id)) {

                        $comment = mysqli_real_escape_string($tcon, $send->comment);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("INSERT INTO `task_comment`(`taskID`, `comment`, `created_date`, `created_by`) VALUES ('$id','$comment','$full_date','$cUser')");

                        $response = array('message' => '', 'status' => 'success');
                    }
                }

                if ($mode == 'view_task') {

                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);

                        $task_data = $dbase->queryto_fetch_api("SELECT task_main.assign_date,task_main.assign_by,user.dp,user.first_name,user.last_name,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.comment FROM `task_main` LEFT JOIN `user` ON user.userID=task_main.assignee WHERE task_main.id='$id' ");

                        $task_comments = $dbase->queryToWhile_2("SELECT user.dp,user.first_name,user.last_name,task_comment.id, task_comment.taskID, task_comment.comment, task_comment.created_date, task_comment.created_by, task_comment.modified_date, task_comment.modified_by FROM `task_comment` LEFT JOIN `user` ON user.userID = task_comment.created_by WHERE task_comment.taskID='$id' ");

                        $temp_array = [];
                        $whole_array = [];
                        foreach (array_filter($task_comments) as $comment_key => $comment_val) {

                            $mainID = $comment_val['id'];

                            $sub_loop = $dbase->queryToWhile_2("SELECT user.dp,user.first_name,user.last_name,task_sub_comment.id, task_sub_comment.mainID, task_sub_comment.comment, task_sub_comment.created_date, task_sub_comment.created_by FROM `task_sub_comment` LEFT JOIN `user` ON user.userID = task_sub_comment.created_by WHERE task_sub_comment.mainID='$mainID' ");

                            $temp_array = array('id'=>$mainID,'sub' => array_filter($sub_loop), 'dp' => $comment_val['dp'], 'first_name' => $comment_val['first_name'], 'last_name' => $comment_val['last_name'], 'comment' => $comment_val['comment'], 'created_date' => $comment_val['created_date'], 'created_by' => $comment_val['created_by']);

                            array_push($whole_array, $temp_array);
                        }


                        $created_by = $task_data['created_by'];
                        $assign_by = $task_data['assign_by'];
                        $created_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$created_by' ");
                        $assign_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$assign_by' ");


                        $response = array('CU' => $api_row, 'comments' => array_filter($whole_array), 'message' => '', 'status' => 'success', 'task_data' => $task_data, 'added_by' => $created_by_data, 'assign_by' => $assign_by_data);
                    }
                }
            }
        }
    }
}
echo json_encode($response);
