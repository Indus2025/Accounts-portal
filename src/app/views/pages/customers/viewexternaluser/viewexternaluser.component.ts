import { Component, OnInit, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef, MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { AddexternaluserComponent } from '../addexternaluser/addexternaluser.component';
import { NewbankComponent } from '../newbank/newbank.component';
import { NewcustomerComponent } from '../newcustomer/newcustomer.component';


@Component({
    selector: 'app-viewexternaluser',
    templateUrl: './viewexternaluser.component.html',
    styleUrls: ['./viewexternaluser.component.scss']
})
export class ViewexternaluserComponent implements OnInit {

    private sub: Subscription = new Subscription();
    id: any = '';
    loader: boolean = false;
    user_details: any = {};
    doc_list: any = [];
    next_page_reloader: any = ''
    deal_list: any = []
    bank: any = []
    current_tab: any = ''
    alerts_array: any = []
    expired_docs: any = []
    total_alerts: any = 0

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<ViewexternaluserComponent>,
        public readService: ReadService,
        private matDialog: MatDialog,
        private router: Router
    ) { }

    ngOnInit(): void {

        this.id = this.data.id;
        this.current_tab = this.data.tab
        if (this.data.id && this.data.id != '') {
            this.getUserView(this.id);
        }


    }



    getUserView(id: any, reload?: any) {
        if (reload = !'silent') {
            this.loader = true;
        }
        let send = { mode: 'view_external_user', id: id }
        this.readService.generalReadAPI(send).subscribe({
            next: (resc) => {
                if (resc.status == 'success') {
                    this.user_details = resc.user_data;
                    this.doc_list = resc.attachments_list;
                    this.deal_list = resc.deals;
                    this.bank = resc.bank_accounts;
                    this.total_alerts = this.alerts_array.length
                }
                this.loader = false;
            }
        });
    }


    openEditUser(step: any, defualt_type: any) {
        let sendData = { id: this.id, from: 'list', step: step, default_type: defualt_type }

        const dialogRef = this.matDialog.open(AddexternaluserComponent, {
            disableClose: true,
            data: sendData,
            width: '65vw',
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.next_page_reloader = 'success'
                this.checkOutcoming('success')
                this.getUserView(this.id, 'silent');
            }
        });
    }

    manualDismiss() {
        this.dialogRef.close(this.next_page_reloader);
    }


    changeTab(tab: any) {
        this.current_tab = tab
    }




    newBank(mode: any, id: any, current_data: any) {

        let sendData: any = { mode: mode, userID: this.id, user_type: 'external_user', current_data: current_data }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'external_user', current_data: current_data } }
        const dialogRef = this.matDialog.open(NewbankComponent, {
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
                this.getUserView(this.id, 'silent')
                this.next_page_reloader = 'success'
            }
        });

    }


    updateAny(data: any) {
        let sendData = data
        this.readService.updateAnyAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.getUserView(this.id, 'silent');
                    this.readService.alertMe('Done', 'Customer data updated succesfully!', 'success')
                    this.next_page_reloader = 'success'
                } else {
                    this.readService.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                }
            }
        });
    }

    checkOutcoming(outcome: any) {
        if (outcome == 'success') {
            this.doc_list = []
            this.getUserView(this.id, 'silent')

        }
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
