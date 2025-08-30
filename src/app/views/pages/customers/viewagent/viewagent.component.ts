import { Component, OnInit, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef, MatDialog } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NewbankComponent } from '../newbank/newbank.component';
import { AddinternaluserComponent } from '../addinternaluser/addinternaluser.component';
import { SetdpComponent } from '../setdp/setdp.component';
import { PermissionComponent } from '../permission/permission.component';
import { PostexpenseComponent } from '../postexpense/postexpense.component';


@Component({
    selector: 'app-viewagent',
    templateUrl: './viewagent.component.html',
    styleUrls: ['./viewagent.component.scss']
})
export class ViewagentComponent implements OnInit {

    private sub: Subscription = new Subscription();
    id: any = '';
    loader: boolean = false;
    agent_details: any = {};
    doc_list: any = [];
    nationality_data: any = {}
    next_page_reloader: any = ''
    deal_list: any = []
    deal_counts: any = { first_party_count: 0, first_party_sum: 0, second_party_count: 0, second_party_sum: 0, }
    bank: any = []
    rank: any = ''

    alerts_array: any = []
    expired_docs: any = []
    expenses: any = []
    current_tab: any = 'overview'
    total_alerts: any = 0
    leave_array: any = []
    permission: any = {}
    total_expenses: any = 0
    created_by_data: any = {}
    modified_by_data: any = {}

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<ViewagentComponent>,
        public readService: ReadService,
        private matDialog: MatDialog,
        private router: Router,
        public route: ActivatedRoute
    ) { }

    ngOnInit(): void {

        this.id = this.data.id;
        this.permission = this.data.permission
        this.current_tab = this.data.tab
        this.rank = this.data.rank
        if (this.data.id && this.data.id != '') {
            this.getAgentView(this.id, '');
        }


    }


    getAgentView(id: any, loud: any) {
        if (loud != 'silent') {
            this.loader = true;
        }
        let send = { id: id, mode: this.rank }
        this.readService.getInternalUserData(send).subscribe({
            next: (resc) => {
                if (resc.status == 'success') {
                    this.agent_details = resc.data;
                    this.nationality_data = resc.nationality_data;
                    this.doc_list = resc.docs;
                    this.deal_list = resc.deals;
                    this.bank = resc.bank;
                    this.leave_array = resc.leave_array
                    this.permission = resc.permission
                    this.alerts_array = resc.alerts_array
                    this.expired_docs = resc.expired_docs
                    this.expenses = resc.expenses
                    this.total_expenses = resc.total_expenses
                    this.total_alerts = parseInt(this.alerts_array.length) + parseInt(this.expired_docs.length)
                    this.created_by_data = resc.created_by_data
                    this.modified_by_data = resc.modified_by_data

                }
                this.loader = false;
            }
        });
    }


    openEditUser(step: any, defualt_type: any) {
        let sendData = { id: this.id, from: 'view', step: step, default_type: defualt_type }

        const dialogRef = this.matDialog.open(AddinternaluserComponent, {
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
                this.getAgentView(this.id, '');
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

        let sendData: any = { mode: mode, userID: this.id, user_type: 'internal_user', current_data: current_data }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'internal_user', current_data: current_data } }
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
                this.getAgentView(this.id, 'silent')
                this.next_page_reloader = 'success'
            }
        });

    }

    setDp() {
        let sendData: any = { id: this.id, type: 'internal_user' }
        const dialogRef = this.matDialog.open(SetdpComponent, {
            disableClose: true,
            data: sendData,
            minWidth: '50vh',
            maxWidth: '650px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events.subscribe(() => {
            dialogRef.close();
        });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.getAgentView(this.id, 'silent')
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
                    this.getAgentView(this.id, '');
                    this.readService.alertMe('Done', 'Agent data updated succesfully!', 'success')
                    this.next_page_reloader = 'success'
                } else {
                    this.readService.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                }
            }
        });
    }

    checkOutcoming(outcome: any) {
        if (outcome == 'success') {
            this.getAgentView(this.id, '')
        }
    }


    modifyPermission() {

        let sendData: any = { userID: this.id, existing: this.permission }
        const dialogRef = this.matDialog.open(PermissionComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getAgentView(this.id, 'silent')
                this.next_page_reloader = 'success'
            }
        });

    }

    postExpense(data: any) {
        let action = 'add'
        if (data.id) { action = 'edit' }
        let sendData: any = { userID: this.agent_details.userID, action: action, current_data: data }
        const dialogRef = this.matDialog.open(PostexpenseComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.getAgentView(this.id, 'silent')
                this.next_page_reloader = 'success'
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
