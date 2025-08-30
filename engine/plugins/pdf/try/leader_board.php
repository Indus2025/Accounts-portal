<?php
require_once('tcpdf_include.php');
include "../../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
// create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
// set document information
$pdf->setCreator(PDF_CREATOR);
$pdf->setAuthor('Indus Real Estate LLC');
$pdf->setTitle('Leaderboard');
$pdf->setSubject('Leaderboard');
$pdf->setKeywords('Leaderboard, Indus Real Estate LLC');
// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->setMargins(8, 8, 8);
$pdf->setHeaderMargin(PDF_MARGIN_HEADER);
$pdf->setFooterMargin(PDF_MARGIN_FOOTER);
$pdf->setAutoPageBreak(TRUE, 0);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);


$dated_query = '';
$developer_query = '';
$branch_query = '';

if (isset($_GET['start_date']) and isset($_GET['end_date'])) {
    $start_date = mysqli_real_escape_string($tcon, $_GET['start_date']);
    $end_date = mysqli_real_escape_string($tcon, $_GET['end_date']);
    if ($end_date != '' and $start_date != '') {
        $dated_query = " AND DATE(deal.deal_date) >= '" . $start_date . "' AND DATE(deal.deal_date) <= '" . $end_date . "' ";
    }
}
if (isset($filter->developer)) {
    $developer = mysqli_real_escape_string($tcon, $_GET['developer']);
    if ($developer != '') {
        $developer_query = " AND deal.developer = '" . $developer . "'  ";
    }
}

if (isset($filter->sort)) {
    $sort = mysqli_real_escape_string($tcon, $_GET['sort']);
    if ($sort == 'company') {
        $sort_order = " ORDER BY `indus_amount` DESC  ";
    }
    if ($sort == 'deals') {
    }
}

if (isset($_GET['branch'])) {
    $branch = mysqli_real_escape_string($tcon, $_GET['branch']);
    if ($branch != 'All') {
        $branch_query = " AND deal.branch = '" . $branch . "'  ";
    }
}

$query_hub = $dated_query . $developer_query . $branch_query;


$sort_order = 'ORDER BY `indus_amount` DESC';
$agent_group = $dbase->queryToWhile_2("SELECT SUM(deal_internal_share.amount_I) AS `indus_amount`,SUM(deal.commission_amount) AS `agent_amount` ,user.dp,user.first_name,user.last_name,user.id,user.userID,user.gender,COUNT(*) AS `deal_count` FROM `user` LEFT JOIN `deal_internal_share` ON deal_internal_share.agentID = user.userID LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE user.rank='4' " . $query_hub . "  GROUP BY user.id " . $sort_order . "  ");


$i = 0;
$rows_report = '';
foreach (array_filter($agent_group) as $agk => $ag_val) {
    $temp_array = [];
    $i = $i + 1;
    $userID = $ag_val['userID'];

    $user_name = $ag_val['first_name'] . ' ' . $ag_val['last_name'];
    if ($ag_val['dp'] != '') {
        $dp = "../../../uploads/dp/thumb/" . $ag_val['dp'];
    } else {
        $dp = "../../../uploads/dp/user.png";
    }


    $direct_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='direct' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");
    $shared_count = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.commission_type='shared' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");

    $rent = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.category='rent' AND deal_internal_share.agentID ='$userID' " . $query_hub . "  ");
    $sale = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE ( deal.category='sale' OR deal.category='resale' ) AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");
    $offplan = $dbase->queryto_fetch_api("SELECT COUNT(*) AS `count`,SUM(deal.purchase_price) AS `total_price`,SUM(deal.commission_amount) AS `commission_amount` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id=deal_internal_share.dealID  WHERE deal.category='offplan' AND deal_internal_share.agentID ='$userID' " . $query_hub . " ");


    $internal_share_qry = $dbase->queryto_fetch_api("SELECT SUM(`amount_A`) AS `amount`,COUNT(*) AS `deal_count` FROM `deal_internal_share` LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID WHERE `agentID`='$userID'  " . $query_hub . " ");
    $internal_share_amt = $internal_share_qry['amount'];
    $deal_count = $internal_share_qry['deal_count'];


    if ($deal_count > 0) {

        $rows_report .= '<tr style="font-size:12px;" >
 <td style="border-bottom:1px solid #ccc;" width="50" ><img src="' . $dp . '" width="50" > </td>
 <td style="border-bottom:1px solid #ccc;" width="120" >' . ucfirst($user_name) . '<br><span style="color:#f00;" >' . $deal_count . ' Deal</span> </td> 
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;" >' . number_format($ag_val['indus_amount'], 0) . '</td>
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;"  >' . $direct_count['count'] . ' Deal <br>' . number_format($direct_count['commission_amount'], 0) . '</td>
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;" >' . $shared_count['count'] . ' Deal<br>' . number_format($shared_count['commission_amount'], 0) . '</td>
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;" >' . $rent['count'] . ' Deal<br>' . number_format($rent['commission_amount'], 0) . '</td>
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;" >'  . $sale['count'] . ' Deal<br>' .  number_format($sale['commission_amount'], 0) . '</td>
 <td style="border-bottom:1px solid #ccc;border-left:1px solid #ccc;" >' . $offplan['count'] . ' Deal<br>' .  number_format($offplan['commission_amount'], 0) . '</td>
 </tr>';
    }
}

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}
$pdf->setFont('helvetica', '', 10);
$pdf->AddPage();

$html = '<body>
<style>
	h1 {
		color: black;
		font-family: arial;
		font-size: 13pt;
		text-decoration: underline;
	}
    
    </style>
<table >
 <tr>
  <td align="center" style="vertical-align: middle;" ><h1 style="text-align:center;text-transform:uppercase;font-size:17px;" >Agent Report</h1></td>  
 </tr> 
 </table>';
$pdf->writeHTML($html, true, false, true, false, '');


$html = '
<table cellpadding="8"  >
<thead>
<tr style="font-weight:bold;" >
<th width="50" style="background-color:#2475e7;color:#fff;" ></th>
<th width="120" style="background-color:#2475e7;color:#fff;" >Agent</th>
<th style="background-color:#2475e7;color:#fff;" >Indus</th>
<th style="background-color:#2475e7;color:#fff;" >Direct</th>
<th style="background-color:#2475e7;color:#fff;" >Shared</th>
<th style="background-color:#2475e7;color:#fff;" >Rent</th>
<th style="background-color:#2475e7;color:#fff;" >Sale</th>
<th style="background-color:#2475e7;color:#fff;" >Offplan</th>
</tr>
</thead> 
 <tbody>
 ' . $rows_report . '
 </tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');


$pdf->SetY(-40);
$pdf->lastPage();
$pdf->Output('Receipt_Voucher_ref.pdf', 'I');
