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
$current_time = date("H:i:s");
$current_year = date("Y");
$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();

$data = json_decode(file_get_contents("php://input"));

if (isset($data->API_KEY)) {
    $key_ = mysqli_real_escape_string($tcon, $data->API_KEY);
    $key = md5($key_);

    // Check API validity
    $api_n = $dbase->countQuery("SELECT `id` FROM `user_access_log` WHERE `token`='$key'");
    if ($api_n == 1) {
        // Fetch user details based on the token
        $api_row = $dbase->queryto_fetch_api("SELECT user.biometric_id, user.userID, user.rank, CONCAT(user.first_name, ' ', user.last_name) AS `name` FROM `user_access_log` LEFT JOIN `user` ON user.userID = user_access_log.userID WHERE user_access_log.token='$key'");
        $cUser = $api_row['userID'];
        $employee_id = $api_row['biometric_id'];

        // Handle the 'send' data if it exists
        if (isset($data->send)) {
            $send = json_decode($data->send);
            if (isset($send->mode)) {
                $mode = mysqli_real_escape_string($tcon, $send->mode);

                // Fetch punch data
                if ($mode == 'punch_data') {
                    $punch_data = $dbase->queryto_fetch_api("SELECT att.dated, att.employee_id, att.check_in, user.branch FROM `att` LEFT JOIN `user` ON user.biometric_id = att.employee_id WHERE att.employee_id = '$employee_id' AND DATE(att.dated) = '$current_date' ORDER BY TIME(att.check_in) ASC LIMIT 1");

                    $last_punch_data = $dbase->queryto_fetch_api("SELECT att.dated, att.employee_id, att.check_in, user.branch FROM `att` LEFT JOIN `user` ON user.biometric_id = att.employee_id WHERE att.employee_id = '$employee_id' AND DATE(att.dated) = '$current_date' ORDER BY TIME(att.check_in) DESC LIMIT 1");

                    // Return punch data
                    $response = array(
                        'last_punch' => $last_punch_data,
                        'punch_data' => $punch_data,
                        'CU' => $api_row,
                        'ip' => $thisip,
                        'browser' => $browser,
                        'status' => 'success'
                    );
                }

                // Update punch-in data
                if ($mode == 'punch_update') {
                    $geo = mysqli_real_escape_string($tcon, $send->geo);

                    // Insert a new punch record into the 'att' table
                    $dbase->execute("INSERT INTO `att`( `employee_id`, `check_in`, `type`, `geo_location`, `dated`) VALUES ('$employee_id', '$current_time', 'web', '$geo', '$current_date')");

                    // Return success response
                    $response = array(
                        'status' => 'success'
                    );
                }
            }
        }
    }
}

echo json_encode($response);
