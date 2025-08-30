import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { MatSnackBar } from '@angular/material/snack-bar';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-paypackage',
    templateUrl: './paypackage.component.html',
    styleUrls: ['./paypackage.component.scss']
})
export class PaypackageComponent implements OnInit {


    private sub: Subscription = new Subscription();
    packageForm: FormGroup;
    data: any = [];
    data_main: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    filter: any = {}
    CU: any = {}
    current_tab: any = 'list'
    addLoader: boolean = false
    selected_package: any = {}
    type_list: any = []
    type: any = 'fixed'
    package: any = ''
    selected_main: any = {}

    constructor(

        private snackbar: MatSnackBar,
        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public route: ActivatedRoute,
        private formBuilder: FormBuilder

    ) { }

    ngOnInit(): void {

        this.route.queryParams.subscribe(params => {
            this.filter = params;
            this.type = this.filter.type
            this.package = this.filter.package
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

        this.packageForm = this.formBuilder.group({
            mainID: ['', [Validators.required]],
            active_date: ['', [Validators.required]],
            com_from: ['', [Validators.required]],
            com_to: ['', [Validators.required]],
            comment: [''],
            title: ['', [Validators.required]],
            type: ['', [Validators.required]],
            commission: ['', [Validators.required]],
            incentive: ['', [Validators.required]],
            status: ['', [Validators.required]],
            profit_margin: ['', [Validators.required]],
            expense_margin: ['', [Validators.required]]

        });


    }


    ngAfterViewInit() {
        this.loadData();
        this.type_list = this.generalService.UserPayTypes();
    }

    loadData(mode?: any) {
        if (mode != 'silent') {
            this.loader = true;
        }
        let send = { mode: 'packages_list', type: this.type, package: this.package }
        this.read.packageDataAPI(send).subscribe({
            next: (resc) => {
                this.loader = false;
                if (resc.status == 'success') {
                    this.data = resc.list
                    this.data_main = resc.main_list
                }

            }
        });

    }

    navigateTo(mode: any, value: any) {
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'package') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { package: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'type') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { type: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    findTotal(v1: any, v2: any) {
        return parseInt(v1) + parseInt(v2);
    }

    openDetails(row: any) {
        this.current_tab = 'view'
        this.selected_package = row
    }


    changeTab(tab: any) {
        if (tab == 'list' || tab == 'new') {
            this.selected_package = {}
            this.packageForm.reset()
        }
        this.current_tab = tab
    }



    get form1() {
        return this.packageForm.controls;
    }


    packageSubmit() {
        if (this.packageForm.invalid) { this.snackbar.open("Incomplete form", "OK"); return; }
        if (this.form1?.['active_date'].value != '') {
            this.addLoader = true
            let active_date = this.form1?.['active_date'].value
            let active_date_ = this.read.convertDate(active_date, 'DD/MM/YYYY', 'YYYY-MM-DD')

            let idTo = ''
            if (this.current_tab == 'edit') {
                idTo = this.selected_package.id
            }

            let sendData = {
                id: idTo,
                mode: 'add-package',
                effective_date: active_date_,
                mainID: this.form1?.['mainID'].value,
                type: this.form1?.['type'].value,
                comment: this.form1?.['comment'].value,
                com_from: this.form1?.['com_from'].value,
                com_to: this.form1?.['com_to'].value,
                commission: this.form1?.['commission'].value,
                incentive: this.form1?.['incentive'].value,
                profit_margin: this.form1?.['profit_margin'].value,
                expense_margin: this.form1?.['expense_margin'].value,
                status: this.form1?.['status'].value,
                title: this.form1?.['title'].value
            }
            this.read.packageDataAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.packageForm.reset()
                        this.changeTab('list')
                        this.loadData('silent')
                        this.snackbar.open("Package updated succesfully", "OK")
                    }
                }
            });
        }

    }

    decideReq(mode: any) {
        let sendData = { mode: mode, id: this.selected_package.id };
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

    editPackage() {
        this.changeTab('edit')

        let active_date_ = this.selected_package.effective_date
        let active_date = this.read.convertDate(active_date_, 'YYYY-MM-DD', 'DD/MM/YYYY')

        this.packageForm = this.formBuilder.group({
            mainID: [this.selected_package.mainID, [Validators.required]],
            active_date: [active_date, [Validators.required]],
            type: [this.selected_package.type, [Validators.required]],
            title: [this.selected_package.title, [Validators.required]],
            comment: [this.selected_package.comment],
            com_from: [this.selected_package.com_from, [Validators.required]],
            com_to: [this.selected_package.com_to, [Validators.required]],
            commission: [this.selected_package.commission, [Validators.required]],
            incentive: [this.selected_package.incentive, [Validators.required]],
            expense_margin: [this.selected_package.expense_margin, [Validators.required]],
            profit_margin: [this.selected_package.profit_margin, [Validators.required]],
            status: [this.selected_package.status]
        });
    }


    addNewMain(event: any) {
        let send = { mode: 'add-main', name: event }
        this.modifyMain(send);
    }
    deleteMain(id: any) {
        let send = { mode: 'delete-main', id: id }
        this.modifyMain(send);
    }
    updateMain(name: any, id: any) {
        let send = { mode: 'edit-main', id: id, name: name }
        this.modifyMain(send);
    }

    modifyMain(sendData: any) {
        this.read.packageDataAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.loadData()
                } else {
                    this.snackbar.open(res.msg, "OK")
                }
            }
        });
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
