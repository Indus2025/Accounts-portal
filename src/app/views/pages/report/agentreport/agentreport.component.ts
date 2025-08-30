import { Component, OnInit, Inject } from '@angular/core';
import { Router } from '@angular/router';
import { of as observableOf, Subscription } from 'rxjs';
import { MAT_DIALOG_DATA, MatDialogRef, MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { PostexpenseComponent } from '../../customers/postexpense/postexpense.component';
import { ViewagentComponent } from '../../customers/viewagent/viewagent.component';
import { PostincomeComponent } from '../../customers/postincome/postincome.component';
import { ViewexpenstransComponent } from '../../customers/viewexpenstrans/viewexpenstrans.component';


@Component({
    selector: 'app-agentreport',
    templateUrl: './agentreport.component.html',
    styleUrls: ['./agentreport.component.scss']
})
export class AgentreportComponent implements OnInit {

    private sub: Subscription = new Subscription();
    loader: boolean = false;
    agent_details: any = {};
    CU: any = {}
    quar_data: any = []
    month_days: any = []

    offplan_loop: any = []
    category_loop: any = []
    invoice_data: any = {}
    chart_data: any = []
    indiv_cat: boolean = false
    userID: any = ''
    next_page_reload: any = ''
    report_data: any = {}
    current_tab: any = 'wallet'
    // current_tab: any = 'report'
    expense_breakdown: boolean = false
    total_expense: any = 0
    expenses: any = []
    opening_balance: any = 0
    outstanding: any = 0
    overall_outstanding: any = 0
    pandl_expenses: any = []
    pandl_total: any = 0
    pandl_expand: boolean = false
    financial_year: any = 2024
    show_chart: boolean = false

    budget_category: any = null
    average_gross: any = 0
    multiply_factor: any = 0
    total_benefit: any = 0
    remaining_amount: any = 0
    show_package: boolean = false
    total_agent_benefit: any = 0
    total_indus_benefit: any = 0
    accumulated_target: any = 0
    achieved_target: any = 0
    profit_margin: any = 0
    expense_margin: any = 0
    total_fixed_allowance: any = 0
    individual_operational_budget: any = 0
    budget_spply: any = 0
    quarterly_fraction: any = 3
    quarter_gross_commission: any = 0
    CommRecType: any = ''
    listing_cost: any = 0
    show_deals: boolean = false
    income_breakdown: boolean = false
    income_list: any = []
    income_total: any = 0
    overall_balance: any = 0
    sales_wallet_break: boolean = false
    jv_total: any = 0
    jv_list: any = []
    jv_breakdown: boolean = false
    outstanding_latest: any = 0
    filter: any = {}


    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        public readService: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public read: ReadService,
        private dialogRef: MatDialogRef<AgentreportComponent>,
        private matDialog: MatDialog
    ) { }

    ngOnInit(): void {

        if (this.data.userID) {
            this.userID = this.data.userID
            this.financial_year = this.data.fy
            this.getAgentReport();
        }
        this.listing_cost = this.data.listing_cost

    }

    changeFY(year: any) {
        this.financial_year = year
        this.getAgentReport()
    }

    getAgentReport() {
        this.loader = true;
        let send = { mode: 'agent_report_single', agent: this.userID, fy: this.financial_year, commrec: this.CommRecType }
        this.readService.reportDataAPI(send).subscribe({
            next: (resc) => {
                this.loader = false;
                if (resc.status == 'success') {
                    this.agent_details = resc.agent_data;
                    this.quar_data = resc.quar_data
                    this.income_list = resc.income_list
                    this.income_total = resc.income_total
                    this.multiply_factor = this.agent_details.multiple_factor ? this.agent_details.multiple_factor : 1

                    this.invoice_data = resc.invoices_data
                    this.chart_data = resc.chart_data
                    this.category_loop = resc.category_loop
                    this.offplan_loop = resc.developer_loop

                    this.report_data = resc.report_data
                    this.total_expense = resc.total_expense
                    this.expenses = resc.expenses
                    this.pandl_expenses = resc.pandl_expenses
                    this.outstanding = resc.outstanding

                    this.outstanding_latest = parseFloat(this.outstanding) + parseFloat(this.income_total)
                    this.outstanding = this.outstanding_latest;

                    this.opening_balance = resc.opening_balance
                    this.pandl_total = resc.pandl_total
                    this.overall_outstanding = parseFloat(this.opening_balance) + parseFloat(this.outstanding);

                    this.remaining_amount = this.report_data.main_agent_gross - (this.agent_details.salary * parseInt(this.multiply_factor) * this.report_data.months)
                    this.overall_balance = this.overall_outstanding
                    // if (this.income_total) {
                    //     this.overall_balance = this.overall_outstanding + parseFloat(this.income_total)
                    // }



                    this.quarterly_fraction = resc.new_fraction
                    this.quarter_gross_commission = resc.quarter_gross_commission

                    this.average_gross = this.report_data.monthly_agent_gross


                    this.budget_category = resc.active_package;
                    if (resc.active_package) {
                        this.total_benefit = parseInt(this.budget_category.incentive) + parseInt(this.budget_category.commission)

                        // salary paid to agent
                        this.total_fixed_allowance = this.agent_details.salary * this.report_data.months
                        this.accumulated_target = this.agent_details.salary * this.multiply_factor * this.report_data.months
                        this.total_agent_benefit = (this.total_fixed_allowance) + this.read.decodePercentage(this.total_benefit, this.remaining_amount)
                        this.total_indus_benefit = this.report_data.main_agent_gross - this.total_agent_benefit

                        if (this.report_data.main_agent_gross >= this.accumulated_target) {
                            this.achieved_target = this.accumulated_target

                        } else {
                            this.achieved_target = this.report_data.main_agent_gross
                        }


                        this.profit_margin = this.read.decodePercentage(this.budget_category.profit_margin, this.remaining_amount)
                            + ((this.achieved_target - this.total_fixed_allowance) * 65 / 100)
                        // 65 is vaariable -- get from backend

                        this.expense_margin = this.read.decodePercentage(this.budget_category.expense_margin, this.remaining_amount)
                            + ((this.achieved_target - this.total_fixed_allowance) * 35 / 100)
                        // 35 is vaariable

                        this.individual_operational_budget = this.report_data.main_agent_gross - this.profit_margin

                        // supply value to Budgeting
                        this.budget_spply = this.individual_operational_budget - this.total_agent_benefit

                    }


                }

            }
        });
    }


    changeCommRec(type: any) {
        this.CommRecType = type
        this.getAgentReport()
    }

    postExpense(data: any) {
        let action = 'add'
        if (data.id) { action = 'edit' }
        let sendData: any = { userID: this.agent_details.userID, action: action, current_data: data }
        const dialogRef = this.matDialog.open(PostexpenseComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getAgentReport();
            }
        });
    }

    postIncome(data: any) {
        let action = 'add'
        if (data.id) { action = 'edit' }
        let sendData: any = { userID: this.agent_details.userID, action: action, current_data: data }
        const dialogRef = this.matDialog.open(PostincomeComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getAgentReport();
            }
        });
    }

    toggleDev() {
        this.indiv_cat = !this.indiv_cat
    }

    manualDismiss() {
        this.dialogRef.close(this.next_page_reload)
    }

    openAgent() {
        const dialogRef = this.matDialog.open(ViewagentComponent, {
            disableClose: true,
            data: { id: this.agent_details.id, rank: this.agent_details.rank, tab: 'overview' },
            minWidth: '80vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getAgentReport()
            }
        });
    }

    downloadPDF() {
        window.open('https://www.indusecosystem.com/accounts/engine/plugins/pdf/try/wallet.php?fy=' + this.financial_year + '&agent=' + this.userID, 'New Window', 'width=1000,height=1000,status=no,menubar=no')
    }

    sendAgent() {

    }

    transactb() {
        this.current_tab = 'deals';
        this.show_deals = true
    }


    openTrans(inc: any, type: any) {
        if (type == 'reciept') {

            const dialogRef = this.matDialog.open(ViewexpenstransComponent, {
                disableClose: true,
                data: { type: type },
                minWidth: '80vw',
                closeOnNavigation: true,
                panelClass: 'big-modal'
            });
            this.router.events
                .subscribe(() => {
                    dialogRef.close();
                });
            dialogRef.afterClosed().subscribe(result => {
                if (result == 'success') {
                    this.getAgentReport()
                }
            }); 
        }
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
