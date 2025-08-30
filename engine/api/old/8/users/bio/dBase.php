<?php

/**
 
 * User: Muhammed Asif */
/**
 * Description of dBase
 *
 * @author AA
 */
date_default_timezone_set("Asia/Dubai");
class dBase
{



    public $con;
    private $server;
    private $user;
    private $pass;
    private $db;
    private $msgType;
    private $msgText;

    // public $result;


    // function __construct($server = "127.0.0.1", $user = "root", $pass = "", $db = "biometric", $con = "")
    function __construct($server = "www.ireproperty.com", $user = "ireproperty_biouser", $pass = "W.GfUo(hhzl?", $db = "ireproperty_biometric" ,$con="")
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
        $queryto_fetch_f = mysqli_fetch_array($queryto_fetch_r);
        return array_filter($queryto_fetch_f);
    }

    function queryto_fetch_assoc($queryto_fetch_v1)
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
    
    	function dateAnyFormat($intelDNT_v1,$format){
		$properDNT_outa=new DateTime($intelDNT_v1);
		return $properDNT_outa->format($format);
	}


	function emailBodyReport($table,$date,$color){
	return $body='<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8" /><title>Attendance Report</title><meta name="viewport" content="width=device-width, initial-scale=1.0"/></head><body style="margin: 0;background-color:#f0f0f0; padding: 0;"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="padding: 10px 0 30px 0;"><table align="center" border="0" cellpadding="0" cellspacing="0" width="600" style="border: 0px solid #cccccc; border-collapse: collapse;"><tr><td align="center" bgcolor="#fff" style="padding: 40px 0 10px 0; color: #003991; font-size: 33px; font-weight: bold; font-family: Arial, sans-serif;text-decoration:underline"> Attendance Report </td></tr><tr><td align="center" bgcolor="#fff" style="padding: 0px 0 70px 0; color: #153643; font-size: 13px; font-weight: bold; font-family: Arial, sans-serif;"> &copy; Indus Real Estate LLC </td></tr><tr><td bgcolor="#ffffff" style="padding: 0px 15px 40px 15px;"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="color: #153643; font-family: Arial, sans-serif; font-size: 28px;padding-bottom:20px;">Date : <b> '.$date.'</b></td></tr><tr><td width="600" valign="top" ><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td align="center" valign="top" bgcolor="#F0F0F0" style="background-color: #fff;" ><table align="center" bgcolor="#ffffff" border="1" cellpadding="5" style="color: #fff; font-family: Arial, sans-serif; font-size: 16px;width:600px;max-width:600px"><thead bgcolor="#153643" ><tr><th>Employee</th><th>In</th><th>Out</th><th>Work-Hours</th></tr></thead><tbody>'.$table.'</tbody></table><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td width="260" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="padding: 35px 0 5px 0; color: #555; font-family: Arial, sans-serif; font-size: 20px; line-height: 30px;font-weight: bold;"> </td></tr></table></td></tr></table></td></tr></table></td></tr></table></td></tr><tr><td bgcolor="#ccc" style="padding: 20px;"><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td style="color: #333; font-family: Arial, sans-serif; font-size: 13px;" width="75%"> This is a sytem generated email, you were sent this email because you chose to receive updates from Indus Real Estate.  </td></tr></table></td></tr></table></td></tr></table></body></html>';
	}


    
			function sendMailcc($pBody,$to,$subject){
            if($to!=''){
                // 'reyn@indusre.ae',
			$to_mail_pre=array('websupport@indusre.ae','reyn@indusre.ae','krisel@indusre.ae');
            //$to_mail_pre=array('krisel@indusre.ae');	
			$pEmailGmail = 'echosystem@indus-inhouse.com';
			$pPasswordGmail = 'xt$;L@&J3Q~^';
			$transport = Swift_SmtpTransport::newInstance('mail.indus-inhouse.com',25,'')
			->setUsername($pEmailGmail)
			->setPassword($pPasswordGmail);

			$mMailer = Swift_Mailer::newInstance($transport);
			$mEmail = Swift_Message::newInstance();
			$mEmail->setSubject($subject);

			$mEmail->setTo($to);
			$mEmail->setCc($to_mail_pre);
			$mEmail->setFrom(array($pEmailGmail => 'Indus EchoSystem'));
			$mEmail->setBody($pBody, 'text/html');

			if($mMailer->send($mEmail) == 1){
				$send='ok';
			}
			else {
				$send='notok';
			}
            }
			}
			



}
