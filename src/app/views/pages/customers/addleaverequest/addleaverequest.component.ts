import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-addleaverequest',
    templateUrl: './addleaverequest.component.html',
    styleUrls: ['./addleaverequest.component.scss']
})
export class AddleaverequestComponent implements OnInit {

    private sub: Subscription = new Subscription();
    validationForm1: FormGroup;

    id: any = ''
    mode: any = '';
    selectedDate: NgbDateStruct;
    loader: boolean = false
    next_page_reload: any = ''
    addLoader: any = false
    userID: any = ''
    request_details: any = {}
    leave_types: any = []
    existing_leave_details: any = {}
    selected_leave: any = {}
    checkLoader: boolean = false;
    manager_data: any = {}
    employee_data: any = {}
    days: any = 0
    history: any = []
    CU: any = {}
    doc_reload: any = ''
    email_data: any = {}
    final_mode: boolean = false

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        public genrealService: GeneralService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AddleaverequestComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any,
    ) {



    }

    ngOnInit(): void {




        this.loadAssets();
        this.userID = this.input_data.userID
        this.mode = this.input_data.mode

        if (this.mode == 'view' && this.input_data.id) {
            this.id = this.input_data.id
            this.getLeaveDetails()
        }

        if (this.mode == 'add') {

            this.validationForm1 = this.formBuilder.group({
                leave_from: ['', [Validators.required]],
                leave_to: ['', [Validators.required]],
                taken_from: ['', [Validators.required]],
                rejoin_date: ['', [Validators.required]],
                reason: ['', [Validators.required]],
                comment: ['', [Validators.required]],
                medical: ['', [Validators.required]],
                leave_type: ['', [Validators.required]],

            });

        }



    }


    checkLeave(event: any) {
        this.checkLoader = true;
        let send = { mode: 'check_leave', leave_type: event.slug, userID: this.userID }
        this.read.generalReadAPI(send).subscribe({
            next: (res) => {
                this.checkLoader = false;
                if (res.status == 'success') {
                    // exisitng leave for the type selected
                    this.existing_leave_details = res.leave_details
                    this.selected_leave = event
                }

            }
        });
    }




    get form1() {
        return this.validationForm1.controls;
    }


    form1Submit() {
        if (this.form1?.['reason'].value != '' && this.form1?.['leave_from'].value != '' && this.form1?.['leave_to'].value != '' && this.form1?.['leave_type'].value != '') {

            let leave_from_ = this.form1?.['leave_from'].value
            let leave_from = this.read.convertDate(leave_from_, 'DD/MM/YYYY', 'DD-MM-YYYY')
            let leave_to_ = this.form1?.['leave_to'].value
            let leave_to = this.read.convertDate(leave_to_, 'DD/MM/YYYY', 'DD-MM-YYYY')

            let content = "I hope this message finds you well. I am writing to formally request a leave of absence from work from <b>" + leave_from + "</b> to <b>" + leave_to + "</b> due to " + this.form1?.['reason'].value + ".<br><br>I understand the importance of planning and ensuring a smooth workflow during my absence.I am committed to ensuring that my responsibilities are well-managed during my absence and that my absence does not negatively impact our team's productivity.<br><br>Please let me know if there are any specific procedures or forms that I need to complete for this leave request. Your guidance and support in this matter are greatly appreciated.I will be available on WhatsApp or via email during this period.";


            this.email_data = {
                content: content,
                leave_from: leave_from,
                leave_to: leave_to,
                leave_type: this.selected_leave.slug,
                comment: this.form1?.['comment'].value,
                reason: this.form1?.['reason'].value,
            }

            this.final_mode = true

        }
    }


    form1SubmitFinal() {


        if (this.form1?.['leave_from'].value != '' && this.form1?.['leave_to'].value != '' && this.form1?.['leave_type'].value != '') {

            this.addLoader = true

            let leave_from_ = this.form1?.['leave_from'].value
            let leave_from = this.read.convertDate(leave_from_, 'DD/MM/YYYY', 'YYYY-MM-DD')

            let leave_to_ = this.form1?.['leave_from'].value
            let leave_to = this.read.convertDate(leave_to_, 'DD/MM/YYYY', 'YYYY-MM-DD')



            let sendData = {
                id: this.id,
                userID: this.userID,
                action: this.mode,
                mode: 'add-leave-request',
                leave_from: leave_from,
                leave_to: leave_to,
                leave_type: this.selected_leave.slug,
                comment: this.form1?.['comment'].value,
                reason: this.form1?.['reason'].value,
            }

            this.read.updateAnyAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.addLoader = false
                    if (res.status == 'success') {
                        this.next_page_reload = 'success'
                        this.closeNicely()
                    }
                }
            });
        }

    }



    getLeaveDetails() {
        this.loader = true
        let sendData = { mode: 'view_leave_details', id: this.id }
        this.read.generalReadAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.loader = false
                    this.request_details = res.leave_details;
                    this.manager_data = res.manager_data;
                    this.employee_data = res.employee_data;
                    this.days = res.days
                    this.history = res.history
                    this.CU = res.CU

                }
            }
        });

    }


    loadAssets() {
        let fields = new Array('leave_types');
        this.read.assetList(fields).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.leave_types = res.data_out.leave_types;
                }
            }
        });
    }

    decideLeave(mode: any) {
        let sendData = { mode: mode, id: this.id };
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.getLeaveDetails()
                }
            }
        });
    }

    checkOutcoming(event: any) {
        console.log(event)
        if (event == 'success') {
            this.doc_reload = this.read.randomID(8)
        }
    }




    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }





    ngOnDestroy() { this.sub.unsubscribe(); }


}
