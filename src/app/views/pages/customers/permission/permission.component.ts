import { Component, OnInit, Inject, ViewChild } from '@angular/core';
import { FormControl, FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Observable, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';

@Component({
    selector: 'app-permission',
    templateUrl: './permission.component.html',
    styleUrls: ['./permission.component.scss']
})
export class PermissionComponent implements OnInit {


    private sub: Subscription = new Subscription();
    permissionForm: FormGroup;
    next_page_reload: any = ''
    loader: boolean = false
    addLoader: boolean = false
    id: any = ''
    existing: any = {}

    constructor(

        private formBuilder: FormBuilder,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<PermissionComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any,

    ) { }

    ngOnInit(): void {

        this.id = this.data.userID
        if (this.data.existing) {
            this.existing = this.data.existing
        }

        this.permissionForm = this.formBuilder.group({
            transaction_read: [this.existing.transaction_read],
            transaction_write: [this.existing.transaction_write],
            invoice_read: [this.existing.invoice_read],
            invoice_write: [this.existing.invoice_write],
            voucher_read: [this.existing.voucher_read],
            voucher_write: [this.existing.voucher_write],
            customer_read: [this.existing.customer_read],
            customer_write: [this.existing.customer_write],
            employee_read: [this.existing.employee_read],
            employee_write: [this.existing.employee_write],
            task_read: [this.existing.task_read],
            task_write: [this.existing.task_write],
            attendance_read: [this.existing.attendance_read],
            attendance_write: [this.existing.attendance_write],
            file_read: [this.existing.file_read],
            file_write: [this.existing.file_write],
            lms_read: [this.existing.lms_read],
            lms_write: [this.existing.lms_write],
            request_read: [this.existing.request_read],
            request_write: [this.existing.request_write],
            report: [this.existing.report],
            settings: [this.existing.settings]
        });


    }



    get form1() {
        return this.permissionForm.controls;
    }

    permissionSubmit() {


        if (this.permissionForm.dirty) {

            this.addLoader = true

            let sendData = {
                id: this.id,
                mode: 'modify_permission',
                transaction: { read: this.form1?.['transaction_read'].value, write: this.form1?.['transaction_write'].value },
                invoice: { read: this.form1?.['invoice_read'].value, write: this.form1?.['invoice_write'].value },
                voucher: { read: this.form1?.['voucher_read'].value, write: this.form1?.['voucher_write'].value },
                customer: { read: this.form1?.['customer_read'].value, write: this.form1?.['customer_write'].value },
                employee: { read: this.form1?.['employee_read'].value, write: this.form1?.['employee_write'].value },
                task: { read: this.form1?.['task_read'].value, write: this.form1?.['task_write'].value },
                attendance: { read: this.form1?.['attendance_read'].value, write: this.form1?.['attendance_write'].value },
                file: { read: this.form1?.['file_read'].value, write: this.form1?.['file_write'].value },
                lms: { read: this.form1?.['lms_read'].value, write: this.form1?.['lms_write'].value },
                request: { read: this.form1?.['request_read'].value, write: this.form1?.['request_write'].value },
                report: { read: this.form1?.['report'].value },
                settings: { read: this.form1?.['settings'].value }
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

    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }



    ngOnDestroy() { this.sub.unsubscribe(); }



}
