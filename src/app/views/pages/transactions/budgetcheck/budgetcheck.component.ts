import { Component, OnInit } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-budgetcheck',
    templateUrl: './budgetcheck.component.html',
    styleUrls: ['./budgetcheck.component.scss']
})
export class BudgetcheckComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm: FormGroup;
    loader: boolean = false
    goal: any = 0
    profit_amount: any = 0
    expense_amount: any = 0
    overall_agent_amount: any = 0
    remaining_share_amount: any = 0
    marketing_amount: any = 0
    operation_amount: any = 0
    office_amount: any = 0
    staff_amount: any = 0
    profit_percentage: any = 0
    expense_percentage: any = 0
    overall_agent_share: any = 0
    remaining_share: any = 0
    marketing: any = 0
    operation: any = 0
    office: any = 0
    staff: any = 0
    toggle_operation: boolean = false
    error_list: any = []
    error: boolean = false
    budget_data: any = {}
    id: any = ''
    filter: any = {}
    title: any = ''
    main_data: any = {}
    additional_params: any = 0
    operation_sub: any = []
    operation_array: any = []
    operational_total: any = 0
    operational_total_amount: any = 0
    editSubMode: any = false


    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public generalService: GeneralService
    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('report')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.id) {
                this.id = this.filter.id
                let send_ = { mode: 'get-budget', id: this.id }
                this.budgetData(send_);
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

        this.setDefaultForm()

        let send_ = { mode: 'get-active-budget-template', id: this.id }
        this.budgetData(send_);



    }


    setUP(mode: any, event: any) {
        let value = event.target.value
        let index = this.operation_sub.findIndex((x: { slug: any; }) => x.slug === mode);
        let amount = this.calculateSUB(value, this.operation, this.operation_amount)
        let current = this.operation_sub[index]
        current.percentage = value
        current.amount = amount
        this.operation_sub[index] = current
        this.findTotal()
    }

    findTotal() {
        let total: any = 0
        this.operation_sub.forEach((element: any) => {
            if (element.percentage) {
                total = parseFloat(total) + parseFloat(element.percentage)
            }
        });
        this.operational_total = total
        this.operational_total_amount = this.read.decodePercentage(this.operational_total, this.remaining_share_amount)
    }

    setDefaultForm() {
        this.validationForm = this.formBuilder.group({
            title: ['Budget', Validators.required],
            goal: [15000000, Validators.required],
            profit_percentage: [30, Validators.required],
            expense_percentage: [70, Validators.required],
            overall_agent_share: [50, Validators.required],
            remaining_share: [20, Validators.required],
            marketing: [30, Validators.required],
            operation: [35, Validators.required],
            office: [15, Validators.required],
            staff: [20, Validators.required]
        });
        this.formSubmit()
    }

    get form() {
        return this.validationForm.controls;
    }

    formSubmit() {
        this.loader = true

        this.title = this.form?.['title'].value
        this.goal = this.form?.['goal'].value
        this.profit_percentage = this.form?.['profit_percentage'].value
        this.expense_percentage = this.form?.['expense_percentage'].value
        this.overall_agent_share = this.form?.['overall_agent_share'].value
        this.remaining_share = this.form?.['remaining_share'].value
        this.marketing = this.form?.['marketing'].value
        this.operation = this.form?.['operation'].value
        this.office = this.form?.['office'].value
        this.staff = this.form?.['staff'].value

        if (parseFloat(this.profit_percentage) + parseFloat(this.expense_percentage) <= 100) {
            let bbc = parseFloat(this.overall_agent_share) + parseFloat(this.remaining_share)
            if (bbc != this.expense_percentage) {
                this.calcExpense()
                this.error_list = []
            } else {
                this.error = false
                let calculated_expense = parseFloat(this.marketing) + parseFloat(this.operation) + parseFloat(this.office) + parseFloat(this.staff);
                if (calculated_expense != 100) {
                    this.error = true
                    this.error_list = []
                    this.error_list.push('Total Expense is invalid , sub categories under Expense budget is not tally . Calculated expense is %' + calculated_expense + '. expecting 100%')
                } else {
                    this.error = false
                    this.profit_amount = this.read.decodePercentage(this.profit_percentage, this.goal)
                    this.expense_amount = this.read.decodePercentage(this.expense_percentage, this.goal)
                    this.overall_agent_amount = this.read.decodePercentage(this.overall_agent_share, this.goal)
                    this.remaining_share_amount = this.read.decodePercentage(this.remaining_share, this.goal)
                    this.marketing_amount = this.read.decodePercentage(this.marketing, this.remaining_share_amount)
                    this.office_amount = this.read.decodePercentage(this.office, this.remaining_share_amount)
                    this.staff_amount = this.read.decodePercentage(this.staff, this.remaining_share_amount)
                    this.operation_amount = this.read.decodePercentage(this.operation, this.remaining_share_amount)
                }

            }
        } else {
            this.validationForm.reset()
            this.error = true
            this.error_list = []
            this.error_list.push('Profit / Expense ratio is invalid')
        }

    }



    calculateSUB(sub: any, main: any, amount: any) {
        return (sub / main) * amount
    }

    calcExpense() {
        this.expense_percentage = 100 - this.form?.['profit_percentage'].value
        this.form?.['expense_percentage'].patchValue(this.expense_percentage)
        this.remaining_share = this.expense_percentage - this.overall_agent_share
        this.form?.['remaining_share'].patchValue(this.remaining_share)
    }



    saveBudget() {
        this.formSubmit()
        let bdata = {
            'title': this.title,
            'goal': this.goal,
            'profit_percentage': this.profit_percentage,
            'expense_percentage': this.expense_percentage,
            'overall_agent_share': this.overall_agent_share,
            'remaining_share': this.remaining_share,
            'marketing': this.marketing,
            'operation': this.operation,
            'office': this.office,
            'staff': this.staff,
            'operation_sub': this.operation_sub
        }

        let send_ = { mode: 'add-budget', bdata: bdata, 'id': this.id }
        this.read.updateAnyAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.router.navigate(['/transactions/budget-list'], { relativeTo: this.route, skipLocationChange: false });
                }
            }
        });
    }

    budgetData(send: any) {
        let send_ = send
        this.read.generalReadAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {

                    if (send.mode == 'get-budget') {
                        this.budget_data = res.budget
                        this.main_data = res.main
                        this.setExisting()
                    } else {
                        this.operation_sub = res.template
                        this.findTotal()

                    }
                }
            }
        });
    }


    getPercentageByTitle(title: string): string | undefined {
        const goal = this.budget_data.find((item: { title: string; }) => item.title === title);
        return goal ? goal.percentage : undefined;
    }

    setExisting() {

        let b_goal = this.getPercentageByTitle('goal')
        let b_title = this.main_data.title
        let b_profit_percentage = this.getPercentageByTitle('profit_percentage')
        let b_expense_percentage = this.getPercentageByTitle('expense_percentage')
        let b_overall_agent_share = this.getPercentageByTitle('overall_agent_share')
        let b_remaining_share = this.getPercentageByTitle('remaining_share')
        let b_marketing = this.getPercentageByTitle('marketing')
        let b_operation = this.getPercentageByTitle('operation')
        let b_office = this.getPercentageByTitle('office')
        let b_staff = this.getPercentageByTitle('staff')

        this.validationForm = this.formBuilder.group({
            title: [b_title, Validators.required],
            goal: [b_goal, Validators.required],
            profit_percentage: [b_profit_percentage, Validators.required],
            expense_percentage: [b_expense_percentage, Validators.required],
            overall_agent_share: [b_overall_agent_share, Validators.required],
            remaining_share: [b_remaining_share, Validators.required],
            marketing: [b_marketing, Validators.required],
            operation: [b_operation, Validators.required],
            office: [b_office, Validators.required],
            staff: [b_staff, Validators.required]
        });
        this.formSubmit()

    }

    addParam(data: any) {
        let send = { mode: 'add-expense-param', name: data }
        this.updateAny(send)
    }

    updateAny(sendData: any) {
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.budgetData({ mode: 'get-active-budget-template', id: this.id });
                } else {
                    this.error = true
                    this.error_list = []
                    this.error_list.push(res.msg)
                }
            }
        });
    }

    SaveSubParam(current: any, id: any) {
        let items_ = current._items
        let items = ''
        items_.forEach((element: any) => {
            let het = element.value ? element.value : element
            items = items + ',' + het
        });
        let send = { mode: 'add-sub-param', id: id, items: items }
        this.editSubMode = false
        this.updateAny(send)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }

}
