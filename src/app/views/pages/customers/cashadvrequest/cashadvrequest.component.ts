import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { MatSnackBar } from '@angular/material/snack-bar';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-cashadvrequest',
    templateUrl: './cashadvrequest.component.html',
    styleUrls: ['./cashadvrequest.component.scss']
})
export class CashadvrequestComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    cashForm: FormGroup;
    officeForm: FormGroup

    cashLoader: boolean = false
    displayedColumns: string[] = ['ref_number', 'request_by', 'amount', 'reason', 'type', 'request_date', 'status'];
    data: any = [];
    resultsLength: any = 0;
    request_list: any = [];
    last_request: any = {}
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    searchval: any = '';
    sort_by: any = 'date'
    CU: any = {}
    current_tab: any = 'list'
    type_list: any = [{ slug: 'loan', title: 'Loan' }, { slug: 'salary advance', title: 'Salary advance' }, { slug: 'other', title: 'Other' }]
    addLoader: boolean = false
    selected_request: any = {}
    outstanding: any = 0
    before: any = {}
    eligibility: boolean = true
    request_count: any = 0

    constructor(

        private snackbar: MatSnackBar,
        public read: ReadService,
        private router: Router,
        public generalSer:GeneralService,
        public route: ActivatedRoute,
        private formBuilder: FormBuilder

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('request_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;



        this.cashForm = this.formBuilder.group({
            request_date: ['', [Validators.required]],
            amount: ['', [Validators.required]],
            reason: ['', [Validators.required]],
            comment: ['', [Validators.required]],
            type: ['', [Validators.required]],
        });

        this.officeForm = this.formBuilder.group({
            accounts_remark: ['', [Validators.required]],
            eligibility: ['', [Validators.required]]
        });



    }


    ngAfterViewInit() {
        this.loadData();

    }

    loadData(mode?: any) {
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                return this.read!.cashRequestList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
                    this.getCashDetails()
                    return data.list;
                }),
                catchError((ee) => {
                    this.loader = false;
                    return observableOf([]);
                })
            ).subscribe(data => this.data = data);
        }
    }


    searchCustomer(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigateTo(mode: any, value: any) {

        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'request') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { request: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    openDetails(row: any) {
        this.selected_request = row


        this.getCashDetails()

        this.changeTab('view')
    }


    getCashDetails() {
        this.cashLoader = true
        let sendData = { mode: 'cash_adv_details', id: this.CU.userID }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.cashLoader = false
                if (res.status == 'success') {
                    this.last_request = res.last_request
                    this.outstanding = res.outstanding
                    this.before = res.before
                    this.request_count = res.request_count
                    if (this.request_count > 0) {
                        if (this.outstanding > 1000 || this.before.m > 3) {
                            this.eligibility = false
                        }
                        if (this.outstanding < 1000 && this.before.m < 3) {
                            this.eligibility = true
                        }
                    } else {
                        this.outstanding = 0
                        this.eligibility = true
                    }
                }
            }
        });
    }

    changeTab(tab: any) {
        if (tab == 'list' || tab == 'new') {
            this.selected_request = {}
            this.cashForm.reset()
        }

        if (tab == 'view') {
            this.officeForm = this.formBuilder.group({
                accounts_remark: [this.selected_request.accounts_remark, [Validators.required]],
                eligibility: [this.selected_request.eligibility, [Validators.required]]
            });
        }
        this.current_tab = tab
    }



    get form1() {
        return this.cashForm.controls;
    }


    cashSubmit() {
        if (this.cashForm.invalid) { this.snackbar.open("Incomplete form", "OK"); return; }
        if (this.form1?.['request_date'].value != '' && this.form1?.['amount'].value != '') {
            this.addLoader = true
            let request_date_ = this.form1?.['request_date'].value
            let request_date = this.read.convertDate(request_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')

            let idTo = ''
            if (this.current_tab == 'edit') {
                idTo = this.selected_request.id
            }

            let sendData = {
                id: idTo,
                mode: 'add-cash-request',
                request_date: request_date,
                amount: this.form1?.['amount'].value,
                type: this.form1?.['type'].value,
                comment: this.form1?.['comment'].value,
                reason: this.form1?.['reason'].value,
            }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.cashForm.reset()
                        this.changeTab('list')
                        this.loadData('silent')
                        this.snackbar.open("Request submitted succesfully", "OK")
                    }
                }
            });
        }

    }

    decideReq(mode: any) {
        let sendData = { mode: mode, id: this.selected_request.id };
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.changeTab('list')
                    this.loadData('silent')
                }
            }
        });
    }

    editRequest() {
        this.changeTab('edit')

        let request_date_ = this.selected_request.request_date
        let request_date = this.read.convertDate(request_date_, 'YYYY-MM-DD', 'DD/MM/YYYY')
        this.cashForm = this.formBuilder.group({
            request_date: [request_date, [Validators.required]],
            reason: [this.selected_request.reason, [Validators.required]],
            comment: [this.selected_request.comment, [Validators.required]],
            amount: [this.selected_request.amount, [Validators.required]],
            type: [this.selected_request.type, [Validators.required]]
        });
    }


    get form2() {
        return this.officeForm.controls;
    }
    officeSubmit() {
        if (this.officeForm.invalid) { this.snackbar.open("Incomplete form", "OK"); return; }
        if (this.form2?.['accounts_remark'].value != '') {

            let sendData = {
                id: this.selected_request.id,
                mode: 'update-cash-request',
                accounts_remark: this.form2?.['accounts_remark'].value,
                eligibility: this.form2?.['eligibility'].value,
            }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.loadData('silent')
                        this.snackbar.open("Request submitted succesfully", "OK")
                    }
                }
            });
        }
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
