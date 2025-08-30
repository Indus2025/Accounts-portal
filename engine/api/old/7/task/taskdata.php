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

                    if (isset($send->title) and isset($send->comment)) {

                        $type = isset($send->type) ? mysqli_real_escape_string($tcon, $send->type) : '';
                        $due_date = isset($send->due_date) ? mysqli_real_escape_string($tcon, $send->due_date) : '';
                        $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';





                        $title = mysqli_real_escape_string($tcon, $send->title);
                        $user = isset($send->userID) ? mysqli_real_escape_string($tcon, $send->userID) : '';
                        $priority = isset($send->priority) ? mysqli_real_escape_string($tcon, $send->priority) : '';
                        $complexity = isset($send->complexity) ? mysqli_real_escape_string($tcon, $send->complexity) : '';
                        $have_sub = 'NO';
                        if (isset($send->if_group) and sizeof($send->if_group) > 0) {
                            $have_sub = 'YES';
                        }

                        $insID = $dbase->execute_return_id("INSERT INTO `task_main`(`have_sub`,`title`, `comment`, `priority`, `complexity`, `due_date`, `created_date`, `created_by`, `status`, `assignee`,`assign_date`,`assign_by`) VALUES ('$have_sub','$title','$comment','$priority','$complexity','$due_date','$full_date','$cUser','NEW','$user','$full_date','$cUser')");



                        if (isset($send->if_group)) {
                            $group_list = $send->if_group;

                            foreach (array_filter($group_list) as $group_key => $group_each) {

                                $title = mysqli_real_escape_string($tcon, $group_each->title);
                                $user = mysqli_real_escape_string($tcon, $group_each->userID);
                                $priority = mysqli_real_escape_string($tcon, $group_each->priority);
                                $complexity =   mysqli_real_escape_string($tcon, $group_each->complexity);

                                $dbase->execute("INSERT INTO `task_main`(`main`,`task_group`,`title`, `comment`, `priority`, `complexity`, `due_date`, `created_date`, `created_by`, `status`, `assignee`,`assign_date`,`assign_by`) VALUES ('$insID','$type','$title','$comment','$priority','$complexity','$due_date','$full_date','$cUser','NEW','$user','$full_date','$cUser')");
                            }
                        }
                        $response = array('message' => '', 'status' => 'success');
                    }
                }

                if ($mode == 'update_task') {

                    if (isset($send->id) and isset($send->percentage) and isset($send->status)) {

                        $status = mysqli_real_escape_string($tcon, $send->status);
                        $type = isset($send->type) ? mysqli_real_escape_string($tcon, $send->type) : 'general';
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $percentage = mysqli_real_escape_string($tcon, $send->percentage);
                        $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';

                        $dbase->execute("UPDATE `task_main` SET  `task_group`='$type',`modified_by` = '$cUser',`status`='$status',`modified_date`='$full_date',`completion`='$percentage' WHERE `id`='$id' ");
                        if ($comment != '') {
                            $dbase->execute("INSERT INTO `task_comment`(`taskID`, `comment`, `created_date`, `created_by`) VALUES ('$id','$comment','$full_date','$cUser')");
                        }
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

                if ($mode == 'group_items') {

                    if (isset($send->group)) {

                        $group = mysqli_real_escape_string($tcon, $send->group);
                        $loop = $dbase->queryToWhile_2("SELECT task_group_item.title,task_group_item.id,user.userID,task_group_item.groupID,user.first_name,user.last_name,user.dp,task_group_item.priority,task_group_item.complexity FROM `task_group_item` LEFT JOIN `user` ON user.userID = task_group_item.userID WHERE task_group_item.groupID='$group' ");

                        $response = array('loop' => array_filter($loop), 'message' => '', 'status' => 'success');
                    }
                }

                if ($mode == 'get_sub_tasks') {

                    if (isset($send->id)) {

                        $taskID = mysqli_real_escape_string($tcon, $send->id);
                        $sub_list = $dbase->queryToWhile_2("SELECT task_main.have_sub,task_main.main,user.dp,user.first_name,user.last_name,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `user` ON user.userID=task_main.assignee WHERE task_main.main='$taskID' LIMIT 8");

                        $response = array('CU' => $api_row, 'list' => array_filter($sub_list),  'status' => 'success');
                    }
                }

                if ($mode == 'view_task') {

                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);

                        $task_data = $dbase->queryto_fetch_api("SELECT task_main.task_group,task_main.assign_date,task_main.assign_by,user.dp,user.first_name,user.last_name,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.modified_by,task_main.modified_date,task_main.created_date,task_main.comment FROM `task_main` LEFT JOIN `user` ON user.userID=task_main.assignee WHERE task_main.id='$id' ");

                        $task_comments = $dbase->queryToWhile_2("SELECT user.dp,user.first_name,user.last_name,task_comment.id, task_comment.taskID, task_comment.comment, task_comment.created_date, task_comment.created_by, task_comment.modified_date, task_comment.modified_by FROM `task_comment` LEFT JOIN `user` ON user.userID = task_comment.created_by WHERE task_comment.taskID='$id' ");

                        $temp_array = [];
                        $whole_array = [];
                        foreach (array_filter($task_comments) as $comment_key => $comment_val) {

                            $mainID = $comment_val['id'];

                            $sub_loop = $dbase->queryToWhile_2("SELECT user.dp,user.first_name,user.last_name,task_sub_comment.id, task_sub_comment.mainID, task_sub_comment.comment, task_sub_comment.created_date, task_sub_comment.created_by FROM `task_sub_comment` LEFT JOIN `user` ON user.userID = task_sub_comment.created_by WHERE task_sub_comment.mainID='$mainID' ");

                            $temp_array = array('id' => $mainID, 'sub' => array_filter($sub_loop), 'dp' => $comment_val['dp'], 'first_name' => $comment_val['first_name'], 'last_name' => $comment_val['last_name'], 'comment' => $comment_val['comment'], 'created_date' => $comment_val['created_date'], 'created_by' => $comment_val['created_by']);

                            array_push($whole_array, $temp_array);
                        }


                        $created_by = $task_data['created_by'];
                        $assign_by = $task_data['assign_by'];
                        $modified_by = $task_data['modified_by'];
                        $created_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$created_by' ");
                        $modified_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$modified_by' ");
                        $assign_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender` FROM `user` WHERE `userID`='$assign_by' ");


                        $response = array('CU' => $api_row, 'comments' => array_filter($whole_array), 'message' => '', 'status' => 'success', 'task_data' => $task_data, 'added_by' => $created_by_data, 'assign_by' => $assign_by_data, 'modified_by' => $modified_by_data);
                    }
                }
            }
        }
    }
}
echo json_encode($response);
