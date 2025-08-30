import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';




@Component({
    selector: 'app-transfer',
    templateUrl: './transfer.component.html',
    styleUrls: ['./transfer.component.scss']
})
export class TransferComponent implements OnInit {

    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = ''
    taskID: any = ''
    current_data: any = {}
    selected_user: any = null
    comment: any = ''
    emp_list: any = []

    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        public route: ActivatedRoute,
        private selRef: MatDialogRef<TransferComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

    }

    ngOnInit(): void {


        if (this.data.current_data) {
            this.current_data = this.data.current_data
            this.taskID = this.current_data.id
        }
        this.getAssetData()

    }

    getAssetData() {
        let fields = new Array('employees');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.emp_list = res.data_out.employees;
                    }
                }
            });
    }


    setUser(user: any) {
        this.selected_user = user.userID
        console.log(this.selected_user)
    }


    submitSave() {
        this.loader = false
        let sendData = { mode: 'transfer_task', id: this.taskID, comment: this.comment, user: this.selected_user }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.closeNicely()
                }
            }
        });
    }




    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }



    ngOnDestroy() { this.sub.unsubscribe(); }


}
