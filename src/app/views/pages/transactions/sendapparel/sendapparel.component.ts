import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';



@Component({
    selector: 'app-sendapparel',
    templateUrl: './sendapparel.component.html',
    styleUrls: ['./sendapparel.component.scss']
})
export class SendapparelComponent implements OnInit {


    private sub: Subscription = new Subscription();
    loader: boolean = false
    sendLoader: boolean = false
    next_page_reload: any = ''
    CU: any = {}
    id: any = ''
    profile_name: any = ''
    profile_email: any = ''
    fulldata: any = {}
    user_data: any = {}
    approved_data: any = {}
    verified_data: any = {}

    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<SendapparelComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any

    ) { }

    ngOnInit(): void {


        this.id = this.input_data.id
        this.fulldata = this.input_data.fulldata
        this.user_data = this.input_data.user_data
        this.approved_data = this.input_data.approved_data
        this.verified_data = this.input_data.verified_data
        console.log(this.verified_data)


    }


    setName(value: any) {
        if (value.length >= 3) {
            this.profile_name = value
        } else {
            this.profile_name = ''
        }
    }
    setEmail(value: any) {
        let ff = this.read.validateEmail(value)
        if (ff) {
            this.profile_email = value
        } else {
            this.profile_email = ''
        }
    }



    sendToApparel() {
        this.sendLoader = true
        let sendData = { mode: 'send-cheque-request-apparel', name: this.profile_name, email: this.profile_email, id: this.id }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.sendLoader = false
                console.log(res.status)
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.manualDismiss()
                }
            }
        });

    }


    manualDismiss() {
        this.selRef.close(this.next_page_reload);
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
