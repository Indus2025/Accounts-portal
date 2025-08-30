<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$dated = date("Y-m-d H:i");
$out = [
    'status' => 'false',
    'msg' => 'Access denied',
    'token' => '',
    'name' => '',
    'dp' => '',
    'permission_set' => []
];

$ua = $dbase->getBrowser();
$browser = $ua['name'];
$os = $ua['platform'];
$thisip = $dbase->getUserIP();
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->username) || !isset($data->password)) {
    echo json_encode($out);
    exit;
}

$username = $dbase->sanitize($data->username);
$password = md5($data->password);
$api_key = md5(uniqid());

$check_user = $dbase->queryto_fetch_api("SELECT `id`, `userID` FROM `user_login` WHERE `username`='$username' AND `status`=0");
if ($check_user) {
    $ufound = $check_user['id'];
    $check_pass = $dbase->CountQuery("SELECT `id` FROM `user_login` WHERE `id`='$ufound' AND `password`='$password'");

    if ($check_pass == 1) {
        $user = $dbase->queryto_fetch_api("SELECT user.userID, user.first_name, user.last_name, user.dp FROM `user_login` LEFT JOIN `user` ON user.userID = user_login.userID WHERE user_login.id='$ufound'");
        if ($user) {
            $userID = $user['userID'];
            $api_key_in = md5($api_key);
            $dbase->execute("DELETE FROM `user_access_log` WHERE `userID`='$userID' AND `status`=1 AND `ip`='$thisip' AND `browser`='$browser' AND `os`='$os'");
            $dbase->execute("INSERT INTO `user_access_log` (`userID`,`token`,`dated`,`ip`,`os`,`browser`) VALUES ('$userID','$api_key_in','$dated','$thisip','$os','$browser')");

            $permissions = $dbase->queryto_fetch_api("SELECT * FROM `permission_set` WHERE userID='$ufound'");

            $out = [
                'status' => 'true',
                'msg' => 'Hi ' . $user['first_name'] . ', welcome back.',
                'token' => $api_key,
                'name' => $user['first_name'] . ' ' . $user['last_name'],
                'dp' => $user['dp'],
                'permission_set' => $permissions
            ];
        }
    } else {
        $out['msg'] = 'Access denied, wrong password';
    }
} else {
    $out['msg'] = 'Access denied, not authorized';
}

echo json_encode(array_filter($out));
