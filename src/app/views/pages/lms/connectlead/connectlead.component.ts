import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';




@Component({
    selector: 'app-connectlead',
    templateUrl: './connectlead.component.html',
    styleUrls: ['./connectlead.component.scss']
})
export class ConnectleadComponent implements OnInit {

    private sub: Subscription = new Subscription();


    mode: any = 'add';
    dealID: any = ''
    loader: boolean = false
    next_page_reload: any = ''
    connectForm: FormGroup;
    submitLoader: boolean = false;

    leadID: any = null;
    leadchecker: boolean = false

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<ConnectleadComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {



    }

    ngOnInit(): void {

        this.read.checkPermiss('lms_write')
        this.dealID = this.data.dealID
        if (this.data.leadID) {
            this.leadID = this.data.leadID
            this.leadchecker=true
        }

        this.connectForm = this.formBuilder.group({
            leadID: [this.data.leadID, [Validators.required, Validators.minLength(1), Validators.pattern(/^-?(0|[+1-9]\d*)?$/)]],
            comment: [this.data.comment, [Validators.required, Validators.minLength(3), Validators.maxLength(255)]]
        });

    }



    get UF() { return this.connectForm.controls; }

    addSubmit() {

        this.submitLoader = true
        let sendData = {
            dealID: this.dealID,
            mode: 'connect-lead', comment: this.UF?.['comment'].value, leadID: this.UF?.['leadID'].value
        }
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.submitLoader = false;
                if (res.status == 'success') {
                    this.selRef.close('success');
                }
            }
        });
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
