<?php
include "../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$response = array('status' => 'fail', 'message' => 'No action taken');
$full_date = date("Y-m-d H:i:s");
$current_date = date("Y-m-d");

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);

    // Check API Validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key' ");

    if ($api_n == 1) {
        $api_row = $dbase->queryto_fetch("SELECT user.userID,user.rank,user.type FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key' ");
        $cUser = $api_row['userID'];
        $cRank = $api_row['rank'];

        if (isset($data->send)) {
            $send = json_decode($data->send);

            if (isset($send->mode)) {
                switch ($send->mode) {
                    case 'get_versions':
                        $versions = $dbase->queryToWhile_2("SELECT * FROM `versions` ORDER BY `updated_date` DESC");
                        $response = array('data' => array_filter($versions), 'status' => 'success');
                        break;

                    case 'add_version':
                        // Validate required fields
                        if (!isset($send->app_name) || !isset($send->version) || !isset($send->notes)) {
                            $response = array('status' => 'fail', 'message' => 'Missing required fields: app_name, version and notes are required');
                            break;
                        }

                        $app_name = mysqli_real_escape_string($tcon, $send->app_name);
                        $version = mysqli_real_escape_string($tcon, $send->version);
                        $notes = mysqli_real_escape_string($tcon, $send->notes);
                        $updated_date = isset($send->updated_date) ? mysqli_real_escape_string($tcon, $send->updated_date) : $current_date;
                        $created_date = isset($send->created_date) ? mysqli_real_escape_string($tcon, $send->created_date) : $current_date;

                        $query = "INSERT INTO `versions` (`app_name`, `version`, `notes`, `updated_date`, `created_date`)
                                 VALUES ('$app_name', '$version', '$notes', '$updated_date', '$created_date')";

                        // Use execute_return_id like the working task API
                        $insert_id = $dbase->execute_return_id($query);

                        if ($insert_id) {
                            $response = array('status' => 'success', 'message' => 'Version added successfully', 'id' => $insert_id);
                        } else {
                            $mysql_error = mysqli_error($tcon);
                            $response = array('status' => 'fail', 'message' => 'Failed to add version: ' . $mysql_error);
                        }
                        break;

                    case 'delete_version':
                        if (!isset($send->id)) {
                            $response = array('status' => 'fail', 'message' => 'Missing required field: id is required');
                            break;
                        }

                        $id = mysqli_real_escape_string($tcon, $send->id);

                        // Check if version exists before deleting
                        $version_exists = $dbase->countQuery("SELECT `id` FROM `versions` WHERE `id`=$id");
                        if ($version_exists == 0) {
                            $response = array('status' => 'fail', 'message' => 'Version not found with ID: ' . $id);
                            break;
                        }

                        $query = "DELETE FROM `versions` WHERE `id`=$id";

                        // Use execute like the working task API
                        $delete_result = $dbase->execute($query);

                        if ($delete_result) {
                            $response = array('status' => 'success', 'message' => 'Version deleted successfully');
                        } else {
                            $mysql_error = mysqli_error($tcon);
                            $response = array('status' => 'fail', 'message' => 'Failed to delete version: ' . $mysql_error);
                        }
                        break;

                    default:
                        $response = array('status' => 'fail', 'message' => 'Invalid mode: ' . $send->mode);
                        break;
                }
            } else {
                $response = array('status' => 'fail', 'message' => 'No mode specified');
            }
        } else {
            $response = array('status' => 'fail', 'message' => 'No send data');
        }
    } else {
        $response = array('status' => 'fail', 'message' => 'Invalid API key');
    }
} else {
    $response = array('status' => 'fail', 'message' => 'No API key provided');
}

echo json_encode($response);
?>
