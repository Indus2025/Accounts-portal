<?php
include "../../db/dBase.php";
$dbase = new dBase();
$tcon = $dbase->con;
$full_date = date("Y-m-d H:i");

function getOpeningBalance($dbase, $userID, $year)
{
    $startingYear = 2022;

    // Fetch the base year opening balance
    $overallOutstandingStart = $dbase->queryto_fetch_api("
        SELECT `amount`
        FROM `opening_balance`
        WHERE `year` = '$startingYear'
          AND `userID` = '$userID'
    ");

    $overallOutstanding = $overallOutstandingStart['amount'] ?? 0;

    // Loop to calculate balances year-by-year up to the specified year
    for ($currentYear = $startingYear + 1; $currentYear <= $year; $currentYear++) {
        $prevYear = $currentYear - 1;

        // Fetch internal share amounts for the previous year
        $internalRow = $dbase->queryto_fetch_api("
            SELECT SUM(deal_internal_share.final_agent_amount) AS `sum`
            FROM `deal_internal_share`
            LEFT JOIN `deal` ON deal.id = deal_internal_share.dealID
            WHERE deal.cancelled <> '1'
              AND deal.deleted <> '1'
              AND deal_internal_share.agentID = '$userID'
              AND YEAR(deal.deal_date) = '$prevYear'
        ");

        // Fetch total expenses for the previous year (excluding P&L type)
        $expensesTotal = $dbase->queryto_fetch_api("
            SELECT SUM(expenses.amount) AS `amount`
            FROM `expenses`
            WHERE expenses.userID = '$userID'
              AND `type` <> 'pandl'
              AND YEAR(expenses.dated) = '$prevYear'
        ");

        // Calculate outstanding balance for the previous year
        $expense = $expensesTotal['amount'] ?? 0;
        $internalSum = $internalRow['sum'] ?? 0;
        $outstanding = $internalSum - $expense;

        // Update overall outstanding balance
        $overallOutstanding += $outstanding;
    }

    return $overallOutstanding;
}


$userID = '62fe07cda0630';
$year = 2025;

// Call the function with your database connection object
$openingBalance = getOpeningBalance($dbase, $userID, $year);

echo "Opening Balance for $year: $openingBalance";

exit;