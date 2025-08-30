<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
include "../../db/dEmail.php";
$dEmail = new dEmail();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$full_date = date("Y-m-d H:i");
$response = array('status' => 'fail', 'message' => 'Something went wrong Please try again');
require_once '../../plugins/lib-swift/swift_required.php';




$data = json_decode(file_get_contents("php://input"));
if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);
    // check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");
    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch_api("SELECT CONCAT(user.first_name,' ',user.last_name) AS `fullname` ,user.userID,user.rank,user.first_name,user.last_name,user.dp FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];
        $cName = $api_row['fullname'];

        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {

                $mode = $send->mode;
                if ($mode == 'add-task') {

                    if (isset($send->title) and isset($send->comment)) {

                        $action =  $send->action;
                        $due_date = isset($send->due_date) ? mysqli_real_escape_string($tcon, $send->due_date) : '';
                        $task_date = isset($send->task_date) ? mysqli_real_escape_string($tcon, $send->task_date) : '';
                        $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        $title = mysqli_real_escape_string($tcon, $send->title);
                        $priority = isset($send->priority) ? mysqli_real_escape_string($tcon, $send->priority) : '';
                        $complexity = isset($send->complexity) ? mysqli_real_escape_string($tcon, $send->complexity) : '';
                        $eta = isset($send->eta) ? mysqli_real_escape_string($tcon, $send->eta) : '';
                        $bucket = isset($send->bucket) ? mysqli_real_escape_string($tcon, $send->bucket) : '';
                        $taskID = isset($send->taskID) ? mysqli_real_escape_string($tcon, $send->taskID) : '';
                        $assignee = isset($send->assignee) ? mysqli_real_escape_string($tcon, $send->assignee) : '';

                        $department='';
                        if($assignee!=''){
                            $assignee_details = $dbase->queryto_fetch_api("SELECT user.department FROM `user` WHERE user.userID='$assignee' ");
                            $department = $assignee_details['department'];
                            
                        }

                        $tag = isset($send->tag) ? $send->tag : [];
                        $utb = isset($send->utb) ? $send->utb : [];

                        if ($action == 'add') {

                            $insID = $dbase->execute_return_id("INSERT INTO `task_main`(`department`,`bucket`,`task_date`,`eta`,`title`, `comment`, `priority`, `complexity`, `due_date`, `created_date`, `created_by`, `status`,`assignee`,`assign_date`,`assign_by`) VALUES ('$department','$bucket','$task_date','$eta','$title','$comment','$priority','$complexity','$due_date','$full_date','$cUser','NEW','$assignee','$full_date','$cUser')");

                            foreach (array_filter($tag) as $tag_item => $tag_value) {
                                $tag_person = mysqli_real_escape_string($tcon, $tag_value);
                                $dbase->execute("INSERT INTO `task_tag`(`userID`,`taskID`, `created_date`, `created_by`) VALUES ('$tag_person','$insID','$full_date','$cUser')");
                            }


                            foreach (array_filter($utb) as $utb_item => $utb_value) {
                                $utb_value_ = mysqli_real_escape_string($tcon, $utb_value);
                                $dbase->execute("INSERT INTO `task_utb`(`userID`,`taskID`, `created_date`, `created_by`) VALUES ('$utb_value_','$insID','$full_date','$cUser')");
                            }

                            if ($cUser != $assignee) {
                                $assignee_data = $dbase->queryto_fetch_api("SELECT user.email FROM `task_main` LEFT JOIN `user` ON task_main.assignee=user.userID WHERE task_main.id='$insID' ");

                                if (isset($assignee_data['email'])) {
                                    $email = $assignee_data['email'];
                                    if ($email != '') {
                                        $body = '<table align="left" width="100%" cellpadding="5"><tr><td>A new task has been assigned to you: ' . $title . '. and requires your attention and expertise.Here are the details of the task:</td></tr><tr><td>Task date :' . $task_date . ' </td></tr><tr><td>Due date : ' . $due_date . ' </td></tr><tr><td>Priority : ' . ucfirst($priority) . ' </td></tr><tr><td>Created by : ' . $cName . ' </td></tr></table>';
                                        $emailhtml = $dEmail->getEmailTemplate('New Task Assigned', $body);
                                        $dEmail->sendMail('New Task', $emailhtml, $email);
                                    }
                                }
                            }
                        } elseif ($action == 'edit' and $taskID != '') {
                            $task_data =  $dbase->queryto_fetch_api("SELECT `assignee`,`assign_date`,`assign_by` FROM  `task_main` WHERE `id`='$taskID' ");
                            $dbase->execute("UPDATE `task_main` SET `bucket`='$bucket',`task_date`='$task_date',`title`='$title',`comment`='$comment',`priority`='$priority',`complexity`='$complexity',`due_date`='$due_date',`modified_by`='$cUser',`modified_date`='$full_date' WHERE `id`='$taskID' ");

                            $existingItems = $dbase->queryToWhile_2("SELECT `userID` FROM `task_tag` WHERE `taskID`='$taskID'  ");

                            $itemsToAdd = [];
                            foreach ($tag as $item) {
                                if (!in_array($item, $existingItems)) {
                                    $itemsToAdd[] = $item;
                                }
                            }
                            $dbase->execute("DELETE FROM  `task_tag` WHERE `userID` NOT IN ('" . implode("','", $tag) . "')");
                            foreach (array_filter($itemsToAdd) as $key_tag => $value_tag) {
                                $check_tag =  $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM  `task_tag` WHERE `taskID`='$taskID' AND `userID`='$value_tag' ");
                                if ($check_tag['count'] == 0) {
                                    $dbase->execute("INSERT INTO `task_tag`(`userID`,`taskID`, `created_date`, `created_by`) VALUES ('$value_tag','$taskID','$full_date','$cUser')");
                                }
                            }

                            $existingUtb = $dbase->queryToWhile_2("SELECT `userID` FROM `task_utb` WHERE `taskID`='$taskID'  ");

                            $itemsToAddUTB = [];
                            foreach ($utb as $item_utb) {
                                if (!in_array($item_utb, $existingUtb)) {
                                    $itemsToAddUTB[] = $item_utb;
                                }
                            }
                            $dbase->execute("DELETE FROM  `task_utb` WHERE `userID` NOT IN ('" . implode("','", $utb) . "')");
                            foreach (array_filter($itemsToAddUTB) as $key_utb => $value_utb) {
                                $check_tub =  $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM  `task_utb` WHERE `taskID`='$taskID' AND `userID`='$value_utb' ");
                                if ($check_tub['count'] == 0) {
                                    $dbase->execute("INSERT INTO `task_utb`(`userID`,`taskID`, `created_date`, `created_by`) VALUES ('$value_utb','$taskID','$full_date','$cUser')");
                                }
                            }
                        }

                        $response = array('message' => '', 'status' => 'success');
                    }
                }



                if ($mode == 'delete-task') {
                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("UPDATE `task_main` SET `is_deleted`='YES' WHERE `id`='$id' ");
                        $response = array('message' => '', 'status' => 'success');
                    }
                }



                if ($mode == 'update_task') {

                    if (isset($send->id) and isset($send->percentage) and isset($send->status)) {

                        $status = mysqli_real_escape_string($tcon, $send->status);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $percentage = mysqli_real_escape_string($tcon, $send->percentage);
                        $comment = isset($send->comment) ? mysqli_real_escape_string($tcon, $send->comment) : '';
                        $start_date = isset($send->start_date) ? mysqli_real_escape_string($tcon, $send->start_date) : '';
                        $finish_date = isset($send->finish_date) ? mysqli_real_escape_string($tcon, $send->finish_date) : '';

                        if($status=='DONE'){ $dbase->execute("UPDATE `task_main` SET `toplist`='0' WHERE `id`='$id' "); }

                        $dbase->execute("UPDATE `task_main` SET `finish_date`='$finish_date',`start_date`='$start_date',`modified_by` = '$cUser',`status`='$status',`modified_date`='$full_date',`completion`='$percentage' WHERE `id`='$id' ");
                        if ($comment != '') {
                            $dbase->execute("INSERT INTO `task_comment`(`taskID`, `comment`, `created_date`, `created_by`) VALUES ('$id','$comment','$full_date','$cUser')");

                            $assignee_data = $dbase->queryto_fetch_api("SELECT user.email FROM `task_main` LEFT JOIN `user` ON task_main.assign_by=user.userID WHERE task_main.id='$id' ");
                            if (isset($assignee_data['email'])) {
                                $email = $assignee_data['email'];
                                if ($email != '') {
                                    // craft new task email
                                    $body = '<table align="left" width="100%" cellpadding="5"><tr><td>There is an update on a task you created and requires your attention and expertise.Here are the details of the task:</td></tr><tr><td>Task Completion :' . $percentage . '% </td></tr><tr><td>Comment : ' . $comment . ' </td></tr><tr><td>Updated by : ' . $cName . ' </td></tr></table>';
                                    $emailhtml = $dEmail->getEmailTemplate('Task Updated', $body);
                                    $dEmail->sendMail('Task Updated', $emailhtml, $email);
                                }
                            }
                        }
                        $response = array('message' => '', 'status' => 'success');
                    }
                }


                if ($mode == 'remove_tag') {

                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("DELETE FROM `task_tag` WHERE  `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'remove_utb') {

                    if (isset($send->id)) {
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $dbase->execute("DELETE FROM `task_utb` WHERE  `id`='$id' ");
                        $response = array('status' => 'success');
                    }
                }

    
    

if ($mode == 'add_daily_task') {
    
                    if (isset($send->list)) {
                    
                    
                    
                    
                     $response = array('message' => 'Data updated successfully', 'status' => 'success');   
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

                if ($mode == 'transfer_task') {
                    if (isset($send->comment) and isset($send->id) and isset($send->user)) {

                        $comment = mysqli_real_escape_string($tcon, $send->comment);
                        $id = mysqli_real_escape_string($tcon, $send->id);
                        $new_user = mysqli_real_escape_string($tcon, $send->user);
                        $task_data = $dbase->queryto_fetch_api("SELECT `assignee`,`assign_date` FROM `task_main` WHERE `id`='$id' ");
                        if (isset($task_data['assignee'])) {
                            $assignee = mysqli_real_escape_string($tcon, $task_data['assignee']);
                            $assign_date = mysqli_real_escape_string($tcon, $task_data['assign_date']);
                            $dbase->execute("INSERT INTO `task_assign_history`( `assignee`, `taskID`, `comment`, `assign_date`, `transfer_date`) VALUES ('$assignee','$id','$comment','$assign_date','$full_date')");
                            $dbase->execute("UPDATE `task_main` SET `assignee`='$new_user' , `assign_date`='$full_date' WHERE `id`='$id' ");
                            $response = array('message' => '', 'status' => 'success');
                        }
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
                        $sub_list = $dbase->queryToWhile_2("SELECT task_main.have_sub,task_main.main,user.dp,user.first_name,user.last_name,task_main.status,task_main.priority,task_main.id,task_main.title,user.gender,task_main.created_by,task_main.due_date,task_main.created_date,task_main.completion FROM `task_main` LEFT JOIN `user` ON user.userID=task_main.assignee WHERE task_main.main='$taskID' LIMIT 28");

                        $response = array('CU' => $api_row, 'list' => array_filter($sub_list),  'status' => 'success');
                    }
                }

                if ($mode == 'task-report-single') {

                    $my_query = " ( task_main.created_by='$cUser' OR task_main.assignee='$cUser' ) ";
                    $restrict_query = " AND task_main.is_deleted <> 'YES'  ";
                    $status_group = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,task_main.status FROM `task_main` WHERE " . $my_query . " " . $restrict_query . " GROUP BY task_main.status ");
                    $total_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE " . $my_query . " " . $restrict_query . " ");
                    $assignee_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.assignee='$cUser'  " . $restrict_query . "  ");
                    $created_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main`  WHERE task_main.created_by='$cUser' " . $restrict_query . " ");
                    $utb_task = [];
                    $utb_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_utb` LEFT JOIN `task_main` ON task_main.id=task_utb.taskID  WHERE task_utb.userID='$cUser' " . $restrict_query . " ");
                    $high_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.priority ='high' AND task_main.assignee='$cUser' " . $restrict_query . " ");
                    $new_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_main` WHERE task_main.status ='NEW' AND task_main.assignee='$cUser' " . $restrict_query . " ");
                    $tagged_task = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `task_tag` LEFT JOIN `task_main` ON task_main.id=task_tag.taskID WHERE " . $my_query . " " . $restrict_query . " GROUP BY task_main.id ");




                    $chart_loop_all = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,DATE(task_main.task_date) AS `date` FROM `task_main` WHERE task_main.assignee='$cUser' " . $restrict_query . " GROUP BY DATE(task_main.task_date) ORDER BY DATE(task_main.task_date) DESC LIMIT 7");

                    $chart_loop_done = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,DATE(task_main.task_date) AS `date` FROM `task_main` WHERE task_main.status ='DONE' AND task_main.assignee='$cUser' " . $restrict_query . " GROUP BY DATE(task_main.task_date) ORDER BY DATE(task_main.task_date) DESC LIMIT 7");

                    $chart_loop_pending = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,DATE(task_main.task_date) AS `date` FROM `task_main` WHERE task_main.status ='NEW' AND task_main.assignee='$cUser' " . $restrict_query . " GROUP BY DATE(task_main.task_date) ORDER BY DATE(task_main.task_date) DESC LIMIT 7");

                    $chart_loop_open = $dbase->queryToWhile_2("SELECT COUNT(*) AS `count`,DATE(task_main.task_date) AS `date` FROM `task_main` WHERE task_main.status ='OPEN' AND task_main.assignee='$cUser' " . $restrict_query . " GROUP BY DATE(task_main.task_date) ORDER BY DATE(task_main.task_date) DESC LIMIT 7");

                    $utb_group = $dbase->queryToWhile_2("SELECT user.gender,user.dp,COUNT(*) AS `count`,task_utb.userID,CONCAT(user.first_name,' ',user.last_name) AS `full_name` FROM `task_utb` LEFT JOIN `user` ON user.userID = task_utb.userID LEFT JOIN `task_main` ON task_main.id=task_utb.userID WHERE " . $my_query . " " . $restrict_query . " GROUP BY task_utb.userID ");


                    $response = array('CU' => $api_row, 'status_group' => array_filter($status_group),  'status' => 'success', 'total' => $total_task['count'], 'assignee_count' => $assignee_task['count'], 'created_count' => $created_task['count'], 'utb_count' => $utb_task['count'], 'high_count' => $high_task['count'], 'pending_count' => $new_task['count'], 'chart_loop' => array_filter($chart_loop_all), 'chart_loop_done' => array_filter($chart_loop_done), 'chart_loop_pending' => array_filter($chart_loop_pending), 'chart_loop_open' => array_filter($chart_loop_open), 'utb_group' => array_filter($utb_group), 'tag_count' => $tagged_task['count']);
                }


                if ($mode == 'tag_list') {
                    if (isset($send->taskID)) {
                        $taskID = mysqli_real_escape_string($tcon, $send->taskID);
                        $tag_list = $dbase->queryToWhile_2("SELECT user.first_name,task_tag.created_date,task_tag.userID,CONCAT(user.first_name,' ',user.last_name) AS `full_name`,user.dp,user.gender,user.department FROM `task_tag` LEFT JOIN `user` ON user.userID = task_tag.userID WHERE task_tag.taskID='$taskID' ");
                        $utb_list = $dbase->queryToWhile_2("SELECT user.first_name,task_utb.created_date,task_utb.userID,CONCAT(user.first_name,' ',user.last_name) AS `full_name`,user.dp,user.gender,user.department FROM `task_utb` LEFT JOIN `user` ON user.userID = task_utb.userID WHERE task_utb.taskID='$taskID' ");
                        $response = array('CU' => $api_row, 'tag_list' => array_filter($tag_list), 'utb_list' => array_filter($utb_list), 'status' => 'success');
                    }
                }


                if ($mode == 'add_to_bucket') {

                    if (isset($send->bucket)) {
                        $bucket = mysqli_real_escape_string($tcon, $send->bucket);
                        $lid = json_decode($send->task, true);
                        $arsiz = sizeof(array_filter($lid));

                        if ($arsiz > 0) {
                            for ($i = 0; $i < $arsiz; $i++) {
                                $lar = $lid[$i];
                                $dbase->execute("UPDATE `task_main` SET `bucket`='$bucket' WHERE `id`='$lar' ");
                            }
                        }
                        $response = array('status' => 'success');
                    }
                }

                if ($mode == 'view_task') {

                    if (isset($send->id)) {

                        $id = mysqli_real_escape_string($tcon, $send->id);

                        $task_data = $dbase->queryto_fetch_api("SELECT task_main.assign_date,user.dp,CONCAT(user.first_name,' ',user.last_name) AS `full_name`, user.last_name,user.first_name,_datatypes.name AS `bucket_name` ,task_main.bucket,DATE(task_main.task_date) AS `task_date` ,task_main.complexity,task_main.department,task_main.assign_date,task_main.status,task_main.priority,task_main.id,task_main.title,task_main.created_by,task_main.due_date,task_main.modified_by,task_main.modified_date,task_main.created_date,task_main.comment,task_main.start_date,task_main.finish_date,task_main.assign_by FROM `task_main` LEFT JOIN `_datatypes` ON _datatypes.slug=task_main.bucket LEFT JOIN `user` ON user.userID = task_main.assignee WHERE task_main.id='$id' ");

                        $task_tags = $dbase->queryToWhile_2("SELECT task_tag.id,task_tag.created_date,user.dp,task_tag.userID,CONCAT(user.first_name,' ',user.last_name) AS `full_name` FROM `task_tag` LEFT JOIN `user` ON user.userID =task_tag.userID WHERE task_tag.taskID='$id' ");
                        $task_utb = $dbase->queryToWhile_2("SELECT task_utb.id,task_utb.created_date,user.dp,task_utb.userID,CONCAT(user.first_name,' ',user.last_name) AS `full_name` FROM `task_utb` LEFT JOIN `user` ON user.userID =task_utb.userID WHERE task_utb.taskID='$id' ");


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
                        $modified_by = $task_data['modified_by'];
                        $assign_by = $task_data['assign_by'];

                        $created_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender`,`userID` FROM `user` WHERE `userID`='$created_by' ");
                        $modified_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender`,`userID` FROM `user` WHERE `userID`='$modified_by' ");
                        $assign_by_data = $dbase->queryto_fetch_api("SELECT `first_name`,`last_name`,`dp`,`email`,`phone`,`gender`,`userID` FROM `user` WHERE `userID`='$assign_by' ");

                        $assign_history = $dbase->queryToWhile_2("SELECT user.dp,CONCAT(user.first_name,' ', user.last_name) AS `full_name`,task_assign_history.comment,task_assign_history.assign_date,task_assign_history.transfer_date FROM `task_assign_history` LEFT JOIN `user` ON task_assign_history.assignee=user.userID WHERE task_assign_history.taskID ='$id' ");


                        $response = array('assign_by' => $assign_by_data, 'assign_history' => array_filter($assign_history), 'CU' => $api_row, 'comments' => array_filter($whole_array),  'status' => 'success', 'task_data' => $task_data, 'added_by' => $created_by_data, 'modified_by' => $modified_by_data,  'tag_list' => array_filter($task_tags), 'task_utb' => array_filter($task_utb));
                    }
                }
                
                
                if ($mode == 'add_to_top') {

                    if (isset($send->toplist)) {
                        $value = mysqli_real_escape_string($tcon, $send->value);
                        $lid = json_decode($send->toplist, true);
                        $arsiz = sizeof(array_filter($lid));

                        if ($arsiz > 0) {
                            for ($i = 0; $i < $arsiz; $i++) {
                                $lar = $lid[$i];                                
                                $dbase->execute("UPDATE `task_main` SET `toplist`='$value' WHERE `id`='$lar' ");
                            }
                        }
                        $response = array('status' => 'success');
                    }
                }
                
                
                
            }
        }
    }
}
echo json_encode($response);
