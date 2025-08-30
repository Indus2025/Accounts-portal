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


    // function __construct($server = "127.0.0.1", $user = "root", $pass = "", $db = "indus_accounts", $con = "")
    function __construct($server = "localhost", $user = "indusinhouse_user", $pass = "abv_+8+!*eV_", $db = "indusinhouse_tester", $con = "")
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
        return $queryto_fetch_f;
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
    function createSlug($slug)
    {
        $lettersNumbersSpacesHyphens = '/[^\-\s\pN\pL]+/u';
        $spacesDuplicateHypens = '/[\-\s]+/';

        $slug = preg_replace($lettersNumbersSpacesHyphens, '', $slug);
        $slug = preg_replace($spacesDuplicateHypens, '_', $slug);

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

    function checkDealCompletion($id)
    {
        $deal_data = $this->queryto_fetch_api("SELECT deal.first_party, deal.second_party,deal.category FROM `deal` WHERE deal.id = '$id' ");
        $category = $deal_data['category'];
        $paramters = $this->queryToWhile_2("SELECT `slug`,`score` FROM `_parameters` WHERE `type`='deal' ");
        $attachment_types = $this->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachment_types`  WHERE `doc_for`='deal' AND `is_required`='YES' GROUP BY `category` ");

        // if(isset($attachment_types['count']) AND $attachment_types['count']>0 ){
        $required_docs = $attachment_types['count'];
        // }
        $attachment_list = $this->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM  `attachments` LEFT JOIN  `attachment_types` ON attachment_types.slug = attachments.doc_type WHERE attachment_types.doc_for='deal' AND attachment_types.is_required='YES' AND attachments.refID='$id' ");
        $attach_docs = $attachment_list['count'];

        $firs_party = $deal_data['first_party'];
        $secon_party = $deal_data['second_party'];
        $first_party = $this->queryto_fetch_api("SELECT `profile_completion` FROM `customer` WHERE `id` = '$firs_party' ");
        $second_party = $this->queryto_fetch_api("SELECT `profile_completion` FROM `customer` WHERE `id` = '$secon_party' ");

        $invoices = $this->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum`,SUM(`total_amount`) AS `total_amount` FROM `invoices` WHERE invoices.dealID ='$id' AND invoices.is_valid<>'NO' ");
        $voucher_list = $this->queryto_fetch_api("SELECT SUM(reciept_voucher_item.voucher_percentage) AS `sum`,SUM(reciept_voucher_item.amount) AS `total_amount` FROM `reciept_voucher_item` LEFT JOIN `invoices` ON invoices.id =reciept_voucher_item.refID  WHERE  invoices.dealID ='$id' AND reciept_voucher_item.type='invoice' ");


        $fist_party_completion = $first_party['profile_completion'];
        $second_party_completion = $second_party['profile_completion'];
        $total_par_score = 0;
        foreach (array_filter($paramters) as $param_key => $param_value) {
            $slug_par = $param_value['slug'];
            $score_par = $param_value['score'];

            if ($slug_par == 'aml_docs') {
                $aml_docs_first = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$firs_party' AND `doc_type`= 'screening_report' ");
                $aml_docs_second = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$secon_party' AND `doc_type`= 'screening_report' ");
                $aml_docs_count = $aml_docs_second['count'] + $aml_docs_first['count'];
                $aml_docs = ($aml_docs_count / 2) * 100;
                $final_aml_score = ($aml_docs * $score_par) / 100;
                $total_par_score = $total_par_score + $final_aml_score;
            } elseif ($slug_par == 'first_party') {
                $fp_score = ($fist_party_completion / 100) * 20;
                $total_par_score = $total_par_score + $fp_score;
            } elseif ($slug_par == 'second_party') {
                $sp_score = ($second_party_completion / 100) * 20;
                $total_par_score = $total_par_score + $sp_score;
            } elseif ($slug_par == 'invoice') {
                $invoice_score = ($invoices['sum'] / 100) * 10;
                $total_par_score = $total_par_score + $invoice_score;
            } elseif ($slug_par == 'commission_recieved') {
                if (isset($invoices['total_amount']) and isset($voucher_list['total_amount'])) {
                    $commission_score_percent = ($invoices['total_amount'] / $voucher_list['total_amount']) * 100;
                    $commission_score = ($commission_score_percent / 100) * 10;
                    $commission_score = round($commission_score);
                    if ($commission_score > 10) {
                        $commission_score = 10;
                    }
                } else {
                    $commission_score = 0;
                }
                $total_par_score = $total_par_score + $commission_score;
            } elseif ($slug_par == 'attachments') {
                $attach_ratio_ = ($attach_docs / $required_docs);
                if ($attach_ratio_ > 1) {
                    $attachments_score = 20;
                } else {
                    $attach_ratio = $attach_ratio_ * 100;
                    $attachments_score = ($attach_ratio / 100) * 20;
                }
                $total_par_score = $total_par_score + $attachments_score;

                // }

                // $attachments_score = ($attach_ratio / 100) * 20;

            }
        }

        $this->execute("UPDATE `deal` SET `completion`='$total_par_score' WHERE `id`='$id'  ");
    }


    function getDealParam($id)
    {

        $paramters = $this->queryToWhile_2("SELECT `title`,`slug`,`id`,`score`,`type` FROM `_parameters` WHERE `type`='deal' ");
        $attachment_types = $this->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM `attachment_types`  WHERE `doc_for`='deal' AND `is_required`='YES' GROUP BY `category` ");
        $required_docs = $attachment_types['count'];
        $attachment_list = $this->queryto_fetch_api("SELECT  COUNT(*) AS `count` FROM  `attachments` LEFT JOIN  `attachment_types` ON attachment_types.slug = attachments.doc_type WHERE attachment_types.doc_for='deal' AND attachment_types.is_required='YES' AND attachments.refID='$id' ");
        $attach_docs = $attachment_list['count'];

        $deal_data = $this->queryto_fetch_api("SELECT deal.first_party, deal.second_party FROM `deal` WHERE deal.id = '$id' ");
        $firs_party = $deal_data['first_party'];
        $secon_party = $deal_data['second_party'];
        $first_party = $this->queryto_fetch_api("SELECT `profile_completion` FROM `customer` WHERE `id` = '$firs_party' ");
        $second_party = $this->queryto_fetch_api("SELECT `profile_completion` FROM `customer` WHERE `id` = '$secon_party' ");

        $invoices = $this->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum`,SUM(`total_amount`) AS `total_amount` FROM `invoices` WHERE invoices.dealID ='$id' AND invoices.is_valid<>'NO' ");
        $voucher_list = $this->queryto_fetch_api("SELECT SUM(reciept_voucher_item.voucher_percentage) AS `sum`,SUM(reciept_voucher_item.amount) AS `total_amount` FROM `reciept_voucher_item` LEFT JOIN `invoices` ON invoices.id =reciept_voucher_item.refID  WHERE  invoices.dealID ='$id' AND reciept_voucher_item.type='invoice' ");


        $fist_party_completion = $first_party['profile_completion'];
        $second_party_completion = $second_party['profile_completion'];
        $param_list = [];
        $total_par_score = 0;
        foreach (array_filter($paramters) as $param_key => $param_value) {
            $slug_par = $param_value['slug'];
            $score_par = $param_value['score'];
            $title_par = $param_value['title'];
            $parameter_type = 'customer_profile';
            $list_type = $this->queryToWhile_2("SELECT `title`,`score` FROM `_parameters` WHERE `type`='$parameter_type'");
            $aml_docs = 0;
            $final_aml_score = 0;

            $aml_docs_count = 0;
            $par_array_new = [];
            if ($slug_par == 'aml_docs') {
                $aml_docs_first = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$firs_party' AND `doc_type`= 'screening_report' ");
                $aml_docs_second = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `attachments` WHERE `refID`='$secon_party' AND `doc_type`= 'screening_report' ");
                $aml_docs_count = $aml_docs_second['count'] + $aml_docs_first['count'];
                $aml_docs = ($aml_docs_count / 2) * 100;
                $final_aml_score = ($aml_docs * $score_par) / 100;
                $total_par_score = $total_par_score + $final_aml_score;
                $aml_doc_list = array(['score' => 50, 'title' => '1st Screening Report'], ['score' => 50, 'title' => '2nd Screening Report']);
                $par_array_new = array('title' => $title_par, 'score' => $final_aml_score, 'slug' => 'aml_docs', 'total' => '20', 'list' => $aml_doc_list);
                array_push($param_list, $par_array_new);
            } elseif ($slug_par == 'first_party') {
                $fp_score = ($fist_party_completion / 100) * 20;
                $par_array_new = array('title' => $title_par, 'score' => $fp_score, 'slug' => 'first_party', 'total' => '20', 'list' => array_filter($list_type));
                $total_par_score = $total_par_score + $fp_score;
                array_push($param_list, $par_array_new);
            } elseif ($slug_par == 'second_party') {
                $sp_score = ($second_party_completion / 100) * 20;
                $par_array_new = array('title' => $title_par, 'score' => $sp_score, 'slug' => 'second_party', 'total' => '20', 'list' => array_filter($list_type));
                $total_par_score = $total_par_score + $sp_score;
                array_push($param_list, $par_array_new);
            } elseif ($slug_par == 'invoice') {
                $invoice_score = ($invoices['sum'] / 100) * 10;
                $par_array_new = array('title' => $title_par, 'score' => $invoice_score, 'slug' => 'invoice', 'total' => '10');
                $total_par_score = $total_par_score + $invoice_score;
                array_push($param_list, $par_array_new);
            } elseif ($slug_par == 'commission_recieved') {
                if (isset($invoices['total_amount']) and isset($voucher_list['total_amount'])) {
                    $commission_score_percent = ($invoices['total_amount'] / $voucher_list['total_amount']) * 100;
                    $commission_score = ($commission_score_percent / 100) * 10;
                    $commission_score = round($commission_score);
                    if ($commission_score > 10) {
                        $commission_score = 10;
                    }
                } else {
                    $commission_score = 0;
                }
                $par_array_new = array('title' => $title_par, 'score' => $commission_score, 'slug' => 'commission_recieved', 'total' => '10');
                $total_par_score = $total_par_score + $commission_score;
                array_push($param_list, $par_array_new);
            } elseif ($slug_par == 'attachments') {
                $attach_ratio_ = ($attach_docs / $required_docs);
                $attach_ratio = $attach_ratio_ * 100;
                if ($attach_ratio_ > 1) {
                    $attachments_score = 20;
                } else {
                    $attachments_score = ($attach_ratio / 100) * 20;
                }
                $attach_score_list = $this->queryToWhile_2("SELECT  `title` FROM `attachment_types`  WHERE `doc_for`='deal' AND `is_required`='YES' GROUP BY `category` ");
                $par_array_new = array('title' => $title_par, 'score' => $attachments_score, 'slug' => 'attachments', 'total' => '20', 'list' => array_filter($attach_score_list));
                $total_par_score = $total_par_score + $attachments_score;
                array_push($param_list, $par_array_new);
            }
        }
        $this->execute("UPDATE `deal` SET `completion`='$total_par_score' WHERE `id`='$id'  ");
        return array('list' => array_filter($param_list), 'score' => $total_par_score);
    }

    function checkCustomerCompletion($id)
    {
        $paramters = $this->queryToWhile_2("SELECT `title`,`slug`,`id`,`score` FROM `_parameters` WHERE `type`='customer_profile' ");

        $param_done = [];
        $each_param = [];
        $par_array_new = [];
        $total_par_score = 0;
        foreach (array_filter($paramters) as $param_key => $param_value) {
            $slug_par = $param_value['slug'];
            $score_par = $param_value['score'];
            $title_par = $param_value['title'];
            $each_param = $this->queryto_fetch_api("SELECT `$slug_par` FROM `customer` WHERE `id`='$id'  ");

            if (isset($each_param[$slug_par]) and $each_param[$slug_par] != '') {
                $total_par_score = $total_par_score + $score_par;
                $par_array_new = array('score' => $score_par, 'slug' => $slug_par, 'title' => $title_par);
            } else {
                $par_array_new = array('score' => 0, 'slug' => $slug_par, 'title' => $title_par);
            }
            array_push($param_done, $par_array_new);
        }

        $this->execute("UPDATE `customer` SET `profile_completion`='$total_par_score' WHERE `id`='$id'  ");
        return array('list' => array_filter($param_done), 'score' => $total_par_score);
    }


    function updateAccountsCalc($dealID, $type)
    {
        $full_date_db = date("Y-m-d H:i");
        if ($type == 'invoice') {

            $invoice = $this->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(`percentage`) AS `sum` FROM `invoices` WHERE invoices.dealID ='$dealID' AND invoices.is_valid<>'NO' ");
            $invoiced = 0;
            if (isset($invoice['sum']) and $invoice['sum'] > 0) {
                $invoiced = $invoice['sum'];
            }

            $check = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");
            if ($check['count'] == 0) {
                $this->execute("INSERT INTO `deal_accounts_calc`(`dealID`, `invoice`, `last_updated`) VALUES ('$dealID','$invoiced','$full_date_db')");
            } elseif ($check['count'] == 1) {
                $this->execute("UPDATE `deal_accounts_calc` SET  `invoice`='$invoiced', `last_updated`='$full_date_db'  WHERE `dealID`='$dealID' ");
            }
        }

        if ($type == 'tally') {


            $deal_row = $this->queryto_fetch_api("SELECT deal.id,deal.purchase_price, deal.commission_percentage, deal.commission_amount, deal.VAT_amount, deal.VAT_percentage, deal.final_VAT, deal.commission_type, deal.first_party, deal.second_party,  deal.category,deal.gross_commission FROM `deal` WHERE deal.id='$dealID' GROUP BY deal.id ");

            $total_internal_sharing = 0;
            $net_indus_commission = 0;
            $external_share_sum = 0;

            $external_share_sum_query = $this->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");
            if ($external_share_sum_query['sum_amount'] > 0) {
                $external_share_sum = $external_share_sum_query['sum_amount'];
            }
            $other_external_exp = $this->queryto_fetch_api("SELECT  SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID'  ");
            $external_share_sum_total = $external_share_sum + $other_external_exp['sum'];
            // $internal_share = $this->queryToWhile_2("SELECT  user.first_name,deal_internal_share.dealID, deal_internal_share.agentID, deal_internal_share.percentage_A_A, deal_internal_share.amount_A, deal_internal_share.percentage_A_I, deal_internal_share.amount_I FROM `deal_internal_share` LEFT JOIN `user` ON user.userID=deal_internal_share.agentID WHERE deal_internal_share.dealID='$dealID'  ");

            $internal_share_total = $this->queryto_fetch_api("SELECT SUM(`amount_I`) AS `indus_total`,SUM(`final_agent_amount`) AS `agent_total` FROM `deal_internal_share` WHERE dealID='$dealID'  ");

            $net_indus_commission = $internal_share_total['indus_total'];
            // after all the internal expenses
            $additional_expense_sum = $this->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$dealID' ORDER BY `id` DESC ");

            if ($additional_expense_sum['sum'] > 0 and $internal_share_total['indus_total'] > 0) {
                $net_indus_commission = $internal_share_total['indus_total'] - $additional_expense_sum['sum'];
            }

            $total_internal_sharing = $internal_share_total['agent_total'] + $additional_expense_sum['sum'];


            $is_tally = 0;
            if ($net_indus_commission > 0) {
                $is_tally = $deal_row['commission_amount'] - $external_share_sum_total;
                $is_tally = $is_tally - $total_internal_sharing;
                $is_tally =  $is_tally - $net_indus_commission;
            }

            $tally = $this->findTally($deal_row['commission_amount'], $external_share_sum_total, $total_internal_sharing, $net_indus_commission);
            if ($total_internal_sharing == 0) {
                $tally = 'incomplete';
            }

            $check_tally = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");
            if ($check_tally['count'] == 0) {
                $this->execute("INSERT INTO `deal_accounts_calc`(`dealID`, `tally`, `last_updated`) VALUES ('$dealID','$tally','$full_date_db')");
            } elseif ($check_tally['count'] == 1) {
                $this->execute("UPDATE `deal_accounts_calc` SET  `tally`='$tally', `last_updated`='$full_date_db'  WHERE `dealID`='$dealID' ");
            }
        }

        if ($type == 'sharing-net') {
            $external_share_sum = 0;
            $external_share_sum_query = $this->queryto_fetch_api("SELECT SUM(`share_amount`) AS `sum_amount` ,SUM(`VAT_amount`) AS `sum_vat` FROM `deal_external_share` WHERE `dealID`='$dealID'  ");
            if ($external_share_sum_query['sum_amount'] > 0) {
                $external_share_sum = $external_share_sum_query['sum_amount'];
            }
            $other_external_exp = $this->queryto_fetch_api("SELECT  SUM(`amount`) AS `sum` FROM `other_expenses` WHERE `dealID`='$dealID' ");
            $external_share_sum_total = $external_share_sum + $other_external_exp['sum'];

            $internal_share_total = $this->queryto_fetch_api("SELECT SUM(`amount_I`) AS `indus_total`,SUM(`final_agent_amount`) AS `agent_total` FROM `deal_internal_share` WHERE dealID='$dealID'  ");

            $net_indus_commission = $internal_share_total['indus_total'];
            $additional_expense_sum = $this->queryto_fetch_api("SELECT SUM(`amount`) AS `sum` FROM `internal_expenses` WHERE `dealID`='$dealID' ORDER BY `id` DESC ");

            if ($additional_expense_sum['sum'] > 0 and $internal_share_total['indus_total'] > 0) {
                $net_indus_commission = $internal_share_total['indus_total'] - $additional_expense_sum['sum'];
            }
            $total_internal_sharing = $internal_share_total['agent_total'] + $additional_expense_sum['sum'];


            $this->execute("UPDATE `deal_accounts_calc` SET  `external_share`='$external_share_sum_total',`internal_share`='$total_internal_sharing'
            ,`net_indus`='$net_indus_commission', `last_updated`='$full_date_db'  WHERE `dealID`='$dealID' ");
        }
        
             if ($type == 'payout') {

            $payed_amount = 0;
            $paid_query = $this->queryto_fetch_api("SELECT SUM(`total_amount`) AS `total_amount` FROM `payment_voucher` WHERE `dealID`='$dealID'  ");
            if ($paid_query['total_amount'] > 0) {
                $payed_amount = $paid_query['total_amount'];
            }


            $check = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal_accounts_calc` WHERE `dealID`='$dealID' ");
            if ($check['count'] == 0) {
                $this->execute("INSERT INTO `deal_accounts_calc`(`dealID`,`last_updated`,`payout`) VALUES ('$dealID','$full_date_db','$payed_amount')");
            } elseif ($check['count'] == 1) {
                $this->execute("UPDATE `deal_accounts_calc` SET `last_updated`='$full_date_db',`payout`='$payed_amount'  WHERE `dealID`='$dealID' ");
            }
        }
           
        
    }


    function sendMail($body, $to, $subject)
    {
        $profName = 'Indus KYC';
        $userName = 'noreply-lms@indus-inhouse.com';
        $password = 'E%OimvEy&asY';
        $transport = Swift_SmtpTransport::newInstance('mail.indus-inhouse.com', 25, '')
            ->setUsername($userName)
            ->setPassword($password);
        $mMailer = Swift_Mailer::newInstance($transport);
        $mEmail = Swift_Message::newInstance();
        $mEmail->setSubject($subject);
        $mEmail->setTo($to);
        $mEmail->setFrom(array($userName => $profName));
        $mEmail->setBody($body, 'text/html');
        if ($mMailer->send($mEmail) == 1) {
            $send = 'ok';
        } else {
            $send = 'notok';
        }
        return $send;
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


        return array(
            'userAgent' => $u_agent,
            'name'      => $bname,
            'platform'  => $platform,
            'pattern'    => $pattern
        );
    }


    function checkScore($id)
    {
    }

    function checkScoreUser($id)
    {
    }

    function checkDealScore($id)
    {
    }

    function createRefNumber($category, $ref_number, $deal_date)
    {
        if ($category != '') {
            $cat_part = substr($category, 0, 4);
        }
        if ($deal_date != '') {
            $date_part = $this->dateAnyFormat($deal_date, 'Y');
        }
        return 'IRE-' . $date_part . '-TRN-' . $cat_part . '-' . intval($ref_number);
    }

    function utf8_converter($array)
    {
        // array_walk_recursive($array, function (&$item, $key) {
        //     if (!mb_detect_encoding($item, 'utf-8', true)) {
        //         $item = utf8_encode($item);
        //     }
        // });
        // return $array;
    }



    function calculateRisk2($country_risk, $industry_risk, $employment_risk, $current_resident, $birth_place, $work_location, $fund_source, $screening)
    {
        return  $total_risk = $country_risk + $industry_risk + $employment_risk + $current_resident + $birth_place + $work_location + $fund_source + $screening;
    }

    function checkScreenCompletion($var1, $var2, $var3, $var4, $var5, $var6, $var7, $var8)
    {

        // Array to hold the values of variables
        $variables = array($var1, $var2, $var3, $var4, $var5, $var6, $var7, $var8);

        // Count the total number of variables
        $totalVariables = count($variables);

        // Count the number of filled variables
        $filledVariables = count(array_filter($variables));

        // Calculate the completion percentage
        $completionPercentage = ($filledVariables / $totalVariables) * 100;

        // Find missing values
        $missingValues = array_filter($variables, function ($value) {
            return $value === "";
        });

        // Output the results
        return $filledVariables;
    }

    function calculateRisk($country_risk, $industry_risk, $employment_risk, $current_resident, $birth_place, $work_location, $fund_source, $screening)
    {

        $ind_risk = 0;
        $cou_risk = 0;
        $emp_risk = 0;
        $total_div = 0;
        $total_risk = 0;
        $total_count = 0;
        $avg_risk = 0;
        $percentage_risk = 0;
        $div_ind = 0;
        $div_emp = 0;
        $div_cou = 0;
        $ind_count = 0;
        $emp_count = 0;
        $cou_count = 0;
        $curr_risk = 0;
        $div_curr = 0;
        $curr_count = 0;
        $birth_risk = 0;
        $div_birth = 0;
        $birth_count = 0;
        $work_risk = 0;
        $div_work = 0;
        $work_count = 0;

        $screen_risk = 0;
        $div_screen = 0;
        $screen_count = 0;

        $fund_risk = 0;
        $div_fund = 0;
        $fund_count = 0;


        if (isset($industry_risk) and $industry_risk != '' and $industry_risk > 0) {
            $ind_risk = $industry_risk;
            $div_ind = 8;
            $ind_count = 1;
        }
        if (isset($employment_risk) and $employment_risk != '' and $employment_risk > 0) {
            $emp_risk = $employment_risk;
            $div_emp = 8;
            $emp_count = 1;
        }
        if (isset($country_risk) and $country_risk != '' and $country_risk > 0) {
            $cou_risk = $country_risk;
            $div_cou = 8;
            $cou_count = 1;
        }

        if (isset($current_resident) and $current_resident != '' and $current_resident > 0) {
            $curr_risk = $current_resident;
            $div_curr = 8;
            $curr_count = 1;
        }

        if (isset($birth_place) and $birth_place != '' and $birth_place > 0) {
            $birth_risk = $birth_place;
            $div_birth = 8;
            $birth_count = 1;
        }

        if (isset($work_location) and $work_location != '' and $work_location > 0) {
            $work_risk = $work_location;
            $div_work = 8;
            $work_count = 1;
        }

        if (isset($screening) and $screening != '' and $screening > 0) {
            $screen_risk = $screening;
            $div_screen = 8;
            $screen_count = 1;
        }
        if (isset($fund_source) and $fund_source != '' and $fund_source > 0) {
            $fund_risk = $fund_source;
            $div_fund = 8;
            $fund_count = 1;
        }

        $total_div = $div_emp + $div_ind + $div_cou + $div_curr + $div_birth + $div_work + $div_screen + $div_fund;
        $total_risk = $emp_risk + $ind_risk + $cou_risk + $curr_risk + $birth_risk + $work_risk + $screen_risk + $fund_risk;
        $total_count = $emp_count + $ind_count + $cou_count + $curr_count + $birth_count + $work_count + $screen_count + $fund_count;


        if ($total_div > 0 and $total_risk > 0 and $total_count > 0) {

            $avg_risk = $total_risk;
            // / $total_count
            $percentage_risk = ($avg_risk / $total_div) * 100;
        }
        return $avg_risk;
    }



    function file_upload($filename, $filepath, $formats)
    {

        $upload_status = 'false';
        if (isset($_FILES)) {
            $img = $_FILES[$filename]['name'];
            if (isset($_FILES[$filename]) && $_FILES[$filename]['error'] === UPLOAD_ERR_OK) {
                if ($img != '') {
                    $img_size = $_FILES[$filename]['size'];
                    $fileTmpPath = $_FILES[$filename]['tmp_name'];
                    $extension = pathinfo($img, PATHINFO_EXTENSION);
                    $extension = strtolower($extension);
                    if ($img_size < 340000000 and $img_size > 100) {
                        if (in_array($extension, $formats)) {

                            $unique_file = uniqid();
                            $banner = $filepath . $unique_file . '.' . $extension;
                            if (move_uploaded_file($fileTmpPath, $banner)) {
                                $upload_status = $unique_file . '.' . $extension;
                            }
                        }
                    }
                }
            }
        }
        return $upload_status;
    }

    function searchForId($aty_slug, $attachment_type_loop)
    {
        foreach (array_filter($attachment_type_loop) as $key => $val) {
            if ($val['slug'] === $aty_slug) {
                return 'YES';
            }
        }
        return 'NO';
    }


    function fundSourceScore($source)
    {
        switch ($source) {
            case 'rental':
                return 2;
                break;
            case 'inheritance':
                return 10;
                break;
            case 'salary-earnings':
                return 2;
                break;
            case 'investment-income':
                return 4;
                break;
            case 'sale-of-property':
                return 6;
                break;
            case 'business-earnings':
                return 8;
                break;
            case 'sale-of-company-or-business':
                return 6;
                break;
            default:
                return 0;
                break;
        }
    }

    function screenScore($screen)
    {
        switch ($screen) {
            case 'PEP':
                return 10;
                break;
            case 'relevant_list':
                return 10;
                break;
            case 'negative_news':
                return 8;
                break;
            case 'screened':
                return 0;
                break;
            default:
                return 0;
                break;
        }
    }


    function getHAApprovalHTML($requested_by, $payable_to, $dated, $amount, $requested_date, $verified_by_name, $cheque_details)
    {
        return '<!DOCTYPE html><html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office"><head> <meta charset="utf-8"> <meta name="viewport" content="width=device-width"> <meta http-equiv="X-UA-Compatible" content="IE=edge"> <meta name="x-apple-disable-message-reformatting"> <title>Cheque Request Approval - Indus Echo System </title> <link href="https://fonts.googleapis.com/css?family=Lato:300,400,700" rel="stylesheet"> <style>html, body{margin: 0 auto !important; padding: 0 !important; height: 100% !important; width: 100% !important; background: #f1f1f1;}*{-ms-text-size-adjust: 100%; -webkit-text-size-adjust: 100%;}div[style*="margin: 16px 0"]{margin: 0 !important;}table, td{mso-table-lspace: 0pt !important; mso-table-rspace: 0pt !important;}table{border-spacing: 0 !important; border-collapse: collapse !important; table-layout: fixed !important; margin: 0 auto !important;}img{-ms-interpolation-mode: bicubic;}a{text-decoration: none;}*[x-apple-data-detectors], .unstyle-auto-detected-links *, .aBn{border-bottom: 0 !important; cursor: default !important; color: inherit !important; text-decoration: none !important; font-size: inherit !important; font-family: inherit !important; font-weight: inherit !important; line-height: inherit !important;}.a6S{display: none !important; opacity: 0.01 !important;}.im{color: inherit !important;}img.g-img+div{display: none !important;}@media only screen and (min-device-width: 320px) and (max-device-width: 374px){u~div .email-container{min-width: 320px !important;}}@media only screen and (min-device-width: 375px) and (max-device-width: 413px){u~div .email-container{min-width: 375px !important;}}@media only screen and (min-device-width: 414px){u~div .email-container{min-width: 414px !important;}}</style> <style>.primary{background: #30e3ca;}.bg_white{background: #ffffff;}.bg_light{background: #fafafa;}.bg_black{background: #000000;}.bg_dark{background: rgba(0, 0, 0, .8);}.email-section{padding: 1.5em;}.btn{padding: 10px 15px; display: inline-block;}.btn.btn-primary{border-radius: 5px; background: #30e3ca; color: #ffffff;}.btn.btn-white{border-radius: 5px; background: #ffffff; color: #000000;}.btn.btn-white-outline{border-radius: 5px; background: transparent; border: 1px solid #fff; color: #fff;}.btn.btn-black-outline{border-radius: 0px; background: transparent; border: 2px solid #000; color: #000; font-weight: 700;}h1, h2, h3, h4, h5, h6{font-family: "Lato", sans-serif; color: #000000; margin-top: 0; font-weight: 400;}body{font-family: "Lato", sans-serif; font-weight: 400; font-size: 14px; line-height: 1.5; color: rgba(0, 0, 0, .4);}a{color: #0a2cee;}table{}.logo h1{margin: 0;}.logo h1 a{color: #30e3ca; font-size: 24px; font-weight: 700; font-family: "Lato", sans-serif;}.hero{position: relative; z-index: 0;}.hero .text{color: #000000;}.hero .text h2{color: #000; font-size: 22px; margin-bottom: 0; font-weight: 400; line-height: 1.4;}.hero .text h3{font-size: 20px; font-weight: 300;}.hero .text h2 span{font-weight: 600; color: #30e3ca;}.heading-section{}.heading-section h2{color: #000000; font-size: 28px; margin-top: 0; line-height: 1.4; font-weight: 400;}.heading-section .subheading{margin-bottom: 20px !important; display: inline-block; font-size: 13px; text-transform: uppercase; letter-spacing: 2px; color: rgba(0, 0, 0, .4); position: relative;}.heading-section .subheading::after{position: absolute; left: 0; right: 0; bottom: -10px; content: ""; width: 100%; height: 2px; background: #30e3ca; margin: 0 auto;}.heading-section-white{color: rgba(255, 255, 255, .8);}.heading-section-white h2{font-family: line-height: 1; padding-bottom: 0;}.heading-section-white h2{color: #ffffff;}.heading-section-white .subheading{margin-bottom: 0; display: inline-block; font-size: 13px; text-transform: uppercase; letter-spacing: 2px; color: rgba(255, 255, 255, .4);}ul.social{padding: 0;}ul.social li{display: inline-block; margin-right: 10px;}.footer{border-top: 1px solid rgba(0, 0, 0, .05); color: rgba(0, 0, 0, .5);}.footer .heading{color: #000; font-size: 20px;}.footer ul{margin: 0; padding: 0;}.footer ul li{list-style: none; margin-bottom: 10px;}.footer ul li a{color: rgba(0, 0, 0, 1);}.pesc-table td{border-bottom: 1px solid #f0f0f0;}@media screen and (max-width: 500px){}</style></head><body width="100%" style="margin: 0; padding: 0 !important; mso-line-height-rule: exactly; background-color: #f1f1f1;"> <center style="width: 100%; background-color: #f1f1f1;"> <div style="display: none; font-size: 1px;max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden; mso-hide: all; font-family: sans-serif;"> &zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp; </div><div style="max-width: 600px; margin: 0 auto;border:2px dotted #ccc;" class="email-container"> <table align="left" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin: auto;"> <tr> <td valign="top" class="bg_white" style="padding: 1em 2.5em 0 2.5em;"> <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%"> <tr> <td class="logo" style="text-align: left;" width="80"> <img src="https://www.indus-inhouse.com/lab/accounts/engine/uploads/misc/indus.png" alt="" style="width: 60px;"> </td><td style="text-align: center;"> <h2 style="text-decoration: underline;font-weight: 600;"> CHEQUE REQUEST </h3> </td><td class="logo" style="text-align: right;font-size: 12px;color: #000;" width="100"> <p> IRE-CHRQ-0023</p></td></tr></table> </td></tr><tr> <td valign="middle" class="hero bg_white" style="padding: 4em 0 0em 0;"> <table> <tr> <td> <div class="text" style="padding: 0 2.5em; text-align: left;"> <h2> Hi Mr.Hamir Asher, </h2> <h3 style="line-height: 25px;margin-top: 10px;font-size: 17px;">you have a new Cheque request from ' . $requested_by . ' that requires your approval. Please check the details below. </h3> </div></td></tr></table> </td></tr><tr> <td class="hero bg_white pesc-table" style="padding: 1em 3em;width:100%"> <table align="left" width="100%" cellpadding="5"> <tr> <td> Payable To </td><td style="color:#000"> ' . $payable_to . ' </td></tr><tr> <td> Total Amount </td><td style="color:#000"> AED ' . $amount . ' </td></tr><tr> <td> Cheque Dated </td><td style="color:#f00"> ' . $dated . ' </td></tr><tr> <td style="color:#0a2cee;"> &#x2601; Attachments </td><td> <a style="text-decoration:underline" href="">Click here</a> </td></tr><tr> <td colspan="2"> <strong style="font-weight:600;color:#000;">Cheque Details :</strong> ' . $cheque_details . ' </td></tr></table> </td></tr><tr> <td valign="middle" class="hero bg_white" style="padding: 2em 0 0em 0;"> <table> <tr> <td> <div class="text" style="padding: 0 2.5em; text-align: left;"> <h3 style="line-height: 25px;margin-top: 10px;color: #47cc09;font-weight: 400;font-size: 17px;"> &#x2713; Details verified by ' . $verified_by_name . ' </h3> </div></td></tr></table> </td></tr><tr> <td class="bg_white" style="padding: 2em 1em;"> <table width="100%"> <tr> <td> <form method="POST" action="indusre.com"> <input type="hidden" name="request_id" value="12"> <input type="hidden" name="API_KEY" value="87576565"> <div style="padding: 0 2.5em; text-align: left;"> <div style="margin-bottom: 5px;">Please enter your note to the Accounts department</div><textarea style="width:97%;border:1px solid #30e3ca;border-radius: 7px;padding:15px;" rows="6" placeholder="Enter your comments to the Accounts Department"></textarea> <p><button style="outline:0;border:0;" class="btn btn-primary" type="submit"> APPROVE NOW </button></p></div></td></tr></table> </td></tr><tr> <td class="hero bg_white" style="padding: 0em 4em 2em;width:100%"> <table align="left"> <tr> <td> Requested date</td><td> : ' . $requested_date . ' </td></tr></table> </td></tr></table> <table align="center" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin: auto;"> <tr> <td valign="middle" class="bg_white footer email-section"> <table> <tr> <td valign="top" width="33.333%" style="padding-top: 0px;"> <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%"> <tr> <td style="text-align: left; padding-right: 10px;"> <p style="font-size:11px"> <strong>Disclaimer : </strong> The information in this email is confidential and may be legally privileged. It is intended solely for the addressee. Access to this email by anyone else is unauthorized. If you are not the intended recipient, any disclosure, copying, distribution, or any action taken or omitted to be taken in reliance on it, is prohibited and may be unlawful</p><h4 style="font-size:13px">This is a sytem generated email, you were sent this email because you chose to receive updates from Indus EchoSystem. </h4> </td></tr></table> </td></tr></table> </td></tr><tr> <td style="text-align: center;"> <img src="https://www.indus-inhouse.com/lab/accounts/engine/uploads/misc/footer.png" width="100%"> </td></tr></table> </div></center></body></html>';
    }


    function getApparelApprovalHTML()
    {
    }


    function findTally($comm, $ext, $int, $net)
    {
        $final = (float)$comm;

        if ($ext) {
            $extValue = (float)$ext;
            if (!is_nan($extValue)) {
                $final -= $extValue;
            }
        }

        if ($int) {
            $intValue = (float)$int;
            if (!is_nan($intValue)) {
                $final -= $intValue;
            }
        }

        if ($net) {
            $netValue = (float)$net;
            if (!is_nan($netValue)) {
                $final -= $netValue;
            }
        }

        if ($this->isEffectivelyZero($final)) {
            return 0;
        } else {
            return $final;
        }
    }


    function isEffectivelyZero($num, $tolerance = 1e-10)
    {
        return abs($num) < $tolerance;
    }

    function findPercentage($value, $total)
    {
        return ($value / $total) * 100;
    }
    function decodePercentage($percentage, $amount)
    {
        return (floatval($amount) * floatval($percentage)) / 100;
    }



    function sendMailAny($body, $to, $subject)
    {
        $profName = 'Indus Real Estate LLC';
        $userName = 'echosystem@indus-inhouse.com';
        $password = 'iNdusEcho123';
        $transport = Swift_SmtpTransport::newInstance('mail.indus-inhouse.com', 25, '')
            ->setUsername($userName)
            ->setPassword($password);
        $mMailer = Swift_Mailer::newInstance($transport);
        $mEmail = Swift_Message::newInstance();
        $mEmail->setSubject($subject);
        $mEmail->setTo($to);
        $mEmail->setFrom(array($userName => $profName));
        $mEmail->setBody($body, 'text/html');
        if ($mMailer->send($mEmail) == 1) {
            $send = 'ok';
        } else {
            $send = 'notok';
        }
        return $send;
    }

    function convertAmountToWords($amount)
    {
        $units = ["", "one", "two", "three", "four", "five", "six", "seven", "eight", "nine"];
        $teens = ["", "eleven", "twelve", "thirteen", "fourteen", "fifteen", "sixteen", "seventeen", "eighteen", "nineteen"];
        $tens = ["", "ten", "twenty", "thirty", "forty", "fifty", "sixty", "seventy", "eighty", "ninety"];
        $suffixes = ["", "thousand", "million", "billion", "trillion"]; // Add more as needed

        // Remove commas and split the amount into integer and decimal parts
        $amount = str_replace(',', '', $amount);
        $parts = explode('.', $amount);

        $integerPart = intval($parts[0]);
        $decimalPart = isset($parts[1]) ? intval($parts[1]) : 0;

        if ($integerPart === 0 && $decimalPart === 0) {
            return "zero Dirhams";
        }

        $integerWords = $this->convertToWords($integerPart, $units, $teens, $tens, $suffixes);

        $result = $integerWords;

        if ($decimalPart > 0) {
            $decimalWords = $this->convertToWords($decimalPart, $units, $teens, $tens, []);
            $result .= " Dirhams and " . $decimalWords . " Fils";
        } else {
            $result .= " Dirhams";
        }

        return $result;
    }

    function convertToWords($amount, $units, $teens, $tens, $suffixes)
    {
        if ($amount === 0) {
            return "zero";
        }

        $words = [];
        $groupCount = 0;

        while ($amount > 0) {
            $group = $amount % 1000;
            $amount = intval($amount / 1000);

            if ($group > 0) {
                $groupWords = [];

                $hundreds = intval($group / 100);
                $tensAndOnes = $group % 100;

                if ($hundreds > 0) {
                    $groupWords[] = $units[$hundreds] . " hundred";
                }

                if ($tensAndOnes > 0) {
                    if ($tensAndOnes < 10) {
                        $groupWords[] = $units[$tensAndOnes];
                    } elseif ($tensAndOnes < 20) {
                        $groupWords[] = $teens[$tensAndOnes - 10];
                    } else {
                        $tensDigit = intval($tensAndOnes / 10);
                        $onesDigit = $tensAndOnes % 10;

                        if ($tensDigit > 0) {
                            $groupWords[] = $tens[$tensDigit];
                        }

                        if ($onesDigit > 0) {
                            $groupWords[] = $units[$onesDigit];
                        }
                    }
                }

                if ($groupCount > 0) {
                    $groupWords[] = $suffixes[$groupCount];
                }

                $words = array_merge($groupWords, $words);
            }

            $groupCount++;
        }

        return implode(" ", $words);
    }





    function getNextDealID($fy)
    {
        $max_id_ = $this->queryto_fetch_api("SELECT COUNT(*) AS `max_id` FROM `deal` WHERE YEAR(deal.deal_date)='$fy' ");
        $next_id = $max_id_['max_id'] + 1;
        $ref_number_new_ = 'IRE-' . $fy . '-TRN-' . $next_id;

        $check_ref = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `deal` WHERE `ref_number`='$ref_number_new_' ");

        if ($check_ref['count'] == 0) {
            $ref_number_new = $ref_number_new_;
        } else {
            $inc_count = $check_ref['count'];
            $max_id = $max_id_['max_id'] + $inc_count+1;
            $next_id = $max_id;
            $ref_number_new = 'IRE-' . $fy . '-TRN-' . $max_id;
        }
        return array('next_id' => $next_id, 'new_ref' => $ref_number_new);
    }
    
    
       function getNextPayID($fy)
    {
        $max_id_ = $this->queryto_fetch_api("SELECT COUNT(*) AS `max_id` FROM `payment_voucher` ");
        $next_id = $max_id_['max_id'] + 1;
        $ref_number_new_ = 'IRE-' . $fy . '-TRN-' . $next_id;

        $check_ref = $this->queryto_fetch_api("SELECT COUNT(*) AS `count` FROM `payment_voucher` WHERE `ref`='$ref_number_new_' ");

        if ($check_ref['count'] == 0) {
            $ref_number_new = $ref_number_new_;
        } else {
            $inc_count = $check_ref['count'];
            $max_id = $max_id_['max_id'] + $inc_count + 1;
            $next_id = $max_id;
            $ref_number_new = 'IRE-' . $fy . '-TRN-' . $max_id;
        }
        return array('next_id' => $next_id, 'ref' => $ref_number_new);
    }



    // method calculates the sum of fraction between dates 
    function findDateFraction($start_date, $end_date)
    {

        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $start_month = $start->format('n');
        $end_month = $end->format('n');



        if ($start_month != $end_month) {
            $start_date_total = cal_days_in_month(CAL_GREGORIAN, $start_month, $start->format('Y'));

            $start_used_days = intval($start->format('d'));
            $start_top = ($start_date_total - $start_used_days) + 1;
            $start_fraction = $start_top / $start_date_total;

            $end_date_total = cal_days_in_month(CAL_GREGORIAN, $end_month, $end->format('Y'));
            $end_used_days = intval($end->format('d'));
            $end_fraction = $end_used_days / $end_date_total;


            $extra = 0;
            for ($i = $start_month + 1; $i < $end_month; ++$i) {
                $extra = $extra + 1;
            }
            $fraction = $start_fraction + $extra + $end_fraction;
        } else {
            // $interval = $start->diff($end);
            // $days = ($interval->days) + 1;
            // $used_days = $days;

            // $total_days = cal_days_in_month(CAL_GREGORIAN, $start_month, $start->format('Y'));
            // $fraction = $used_days / $total_days;
            $fraction = 1;
        }

        return $fraction;
    }

    function getQuarter($month)
    {
        if ($month <= 4) {
            $quarter = 1;
        } elseif ($month > 4  and  $month <= 8) {
            $quarter = 2;
        } elseif ($month > 8) {
            $quarter = 3;
        }
        return $quarter;
    }

    function calculateOpeningBalance($userID, $year)
    {

        $overall_outstanding_start_ = $this->queryto_fetch_api("SELECT `amount` FROM `opening_balance` WHERE `year`='2022' AND `userID`='$userID' ");

        $prev_year = $year - 1;
        // Calculate Outstanding of previous year
        $internal_row = $this->queryto_fetch_api("SELECT SUM(deal_internal_share.final_agent_amount) AS `sum` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  WHERE deal.cancelled<>'1' AND deal.deleted<>'1' AND deal_internal_share.agentID='$userID' AND YEAR(deal.deal_date) = '$prev_year' ");
        $expenses_total = $this->queryto_fetch_api("SELECT SUM(expenses.amount) AS `amount` FROM `expenses` WHERE expenses.userID ='$userID' AND `type`<>'pandl' AND YEAR(expenses.dated)='$prev_year' ");
        $expense = $expenses_total['amount'];
        $outstanding = $internal_row['sum'] - $expense;
        $overall_outstanding = 0;
        if (isset($overall_outstanding_start_['amount']) and $overall_outstanding_start_['amount'] != '') {
            $overall_outstanding = $overall_outstanding_start_['amount'];
        }
        $outstanding_2023 = $outstanding + $overall_outstanding;

        return $outstanding_2023;
    }


    // mothods
    function findFraction($month)
    {
        return cal_days_in_month(CAL_GREGORIAN, $month, 2023);
    }

    function getMonthsWorked($user_data, $fy)
    {
        $current_year = date('Y');
        if ($fy != $current_year) {
            $fy_full_date = $fy . '-12-31';
        } else {
            $fy_full_date = date('Y-m-d');
        }
        $dateA = $fy . '-01-01';
        $dateB = $fy_full_date;

        $join_date = isset($user_data['join_date']) ? $user_data['join_date'] : '';
        if ($join_date != '') {
            $join_year = date('Y', strtotime($join_date));
            if ($join_year == $fy) {
                $dateA = $join_date;
                $dateB = $fy_full_date;
            } else {
                $dateA = $fy . '-01-01';
                $dateB = $fy_full_date;
            }
        }
        $dateA_ = new DateTime($dateA);
        $dateB_ = new DateTime($dateB);
        $months_worked_ = $dateA_->diff($dateB_);
        return  $months_worked = ($months_worked_->m) + 1;
    }





    function getActivePackage2($agent_data, $fy)
    {

        $pay_type = $agent_data['pay_type'];
        $fraction = 3;
        if ($agent_data['pay_type'] != '') {
            $join_date = $agent_data['join_date'];
            $current_month = date("m");
            $current_year = date("Y");
            $current_quarter = $this->getQuarter($current_month);

            if ($join_date != '') {

                $start = new DateTime($join_date);
                $join_month = $start->format('m');
                $start_year = $start->format('Y');

                $join_quarter = $this->getQuarter($join_month);

                if ($start_year == $current_year and $join_quarter == $current_quarter) {
                    $fraction = $current_month - $join_month;
                }
            }


            $agent = $agent_data['userID'];


            $main_internal_share_ = $this->queryto_fetch_api("SELECT SUM(deal_internal_share.amount_A) AS `sum_amount_A` FROM `deal_internal_share` LEFT JOIN `user` ON user.userID= deal_internal_share.agentID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID  WHERE deal_internal_share.agentID='$agent' AND YEAR(deal.deal_date) = '$fy' ");
            $main_agent_gross = $main_internal_share_['sum_amount_A'];

            $avg_gross_calculated = round($main_agent_gross, 1);
            $quarter_avg_gross_calculated = $avg_gross_calculated / $fraction;
            $fquery = "SELECT `id`,`commission`,`incentive`,`title`,`incentive`,`profit_margin`,`expense_margin`,`com_from`,`com_to` FROM `payment_packages` WHERE `type`='$pay_type' AND `com_from` < " . $quarter_avg_gross_calculated . " AND `com_to` > " . $quarter_avg_gross_calculated . "  ";
            $active_package = $this->queryto_fetch_api($fquery);

            return array('package' => $active_package, 'quarter_gross_commission' => $quarter_avg_gross_calculated, 'fraction' => $fraction, 'fquery' => $fquery);
        }
    }



    function checkAMLFull($customerID)
    {

        $full_date = date("Y-m-d H:i");
        $value = $this->queryto_fetch_api("SELECT * FROM `customer` WHERE `id`='$customerID' ");
        $id = $value['id'];
        $nationality = $value['nationality'];

        $industry = $value['industry'];
        $employment = $value['employment_type'];
        $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 0;

        $industry_data = $this->queryto_fetch_api("SELECT * FROM `_industry` WHERE `id` = '$industry' ");
        $industry_risk = isset($industry_data['risk_score']) ? $industry_data['risk_score'] : 0;

        $employment_data = $this->queryto_fetch_api("SELECT * FROM `_employment_type` WHERE `id` = '$employment' ");
        $employment_risk = isset($employment_data['risk_score']) ? $employment_data['risk_score'] : 0;


        $country_data = $this->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$nationality' ");
        $country_risk = isset($country_data['risk_score']) ? $country_data['risk_score'] : 0;

        $work_location = $value['work_location'];
        $work_location_data = $this->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$work_location' ");
        $work_risk = isset($work_location_data['risk_score']) ? $work_location_data['risk_score'] : 0;

        $birth_place = $value['birth_place'];
        $birth_place_data = $this->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$birth_place' ");
        $birth_risk = isset($birth_place_data['risk_score']) ? $birth_place_data['risk_score'] : 0;



        $current_resident = $value['current_resident'];
        $current_resident_data = $this->queryto_fetch_api("SELECT `country_score`,`risk_score`,`risk_rating`,`nicename` FROM `_country` WHERE `iso` = '$current_resident' ");
        $resident_risk = isset($current_resident_data['risk_score']) ? $current_resident_data['risk_score'] : 0;

        $fund_source = 'other';
        if (isset($value['fund_source']) and $value['fund_source'] != '') {
            $fund_source = $value['fund_source'];
        }
        $fund_source_risk = $this->fundSourceScore($fund_source);
        $screening = 0;
        $screen_doc = $this->queryto_fetch_api("SELECT attachments.screening  FROM `attachments` WHERE `refID` ='$id' AND attachments.doc_type='screening_report' ORDER BY DATE(`created_date`) DESC ,TIME(`created_date`) DESC ");
        if (isset($screen_doc['screening']) and $screen_doc['screening'] != '') {
            $screening = $this->screenScore($screen_doc['screening']);
        }

        $bbc = $this->calculateRisk2($country_risk, $industry_risk, $employment_risk, $resident_risk, $birth_risk, $work_risk, $fund_source_risk, $screening);
        $screening_completion = $this->checkScreenCompletion($country_risk, $industry_risk, $employment_risk, $resident_risk, $birth_risk, $work_risk, $fund_source_risk, $screening);

        $level = 0;
        if ($bbc >= 50) {
            $level = 'high';
        } elseif ($bbc >= 25 and $bbc < 50) {
            $level = 'medium';
        } elseif ($bbc > 0 and $bbc < 25) {
            $level = 'low';
        }
        $check_exist = $this->queryto_fetch_api("SELECT  `id`,COUNT(*)  AS `count` FROM `aml_screening` WHERE `refID` ='$id' AND `type`='customer' ");
        if ($check_exist['count'] == 0) {
            $this->execute("INSERT INTO `aml_screening` (`completion`,`type`, `refID`, `screening`, `risk`, `score`, `status`, `created_date`, `created_by`) VALUES ('$screening_completion','customer','$id','','$level','$bbc','ACTIVE','$full_date','as68MnftQS') ");
        } else {
            $existID = $check_exist['id'];
            $this->execute(" UPDATE  `aml_screening` SET  `completion`='$screening_completion',`score`='$bbc',`modified_by`='as68MnftQS',`modified_date`='$full_date',`risk`='$level' WHERE `id`='$existID' ");
        }

        return $bbc;
    }
}
