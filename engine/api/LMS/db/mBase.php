<?php

/**
 
 * User: Muhammed Asif */
/**
 * Description of dBase
 *
 * @author AA
 */
date_default_timezone_set("Asia/Dubai");
class mBase
{



    public $con;
    private $server;
    private $user;
    private $pass;
    private $db;
    private $msgType;
    private $msgText;

    // public $result;


    // function __construct($server = "127.0.0.1", $user = "root", $pass = "", $db = "indus_accounts", $con = "")
    function __construct($server = "www.indus-office.com", $user = "indusoffice_accounts_user", $pass = "dkp@7bETS+#[", $db = "indusoffice_lms" ,$con="")
    {
        $this->server = $server;
        $this->user = $user;
        $this->pass = $pass;
        $this->db = $db;
        $this->con = mysqli_connect($this->server, $this->user, $this->pass);
    }

    public function execute($query)
    {
        $this->open();

        $result = mysqli_query($this->con, $query) or die(" " . mysqli_error($this->con));
        $this->close();
        return $result;
    }

    public function open()
    {
        $this->con = mysqli_connect($this->server, $this->user, $this->pass);
        if (!$this->con) {
            $this->msgText = 'Not connected : ' . mysqli_error($this->con);
            $this->msgType = "Error";
        }

        $db_selected = mysqli_select_db($this->con, $this->db);
        if (!$db_selected) {
            $this->msgText = 'Can\'t use database : ' . mysqli_error($this->con);
            $this->msgType = "Error";
        }
    }

    public function getNextId($table, $id)
    {
        $this->open();
        $query = "select ifnull(MAX(id),0) from " . $table;
        $result = mysqli_query($this->con, $query);
        if ($result != "") {
            while ($row = mysqli_fetch_array($result)) {
                $id = $row[0];
            }
        }
        $this->close();
        return $id + 1;
    }

    public function close()
    {
        $this->con = mysqli_connect($this->server, $this->user, $this->pass);
        mysqli_close($this->con);
    }

    public function Count($query)
    {
        $this->open();
        $sql = mysqli_num_rows($query);

        $this->close();
        return $sql;
    }

    public function CountQuery($CountQuery)
    {
        $CountQuery_q = $this->execute($CountQuery);
        $sql = mysqli_num_rows($CountQuery_q);
        return $sql;
    }



    //insert into user_course

    public function insert($postedarray, $table)
    {
        $this->open();
        $columns = '';
        $data = '';
        //$postedarray['creation_date']=  date("Y/m/d");
        foreach ($postedarray as $key => $val) {
            if ($key != 'mod' && $key != 'submit' && $key != 'id' && $key != 'awas_btn_add') {

                $columns .= ',' . $key;
                $data .= ',' . "'" . mysqli_real_escape_string($this->con, $val) . "'";
            }
        }

        $primary_get = mysqli_fetch_array($this->execute("SHOW INDEX FROM " . $table . " where `Key_name` = 'PRIMARY'"));
        $primary_name = $primary_get['Column_name'];

        $primary_id  = $this->getNextId($table, $primary_name);

        $query = "INSERT INTO " . $table . " ($primary_name $columns) VALUES($primary_id  $data)";


        $this->execute($query);

        if (@mysqli_error($this->con) == "") {
            $this->setMsgType("Success");
            $this->setMsgText("Inserted successfully");
        } else {
            $this->setMsgType("Error");
            $this->setMsgText("could not Inserted !");
        }
        $this->close();
        return $primary_id;
    }


    public function execute_return_id($query)
    {
        $this->open();
        $result = mysqli_query($this->con, $query) or die(" " . mysqli_error($this->con));
        return mysqli_insert_id($this->con);
        $this->close();
    }


