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
    selector: 'app-passportrequest',
    templateUrl: './passportrequest.component.html',
    styleUrls: ['./passportrequest.component.scss']
})
export class PassportrequestComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    passportForm: FormGroup;

    displayedColumns: string[] = ['ref_number', 'request_by', 'reason', 'request_date', 'exp_return', 'status'];
    data: any = [];
    resultsLength: any = 0;
    request_list: any = [];
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    searchval: any = '';
    sort_by: any = 'date'
    CU: any = {}
    current_tab: any = 'list'

    country_list: any = []
    addLoader: boolean = false
    selected_request: any = {}

    constructor(

        private snackbar: MatSnackBar,
        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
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



        this.passportForm = this.formBuilder.group({
            request_date: ['', [Validators.required]],
            exp_return: ['', [Validators.required]],
            reason: ['', [Validators.required]],
            comment: ['', [Validators.required]],
            residing_country: ['', [Validators.required]],
            local_phone: ['', [Validators.required]],

        });


    }


    ngAfterViewInit() {
        this.loadData();
        this.country_list = this.generalService.getCountryListJSON();
    }

    loadData(mode?: any) {
        if (this.paginator) {
            merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
                if (mode != 'silent') {
                    this.loader = true;
                }
                return this.read!.passportRequestList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
            }),
                map(data => {
                    this.loader = false;
                    this.resultsLength = data.count;
                    this.CU = data.CU;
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
        this.current_tab = 'view'
        this.selected_request = row
    }



    changeTab(tab: any) {
        if (tab == 'list' || tab == 'new') {
            this.selected_request = {}
            this.passportForm.reset()
        }
        this.current_tab = tab
    }



    get form1() {
        return this.passportForm.controls;
    }


    passportSubmit() {
        if (this.passportForm.invalid) { this.snackbar.open("Incomplete form", "OK"); return; }
        if (this.form1?.['request_date'].value != '' && this.form1?.['exp_return'].value != '') {
            this.addLoader = true
            let request_date_ = this.form1?.['request_date'].value
            let request_date = this.read.convertDate(request_date_, 'DD/MM/YYYY', 'YYYY-MM-DD')
            let exp_return_ = this.form1?.['exp_return'].value
            let exp_return = this.read.convertDate(exp_return_, 'DD/MM/YYYY', 'YYYY-MM-DD')

            let idTo = ''
            if (this.current_tab == 'edit') {
                idTo = this.selected_request.id
            }

            let sendData = {
                id: idTo,
                mode: 'add-passport-request',
                request_date: request_date,
                exp_return: exp_return,
                local_phone: this.form1?.['local_phone'].value,
                residing_country: this.form1?.['residing_country'].value,
                comment: this.form1?.['comment'].value,
                reason: this.form1?.['reason'].value,
            }
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.passportForm.reset()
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

        let exp_return_ = this.selected_request.exp_return
        let exp_return = this.read.convertDate(exp_return_, 'YYYY-MM-DD', 'DD/MM/YYYY')


        this.passportForm = this.formBuilder.group({
            request_date: [request_date, [Validators.required]],
            exp_return: [exp_return, [Validators.required]],
            reason: [this.selected_request.reason, [Validators.required]],
            comment: [this.selected_request.comment, [Validators.required]],
            residing_country: [this.selected_request.residing_country, [Validators.required]],
            local_phone: [this.selected_request.local_phone, [Validators.required]]
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
