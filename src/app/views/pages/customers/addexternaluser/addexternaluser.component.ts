import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { WizardComponent as BaseWizardComponent } from 'angular-archwizard';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { NewbankComponent } from '../newbank/newbank.component';
import { GeneralService } from 'src/app/_services/general.service';


@Component({
    selector: 'app-addexternaluser',
    templateUrl: './addexternaluser.component.html',
    styleUrls: ['./addexternaluser.component.scss']
})
export class AddexternaluserComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    @ViewChild('wizardForm') wizardForm: BaseWizardComponent;

    id: any = ''
    mode: any = 'add';

    attachments_list: any = []
    loader: boolean = false
    dstep: number = 0
    country_array: any = []
    user_details: any = {}
    next_page_reload: any = ''

    rank: any = ''
    from: any = 'list'
    user_type: any = 'agent'
    id_number_is: any = ''
    bank_accounts: any = []
    errorObject: any = { type: '', message: '', status: false }
    dob: any = ''
    addLoader: any = false

    constructor(
        private formBuilder: FormBuilder,
        private router: Router,
        public read: ReadService,
        public generalService: GeneralService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddexternaluserComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any,
    ) {



    }

    ngOnInit(): void {


        this.read.checkPermiss('employee_write')
        console.log(this.input_data)
        if (this.input_data.user_type) {
            this.user_type = this.input_data.user_type
            console.log(this.user_type)
        }

        this.from = this.input_data.from
        if (this.input_data.id) {
            this.id = this.input_data.id
            if (this.input_data.step) {
                this.dstep = this.input_data.step
            }
            this.mode = 'edit';
            this.getUserDetails()
        }
        this.country_array = this.generalService.getCountryListJSON()

        this.validationForm1 = this.formBuilder.group({
            name: ['', [Validators.required]],
            type: [this.user_type, [Validators.required]],
            nationality: ['AE'],
            address: [''],
            brn: [''],
            company: [''],
            gender: ['', [Validators.required]],
            dob: [],
            phone: [''],
            email: []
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
            if (this.form1?.['name'].value != '' && this.form1?.['phone'].value != '') {


                let date = this.form1?.['dob'].value
                let date_ = ''
                if (this.form1?.['dob'].value) {
                    date_ = this.read.convertDate(date, 'DD/MM/YYYY', 'YYYY-MM-DD')
                }

                let sendData = {
                    action: this.mode,
                    id: this.id,
                    mode: 'add_external_user',
                    name: this.form1?.['name'].value,
                    type: this.form1?.['type'].value,
                    gender: this.form1?.['gender'].value,
                    nationality: this.form1?.['nationality'].value,
                    dob: date_,
                    address: this.form1?.['address'].value,
                    phone: this.form1?.['phone'].value,
                    email: this.form1?.['email'].value,
                    company: this.form1?.['company'].value,
                    brn: this.form1?.['brn'].value
                }
                this.read.updateAnyAPI(sendData).subscribe({
                    complete: () => { },
                    next: (res) => {
                        if (res.status == 'success') {
                            this.next_page_reload = 'success'
                            this.next_page_reload = 'success'
                            if (this.mode == 'add') {
                                if (res.id) {
                                    this.id = res.id
                                    this.mode = 'edit';
                                    this.getUserDetails()

                                    if (this.from != 'list') {
                                        this.wizardForm.goToNextStep();
                                    } else {
                                        this.selRef.close({ id: res.id })
                                    }
                                }
                            } else { this.getUserDetails(); }
                            this.wizardForm.goToNextStep();
                        } else {
                            this.errorObject = { status: true, value: res.message }
                        }
                    }
                });
            } else { this.errorObject = { status: true, value: 'Incomplete form. Please enter all mandatory fields' } }
        } else { if (this.mode == 'edit') { this.wizardForm.goToNextStep(); } }

    }



    getUserDetails() {

        let sendData = { mode: 'view_external_user', id: this.id }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {

                    this.user_details = res.user_data;
                    this.attachments_list = res.attachments_list;

                    this.rank = this.user_details.rank
                    this.bank_accounts = res.bank_accounts


                    let date = ''
                    if (this.mode == 'edit' && this.user_details.date_of_birth != '' && this.user_details.date_of_birth != null) {
                        date = this.read.convertDate(this.user_details.date_of_birth, 'YYYY-MM-DD', 'DD/MM/YYYY')
                    }



                    this.validationForm1 = this.formBuilder.group({
                        name: [this.user_details.name, [Validators.required]],
                        dob: [date],
                        type: [this.user_details.type, [Validators.required]],
                        nationality: [this.user_details.country],
                        address: [this.user_details.address],
                        gender: [this.user_details.gender],
                        job: [this.user_details.job],
                        brn: [this.user_details.brn],
                        company: [this.user_details.company],
                        email: [this.user_details.email],
                        phone: [this.user_details.phone]
                    });


                }

            }
        });


    }


    addBank(mode: any, id: any) {
        this.addLoader = true
        let sendData: any = { mode: mode, userID: this.id, user_type: 'external_user' }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'external_user' } }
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
            this.addLoader = false
            if (result == 'success') {
                this.next_page_reload = 'success'
                this.getUserDetails();
            }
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
