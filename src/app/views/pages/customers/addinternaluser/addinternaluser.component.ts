import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { FormControl, FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Observable, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { NewbankComponent } from '../newbank/newbank.component';
import { GeneralService } from '../../../../_services/general.service';
import { AdddatatypeComponent } from '../../daterange/adddatatype/adddatatype.component';

@Component({
    selector: 'app-addinternaluser',
    templateUrl: './addinternaluser.component.html',
    styleUrls: ['./addinternaluser.component.scss']
})
export class AddinternaluserComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    id: any = ''
    mode: any = 'add';
    selectedDate: NgbDateStruct;

    attachments_list: any = []
    loader: boolean = false

    edit_doc: any = ''
    dstep: number = 0
    country_array: any = []
    user_details: any = {}
    next_page_reload: any = ''
    rank: any = ''
    from: any = 'list'
    id_number_is: any = ''
    bank_accounts: any = []
    errorObject: any = { type: '', message: '', status: false }
    dob: any = ''
    dropsize: number = 0
    dropsize_done: number = 0
    utype: any = 'AG'
    seniors: any = [];
    addLoader: boolean = false
    CU: any = {}
    op_balance: any = 0
    pay_type_array: any = []
    user_types: any = []
    package_main: any = []
    department_list: any = []
    current_tab: any = 'basic'

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public general: GeneralService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddinternaluserComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any,
    ) {



    }

    ngOnInit(): void {


        this.getAssetData()
        this.from = this.input_data.from
        if (this.input_data.id) {
            this.id = this.input_data.id
            if (this.input_data.step) {
                this.dstep = this.input_data.step
            }
            this.mode = 'edit';
            this.getUserDetails()
        }

        this.validationForm1 = this.formBuilder.group({
            f_name: ['', [Validators.required]],
            l_name: ['', [Validators.maxLength(64), Validators.minLength(3)]],
            type: ['', [Validators.required]],
            position: ['regular', [Validators.required]],
            nationality: ['AE'],
            address: [''],
            pay_type: [''],
            reporting_manager: [''],
            advance_commission: [''],
            gender: ['', [Validators.required]],
            dob: [''],
            phone: ['', [Validators.required]],
            email: [''],
            emp_id: ['', [Validators.maxLength(12), Validators.minLength(3)]],
            biometric_id: ['', [Validators.maxLength(12), Validators.minLength(2)]],
            job: [''],
            commission_percentage: [],
            salary: [''],
            login: [''],
            brn: [''],
            op_balance: [''],
            branch: ['BDO'],
            join_date: [],
            package: [],
            multiple_factor: [''],
            department: ['', [Validators.required]]

        });



    }

    getAssetData() {
        let fields = new Array('country', 'seniors', 'package_main', 'department');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.country_array = this.general.getCountryListJSON();
                        this.pay_type_array = this.general.UserPayTypes()
                        this.seniors = res.data_out.seniors;
                        this.package_main = res.data_out.package_main
                        this.department_list = res.data_out.department
                        this.user_types = this.general.userTypes()
                    }

                }
            });
    }


    setDate(event: any) {
        this.dob = event.year + '-' + event.month + '-' + event.day
    }

    get form1() {
        return this.validationForm1.controls;
    }

    form1Submit() {


        // if (this.validationForm1.valid) {
        this.errorObject = { status: false }
        if (this.validationForm1.dirty) {
            if (this.form1?.['f_name'].value != '' && this.form1?.['phone'].value != '') {

                this.addLoader = true

                let date_ = ''
                if (this.form1?.['dob'].value) {
                    date_ = date_ = this.read.convertDate(this.form1?.['dob'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }
                let jodate_ = ''
                if (this.form1?.['join_date'].value) {
                    jodate_ = this.read.convertDate(this.form1?.['join_date'].value, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }

                let sendData = {
                    action: this.mode,
                    id: this.id,
                    mode: 'add_internal_user',
                    package: this.form1?.['package'].value,
                    f_name: this.form1?.['f_name'].value,
                    l_name: this.form1?.['l_name'].value,
                    rank: this.rank,
                    type: this.form1?.['type'].value,
                    reporting_manager: this.form1?.['reporting_manager'].value,
                    gender: this.form1?.['gender'].value,
                    nationality: this.form1?.['nationality'].value,
                    dob: date_,
                    address: this.form1?.['address'].value,
                    pay_type: this.form1?.['pay_type'].value,
                    op_balance: this.form1?.['op_balance'].value,
                    job: this.form1?.['job'].value,
                    advance_commission: this.form1?.['advance_commission'].value,
                    position: this.form1?.['position'].value,
                    phone: this.form1?.['phone'].value,
                    email: this.form1?.['email'].value,
                    commission_percentage: this.form1?.['commission_percentage'].value,
                    salary: this.form1?.['salary'].value,
                    brn: this.form1?.['brn'].value,
                    branch: this.form1?.['branch'].value,
                    emp_id: this.form1?.['emp_id'].value,
                    multiple_factor: this.form1?.['multiple_factor'].value,
                    biometric_id: this.form1?.['biometric_id'].value,
                    department: this.form1?.['department'].value,
                    join_date: jodate_
                }
                this.read.updateAnyAPI(sendData).subscribe({
                    complete: () => { },
                    next: (res) => {
                        this.addLoader = false
                        if (res.status == 'success') {
                            this.next_page_reload = 'success'
                            if (this.mode == 'add') {
                                if (this.from != 'list') {
                                    this.selRef.close({ id: res.id })
                                } else {
                                    this.closeNicely()
                                }

                            } else { this.getUserDetails(); }
                        } else {
                            this.errorObject = { status: true, value: res.message }
                        }
                    }
                });
            } else { this.errorObject = { status: true, value: 'Incomplete form. Please enter all mandatory fields' } }
        } else {
            if (this.mode == 'edit') { }
        }

    }



    getUserDetails() {
        this.loader = true
        let sendData = { mode: 'view_internal_user', id: this.id }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.loader = false
                    this.user_details = res.user_data;
                    this.attachments_list = res.attachments_list;
                    this.op_balance = res.opening_balance
                    this.rank = this.user_details.rank
                    this.CU = res.CU

                    this.bank_accounts = res.bank_accounts
                    let date = '';
                    if (this.mode == 'edit' && this.user_details.date_of_birth != '' && this.user_details.date_of_birth) {
                        date = this.read.convertDate(this.user_details.date_of_birth, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }

                    let joindate = '';
                    if (this.mode == 'edit' && this.user_details.join_date != '' && this.user_details.join_date) {
                        joindate = this.read.convertDate(this.user_details.join_date, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }


                    this.utype = this.user_details.type

                    this.validationForm1 = this.formBuilder.group({
                        f_name: [this.user_details.first_name, [Validators.required]],
                        l_name: [this.user_details.last_name],
                        reporting_manager: [this.user_details.reporting_manager],
                        dob: [date],
                        type: [this.user_details.type, [Validators.required]],
                        nationality: [this.user_details.country],
                        advance_commission: [this.user_details.advance_commission],
                        address: [this.user_details.address],
                        gender: [this.user_details.gender, [Validators.required]],
                        job: [this.user_details.job],
                        position: [this.user_details.position],
                        email: [this.user_details.email],
                        phone: [this.user_details.phone, [Validators.required]],
                        commission_percentage: [this.user_details.commission_percentage],
                        salary: [this.user_details.salary],
                        emp_id: [this.user_details.emp_id],
                        biometric_id: [this.user_details.biometric_id],
                        brn: [this.user_details.brn],
                        branch: [this.user_details.branch],
                        join_date: [joindate],
                        login: [this.user_details.is_login],
                        op_balance: [this.op_balance],
                        pay_type: [this.user_details.pay_type],
                        package: [this.user_details.payment_package],
                        multiple_factor: [this.user_details.multiple_factor],
                        department: [this.user_details.department, [Validators.required]]


                    });
                }

            }
        });


    }



    updateAny(data: any) {
        if (this.CU.type == 'AD' || this.CU.type == 'AC' || this.CU.type == 'HR') {
            let sendData = data
            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { this.loader = false; },
                next: res => {
                    this.loader = false;
                    if (res.status == 'success') {
                        this.getUserDetails();
                        this.read.alertMe('Done', 'Document updated succesfully!', 'success')
                        this.next_page_reload = true
                    } else {
                        this.read.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                    }
                }
            });
        } else {
            this.read.alertMe('Access Denied', 'Something went wrong , filed to update!', 'error')
        }
    }


    setUtype(event: any) {
        this.utype = event.type
    }


    addBank(mode: any, id: any) {

        let sendData: any = { mode: mode, userID: this.id, user_type: 'internal_user' }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'internal_user' } }
        const dialogRef = this.mdialog.open(NewbankComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '500px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getUserDetails();
            }
        });

    }

    changeTab(tab: any) {
        this.current_tab = tab
    }



    createNew(type: any) {
        let sendData = { type: type }
        const dialogRef = this.mdialog.open(AdddatatypeComponent, {
            disableClose: true,
            data: sendData,
            width: '60vw',
            maxHeight: '70vh',
            minHeight: '500px',
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            this.getAssetData()
        });
    }

    checkDuplicates(phone: any, mode: any) {
    }


    checkOutcoming(event: any) {
        if (event == 'success') {
            this.attachments_list = []
            this.next_page_reload = 'success'
            this.getUserDetails();
        }
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