    public function update($postedarray, $table, $unique_id)
    {

        $this->open();
        foreach ($postedarray as $key => $val) {
            if ($key != 'mod' && $key != 'submit' && $key != 'id' && $key != 'awas_btn_add') {
                $columns[] = $key;
                $data[] = mysqli_real_escape_string($this->con, $val);
            }
        }



        $queryvalue = '';

        for ($i = 0; $i < count($columns); $i++) {

            if ($i == 0) {
                $queryvalue = "$columns[$i]='$data[$i]'";
            } else {

                $queryvalue .= "," . "$columns[$i]='$data[$i]'";
            }
        }
        $primary_get = mysqli_fetch_array($this->execute("SHOW INDEX FROM " . $table . " where `Key_name` = 'PRIMARY'"));
        $primary_name = $primary_get['Column_name'];


        $query = "UPDATE  " . $table . " SET  " . $queryvalue . "  WHERE  " . $primary_name . " = '" . $unique_id . "';";

        $this->execute($query);
        if (@mysqli_error($this->con) == "") {
            $this->setMsgType("Success");
            $this->setMsgText(" updated successfully");
        } else {
            $this->setMsgType("Error");
            $this->setMsgText(" could not update !");
        }
        $this->close();
    }



    public function getMsgType()
    {
        return $this->msgType;
    }

    public function setMsgType($msgType)
    {
        $this->msgType = $msgType;
    }

    public function getMsgText()
    {
        return $this->msgText;
    }

    public function setMsgText($msgText)
    {
        $this->msgText = $msgText;
    }




    function getUserIP()
    {
        $client  = @$_SERVER['HTTP_CLIENT_IP'];
        $forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
        $remote  = $_SERVER['REMOTE_ADDR'];

        if (filter_var($client, FILTER_VALIDATE_IP)) {
            $ip = $client;
        } elseif (filter_var($forward, FILTER_VALIDATE_IP)) {
            $ip = $forward;
        } else {
            $ip = $remote;
        }

        return $ip;
    }

    function runQuery($query)
    {
        $this->open();

        // $result= mysqli_query($this->con, $query) or die(" " . mysqli_error($this->con));

        $result = mysqli_query($this->con, $query) or die(" " . mysqli_error($this->con));
        while ($row = mysqli_fetch_assoc($result)) {
            $resultset[] = $row;
        }
        if (!empty($resultset))
            return $resultset;
    }


    function queryToWhile($queryToWhile_v1)
    {
        $queryToWhile_r = $this->execute($queryToWhile_v1);
        while ($queryToWhile_f[] = mysqli_fetch_array($queryToWhile_r)) {
        }
        return $queryToWhile_f;
    }

    function queryToWhile_2($query)
    {
        $e = $this->execute($query);
        while ($f[] = mysqli_fetch_assoc($e)) {
        }
        return $f;
    }

    function queryto_fetch($queryto_fetch_v1)
    {
        $queryto_fetch_r = $this->execute($queryto_fetch_v1);
        $queryto_fetch_f = mysqli_fetch_assoc($queryto_fetch_r);
        return array_filter($queryto_fetch_f);
    }

    function queryto_fetch_api($queryto_fetch_v1)
    {
        $queryto_fetch_r = $this->execute($queryto_fetch_v1);
        $queryto_fetch_f = mysqli_fetch_assoc($queryto_fetch_r);
        return $queryto_fetch_f;
    }

    function createSlug_db($slug)
    {
        $lettersNumbersSpacesHyphens = '/[^\-\s\pN\pL]+/u';
        $spacesDuplicateHypens = '/[\-\s]+/';

        $slug = preg_replace($lettersNumbersSpacesHyphens, '', $slug);
        $slug = preg_replace($spacesDuplicateHypens, '-', $slug);

        $slug = trim($slug, '-');

        return mb_strtolower($slug, 'UTF-8');
    }


    function dateDiffer($dateDiffer_v1, $dateDiffer_v2)
    {
        $then = new DateTime($dateDiffer_v1);
        $now = new DateTime($dateDiffer_v2);
        $sinceThen = $then->diff($now);
        return array(
            'y' => $sinceThen->y,
            'm' => $sinceThen->m,
            'd' => $sinceThen->d,
            'h' => $sinceThen->h,
            'i' => $sinceThen->i
        );
    }


