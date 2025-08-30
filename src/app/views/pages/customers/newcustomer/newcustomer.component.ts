import { Component, OnInit, Inject, ViewChild, TemplateRef } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { WizardComponent as BaseWizardComponent } from 'angular-archwizard';
import { NgbDateStruct, NgbModal } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { NewbankComponent } from '../newbank/newbank.component';
import { GeneralService } from '../../../../_services/general.service';
import { Router } from '@angular/router';



@Component({
    selector: 'app-newcustomer',
    templateUrl: './newcustomer.component.html',
    styleUrls: ['./newcustomer.component.scss']
})
export class NewcustomerComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;
    @ViewChild('wizardForm') wizardForm: BaseWizardComponent;

    id: any = ''
    mode: any = 'add';
    selectedDate: NgbDateStruct;
    attachments_list: any = []
    loader: boolean = false
    dstep: number = 0
    country_array: any = []
    customer_details: any = {}
    final_ref: any = ''
    next_page_reload: any = ''
    customerID: any = ''
    ctype: any = ''
    from: any = 'list'
    id_number_is: any = ''
    bank_accounts: any = []
    errorObject: any = { type: '', message: '', status: false }
    dob: any = ''
    job_array: any = []
    employment_type_array: any = []
    duplicate_count: any = 0
    duplicate_loop: any = []
    default_doc_type: any = ''
    fund_source: any = []
    selected_new_industry: any = {}
    parent_where: any = 'list'
    new_industry_name: any = ''
    emirate_list: any = []
    contacting_person: any = {}
    corp_customer_doc_types: any = []
    missing_data: any = []
    addLoader: any = false
    CU: any = {}
    prefill_data: any = {}
    name_validity: any = false

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        private modalService: NgbModal,
        public generalService: GeneralService,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<NewcustomerComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any
    ) {



    }

    ngOnInit(): void {

        this.read.checkPermiss('customer_write')
        this.getAssetData()
        this.country_array = this.generalService.getCountryListJSON();
        this.parent_where = this.input_data.parent_where

        if (this.input_data.prefill) {
            this.prefill_data = this.input_data.prefill
        }

        if (this.input_data.id) {
            this.id = this.input_data.id
            if (this.input_data.step) {
                this.dstep = this.input_data.step
            }
            if (this.input_data.default_type) {
                this.default_doc_type = this.input_data.default_type
            }

            this.mode = 'edit';
            this.getCustomerDetails()


        }
        if (this.mode == 'add') {
            this.getNtextID();
        }

        this.validationForm1 = this.formBuilder.group({
            ref_number: ['', [Validators.required]],
            name: [this.prefill_data.name, [Validators.required, Validators.maxLength(255), Validators.minLength(3)]],
            customer_type: ['individual', [Validators.required]],
            nationality: [],
            birth_place: [],
            initial: [''],
            address_1: [''],
            designation: [''],
            premium: [''],
            current_employer: [''],
            address_2: [''],
            current_resident: [],
            work_location: [],
            screening: [''],
            is_resident: [''],
            fund_source: [''],
            gender: [''],
            trn: [''],
            dob: [''],
            industry: [''],
            employment_type: [''],
            phone_1: [this.prefill_data.phone, [Validators.maxLength(21), Validators.minLength(5)]],
            phone_2: ['', [Validators.maxLength(21), Validators.minLength(5)]],
            email_1: [this.prefill_data.email],
            emirate: ['dubai'],
            email_2: [''],
            pc_name: [''],
            pc_phone: [''],
            pc_company: [],
            pc_email: [''],
            city: ['', [Validators.maxLength(128), Validators.minLength(3)]],
            zip: ['', [Validators.maxLength(10), Validators.minLength(3)]],
        });

    }

    getAssetData() {
        let fields = new Array('industry', 'employment_type', 'fund_source', 'corp_customer_doc_types');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.CU = res.CU
                        this.employment_type_array = res.data_out.employment_type
                        this.job_array = res.data_out.industry;
                        this.fund_source = this.generalService.getFundArray();
                        this.emirate_list = this.generalService.getEmirateArray();
                        this.corp_customer_doc_types = res.data_out.corp_customer_doc_types
                    }
                }
            });
    }


    readAnyInline(send: any) {
        this.loader = true;
        this.read.generalReadAPI(send).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    if (send.mode == 'customer_check_duplicate') {
                        this.duplicate_count = res.count
                        this.duplicate_loop = res.loop
                        if (this.duplicate_count > 0) {
                            this.errorObject = { status: true, value: this.duplicate_count + ' ' + this.read.SorP(this.duplicate_count, 'duplicate') + '  found' }
                        } else { this.errorObject = { status: false } }
                    }
                    if (send.mode == 'customer_count') {
                        let last_customer_id = 1
                        if (res.last_customer_id) {
                            last_customer_id = parseInt(res.last_customer_id) + 1;
                        } else { last_customer_id = 1; }
                        this.final_ref = 'IRE-CL-' + last_customer_id
                        this.form1?.['ref_number'].patchValue(this.final_ref)
                    }
                }
                this.loader = false;
            }
        });
    }

    getNtextID() {
        let sendData = { mode: 'customer_count' };
        this.readAnyInline(sendData)
    }

    setDate(event: any) {
        this.dob = event.year + '-' + event.month + '-' + event.day
    }

    get form1() {
        return this.validationForm1.controls;
    }

    form1Submit() {

        if (this.CU.type == 'AD' || this.CU.type == 'AC') {
            this.errorObject = { status: false }
            // if (this.validationForm1.dirty) {
            if (this.form1?.['name'].value != '') {

                this.addLoader = true

                let date = this.form1?.['dob'].value
                let date_ = ''
                if (this.form1?.['dob'].value) {
                    date_ = this.read.convertDate(date, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }

                let sendData = {
                    id: this.id,
                    initial: this.form1?.['initial'].value,
                    mode: 'add-customer',
                    ref_number: this.final_ref,
                    customer_type: this.form1?.['customer_type'].value,
                    name: this.form1?.['name'].value,
                    gender: this.form1?.['gender'].value,
                    nationality: this.form1?.['nationality'].value,
                    birth_place: this.form1?.['birth_place'].value,
                    premium: this.form1?.['premium'].value,
                    designation: this.form1?.['designation'].value,
                    is_resident: this.form1?.['is_resident'].value,
                    work_location: this.form1?.['work_location'].value,
                    current_resident: this.form1?.['current_resident'].value,
                    dob: date_,
                    address_1: this.form1?.['address_1'].value,
                    address_2: this.form1?.['address_2'].value,
                    industry: this.form1?.['industry'].value,
                    employment_type: this.form1?.['employment_type'].value,
                    current_employer: this.form1?.['current_employer'].value,
                    TRN: this.form1?.['trn'].value,
                    phone_1: this.form1?.['phone_1'].value,
                    phone_2: this.form1?.['phone_2'].value,
                    email_1: this.form1?.['email_1'].value,
                    email_2: this.form1?.['email_2'].value,
                    emirate: this.form1?.['emirate'].value,
                    fund_source: this.form1?.['fund_source'].value,
                    pc_name: this.form1?.['pc_name'].value,
                    pc_phone: this.form1?.['pc_phone'].value,
                    pc_email: this.form1?.['pc_email'].value,
                    pc_company: this.form1?.['pc_company'].value,
                    city: this.form1?.['city'].value,
                    zip: this.form1?.['zip'].value
                }
                this.read.updateAnyAPI(sendData).subscribe({
                    complete: () => { },
                    next: (res) => {
                        this.addLoader = false
                        if (res.status == 'success') {
                            this.next_page_reload = 'success'
                            this.id = res.id
                            this.getCustomerDetails();
                            this.wizardForm.goToNextStep();
                        }
                    }
                });
            } else { this.errorObject = { status: true, value: 'Incomplete form. Please enter all mandatory fields' } }
        }
        // } else {
        //     this.read.alertMe('Access Denied', 'You dont have permission to modify customer data, Please contact accounts department', 'error')

        // }
    }



    getCustomerDetails() {
        let sendData = { mode: 'view_customer', id: this.id }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.CU = res.CU;
                    if (this.CU.type != 'AD' && this.CU.type != 'AC') {
                        // this.closeNicely()
                    }
                    this.customer_details = res.data;
                    this.attachments_list = res.attachments_list;
                    this.final_ref = this.customer_details.ref_number
                    this.contacting_person = res.contacting_person ? res.contacting_person : {}
                    this.ctype = this.customer_details.customer_type
                    this.missing_data = res.missing_data
                    this.bank_accounts = res.bank_accounts
                    let date = ''
                    if (this.mode == 'edit' && this.customer_details.date_of_birth != '' && this.customer_details.date_of_birth != null) {
                        date = this.read.convertDate(this.customer_details.date_of_birth, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }


                    this.validationForm1 = this.formBuilder.group({
                        ref_number: [this.final_ref, [Validators.required]],
                        name: [this.customer_details.name, [Validators.required, Validators.maxLength(255), Validators.minLength(3)]],
                        dob: [date],
                        initial: [this.customer_details.initial],
                        designation: [this.customer_details.designation],
                        current_employer: [this.customer_details.current_employer],
                        customer_type: [this.customer_details.customer_type, [Validators.required]],
                        nationality: [this.customer_details.nationality],
                        birth_place: [this.customer_details.birth_place],
                        current_resident: [this.customer_details.current_resident],
                        work_location: [this.customer_details.work_location],
                        premium: [this.customer_details.premium],
                        screening: [this.customer_details.screening],
                        fund_source: [this.customer_details.fund_source],
                        address_1: [this.customer_details.address_1],
                        address_2: [this.customer_details.address_2],
                        gender: [this.customer_details.gender],
                        trn: [this.customer_details.trn],
                        emirate: [this.customer_details.emirate],
                        is_resident: [this.customer_details.is_resident],
                        industry: [this.customer_details.industry],
                        employment_type: [this.customer_details.employment_type],
                        email_1: [this.customer_details.email],
                        email_2: [this.customer_details.email_2],
                        pc_name: [this.contacting_person.name],
                        pc_phone: [this.contacting_person.phone],
                        pc_email: [this.contacting_person.email],
                        pc_company: [this.contacting_person.company],
                        phone_1: [this.customer_details.phone_1, [Validators.maxLength(21), Validators.minLength(5)]],
                        phone_2: [this.customer_details.phone_2, [Validators.maxLength(21), Validators.minLength(5)]],
                        zip: [this.customer_details.zip, [Validators.maxLength(10), Validators.minLength(3)]],
                        city: [this.customer_details.city, [Validators.maxLength(128), Validators.minLength(3)]]
                    });

                }
            }
        });
    }


    updateAny(data: any) {
        let sendData = data
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    if (sendData.mode != 'add-industry') {
                        this.getCustomerDetails();
                        this.read.alertMe('Done', 'Customer updated succesfully!', 'success')
                        this.next_page_reload = true
                    }
                    if (sendData.mode == 'add-industry') {
                        this.job_array = res.list;
                        this.form1?.['industry'].patchValue(res.id.toString())
                    }
                } else {
                    this.read.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                }
            }
        });
    }

    setCtype(ctype: any) {
        this.ctype = ctype
    }

    addBank(mode: any, id: any, current_data: any) {
        let sendData: any = { mode: mode, userID: this.id, user_type: 'customer' }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'customer', current_data: current_data } }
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
                this.getCustomerDetails();
            }
        });

    }

    checkDuplicates(data: any, type: any) {
        let sendData = { mode: 'customer_check_duplicate', value: data, type: type, action: this.mode, id: this.id }
        this.readAnyInline(sendData)
    }

    checkOutcoming(event: any) {
        if (event == 'success') {
            this.attachments_list = []
            this.next_page_reload = 'success'
            this.getCustomerDetails();
        }
    }
    navtab() {
        this.wizardForm.goToStep(2);
    }


    closeNicely() {
        if (this.parent_where == 'newdeal' || this.parent_where == 'userpicker' || this.parent_where == 'cdf') {
            this.selRef.close({ id: this.id, name: this.customer_details.name })
        } else {
            this.selRef.close(this.next_page_reload)
        }
    }

    openSmModal(content: TemplateRef<any>) {
        this.modalService.open(content, { size: 'sm' }).result.then((result) => {
            if (result == 'save') {
                let sendData = { mode: 'add-industry', parent: this.selected_new_industry, name: this.new_industry_name }
                this.updateAny(sendData);

            }
        }).catch((res) => { });
    }
    setNewIndustry(event: any) {
        this.selected_new_industry = event
    }
    setNewIndustryName(event: any) {
        this.new_industry_name = event
    }

    setUploader(type: any) {
        this.default_doc_type = type.slug
    }


    checkName(name: any) {
        let send = { mode: 'check_customer_name', name: name }
        this.read.generalReadAPI(send).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.name_validity = res.validity
                }
            }
        });
    }


    ngOnDestroy() { this.sub.unsubscribe(); }


}
