import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { SendapparelComponent } from '../sendapparel/sendapparel.component';
import { GeneralService } from '../../../../_services/general.service';



@Component({
    selector: 'app-viewcheque',
    templateUrl: './viewcheque.component.html',
    styleUrls: ['./viewcheque.component.scss']
})
export class ViewchequeComponent implements OnInit {


    private sub: Subscription = new Subscription();
    loader: boolean = false

    CU: any = {}
    id: any = ''
    doc_reloader: any = ''
    next_page_reload: any = ''
    current_tab: any = 'overview'
    input_data: any = {}
    user_data: any = {}
    verified_data: any = {}
    approved_data: any = {}
    status_order: any = 0
    verifyLoader: boolean = false
    cheque_list: any = []
    submitloader: boolean = false

    constructor(
        private router: Router,
        public read: ReadService,
        public mdialog: MatDialog,
        public generalService: GeneralService,
        private selRef: MatDialogRef<ViewchequeComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data_: any

    ) { }

    ngOnInit(): void {

        this.getChequeData()
    }



    getChequeData() {
        this.loader = true
        let sendData = { mode: 'cheque_request_data', id: this.input_data_.id }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                this.loader = false
                this.CU = res.CU
                this.input_data = res.data
                this.user_data = res.user_data
                this.verified_data = res.verified_data
                this.status_order = this.generalService.chequeRequestStatus(this.input_data.request_status).order
                this.approved_data = res.approved_data
                this.cheque_list = res.list_cheque
                if (this.cheque_list.length == 0) {
                    this.next_page_reload = 'success';
                    this.manualDismiss()
                }
            }
        });

    }

    verifyNow() {
        this.verifyLoader = true
        let sendData = { mode: 'verify-cheque-request', id: this.input_data_.id }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.verifyLoader = false
                if (res.status == 'success') {
                    this.getChequeData()
                    this.next_page_reload = 'success'

                }
            }
        });
    }


    sendToApparel() {
        const dialogRef = this.mdialog.open(SendapparelComponent, {
            disableClose: true,
            data: { id: this.input_data.id, fulldata: this.input_data, user_data: this.user_data, verified_data: this.verified_data },
            maxWidth: '600px',
            minWidth: '600px',
            minHeight: '55vh',
            closeOnNavigation: true,
            panelClass: 'side-dialog',
            position: { right: 0 + 'px', bottom: 0 + 'px' },
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
            }
        });

    }


    docCheck(event: any) {
        if (event == 'success') {
            this.doc_reloader = Date.now()
        }
    }

    changeTab(tab: any) {
        this.current_tab = tab
    }

    deleteCheque(id: any) {
        this.submitloader = true
        let sendData = { mode: 'delete-cheque-each', id: id }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.verifyLoader = false
                if (res.status == 'success') {
                    this.getChequeData()
                    this.next_page_reload = 'success'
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