    function compareDate($date_, $today_)
    {
        $date = new DateTime($date_);
        $today = new DateTime($today_);

        if ($date > $today) {
            return "VALID";
        } else {
            return "EXPIRED";
        }
    }




    function pushNotification($type, $action, $from, $to, $ref, $text, $title)
    {
        $dateNoti = date("Y-m-d H:i");
        $this->execute("INSERT INTO `notification`(`to_user`, `from_user`, `type`,`action`, `ref`, `text`,`title`, `status`, `created_date`)VALUES('$to','$from','$type','$action','$ref','$text','$title',0,'$dateNoti') ");
        return TRUE;
    }


    function dateAnyFormat($intelDNT_v1, $format)
    {
        $properDNT_outa = new DateTime($intelDNT_v1);
        return $properDNT_outa->format($format);
    }


    function getBrowser()
    {
        $u_agent = $_SERVER['HTTP_USER_AGENT'];
        $bname = 'Unknown';
        $platform = 'Unknown';
        $version = "";

        //First get the platform?
        if (preg_match('/linux/i', $u_agent)) {
            $platform = 'linux';
        } elseif (preg_match('/macintosh|mac os x/i', $u_agent)) {
            $platform = 'mac';
        } elseif (preg_match('/windows|win32/i', $u_agent)) {
            $platform = 'windows';
        }

        // Next get the name of the useragent yes seperately and for good reason
        if (preg_match('/MSIE/i', $u_agent) && !preg_match('/Opera/i', $u_agent)) {
            $bname = 'Internet Explorer';
            $ub = "MSIE";
        } elseif (preg_match('/Firefox/i', $u_agent)) {
            $bname = 'Mozilla Firefox';
            $ub = "Firefox";
        } elseif (preg_match('/OPR/i', $u_agent)) {
            $bname = 'Opera';
            $ub = "Opera";
        } elseif (preg_match('/Chrome/i', $u_agent) && !preg_match('/Edge/i', $u_agent)) {
            $bname = 'Google Chrome';
            $ub = "Chrome";
        } elseif (preg_match('/Safari/i', $u_agent) && !preg_match('/Edge/i', $u_agent)) {
            $bname = 'Apple Safari';
            $ub = "Safari";
        } elseif (preg_match('/Netscape/i', $u_agent)) {
            $bname = 'Netscape';
            $ub = "Netscape";
        } elseif (preg_match('/Edge/i', $u_agent)) {
            $bname = 'Edge';
            $ub = "Edge";
        } elseif (preg_match('/Trident/i', $u_agent)) {
            $bname = 'Internet Explorer';
            $ub = "MSIE";
        }

        // finally get the correct version number
        $known = array('Version', $ub, 'other');
        $pattern = '#(?<browser>' . join('|', $known) .
            ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
        if (!preg_match_all($pattern, $u_agent, $matches)) {
            // we have no matching number just continue
        }
        // see how many we have
        $i = count($matches['browser']);
        if ($i != 1) {
            //we will have two since we are not using 'other' argument yet
            //see if version is before or after the name
            if (strripos($u_agent, "Version") < strripos($u_agent, $ub)) {
                // $version= $matches['version'][0];
            } else {
                // $version= $matches['version'][1];
            }
        } else {
            // $version= $matches['version'][0];
        }

        // check if we have a number
        // if ($version==null || $version=="") {$version="?";}

        return array(
            'userAgent' => $u_agent,
            'name'      => $bname,
            // 'version'   => $version,
            'platform'  => $platform,
            'pattern'    => $pattern
        );
    }
    
    

    function utf8_converter($array)
    {
        array_walk_recursive($array, function (&$item, $key) {
            if (!mb_detect_encoding($item, 'utf-8', true)) {
                $item = utf8_encode($item);
            }
        });
        return $array;
    }



}
