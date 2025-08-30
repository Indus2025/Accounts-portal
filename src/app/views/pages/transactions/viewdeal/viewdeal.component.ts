import { Component, OnInit, Inject, ElementRef, ViewChild } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { InvoiceviewComponent } from '../invoiceview/invoiceview.component';
import { Router } from '@angular/router';
import { SalesagrComponent } from '../salesagr/salesagr.component';


@Component({
    selector: 'app-viewdeal',
    templateUrl: './viewdeal.component.html',
    styleUrls: ['./viewdeal.component.scss']
})
export class ViewdealComponent implements OnInit {

    @ViewChild('fileInput', { static: false }) fileInput: ElementRef;
    private sub: Subscription = new Subscription();
    id: any = '';
    loader: boolean = false;
    deal_details: any = {};
    next_page_reloader: any = ''
    alerts_array: any = []
    expired_docs: any = []
    current_tab: any = 'overview'
    total_alerts: any = 0
    default_doc_type: any = ''
    first_party: any = {}
    second_party: any = {}
    doc_reload: any = ''
    missing_docs: any = []
    finance_change: any = ''
    attach_count: any = 0
    CU: any = {}
    selectedFile: File;
    upLoader: boolean = false
    joint_party_1: any = []
    joint_party_2: any = []
    show_party_1: boolean = false
    show_party_2: boolean = false
    param_list: any = []
    parameter_mode: boolean = true
    total_parameter_score: any = 0
    alertcount: any = 0
    developer_data: any = {}
    community_data: any = {}
    invoice_list: any = []
    show_par_sub: any = null

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<ViewdealComponent>,
        public readService: ReadService,
        public genService: GeneralService,
        private matDialog: MatDialog,
        private router: Router,
    ) {



    }

    ngOnInit(): void {

        this.id = this.data.id;
        if (this.data.tab) { this.current_tab = this.data.tab }
        if (this.data.id && this.data.id != '') {
            this.getDealView(this.id, '');
        }
    }


    getDealView(id: any, reload: any) {
        this.loader = true;
        let sendData = { id: id }
        this.readService.viewDealApimodal(sendData).subscribe({
            complete: () => { },
            next: (res) => {

                if (res.status == 'success') {

                    this.deal_details = res.data;

                    this.first_party = res.first_party
                    this.second_party = res.second_party
                    this.attach_count = res.attachment_count
                    this.missing_docs = res.missing_docs
                    this.joint_party_1 = res.joint_party_1
                    this.joint_party_2 = res.joint_party_2
                    this.param_list = res.param_list
                    this.total_parameter_score = res.total_parameter_score
                    this.CU = res.CU
                    if (res.invoice_list) {
                        this.invoice_list = res.invoice_list
                    }
                    this.community_data = res.community
                    this.developer_data = res.developer

                    this.alertcount = 0
                    this.missing_docs.forEach((element: any) => {
                        this.checkCount(element)
                    });

                }
                this.loader = false
            }
        });
    }

    checkCount(alert_item: any) {
        let b = false
        if (alert_item.type == this.deal_details.category && alert_item.type != '') {
            this.alertcount = this.alertcount + 1
            b = true
        }
        return b
    }

    closeNicely() {
        this.dialogRef.close(this.next_page_reloader);
    }

    changeTab(tab: any) {
        this.current_tab = tab
    }

    checkOutcoming(outcome: any) {
        if (outcome == 'success') {
            this.doc_reload = Date.now()
            this.getDealView(this.id, 'silent')
        }
    }

    checkFinanceEmite(event: any) {
        if (event == 'success') {
            this.finance_change = Date.now()
        }
    }

    onFileSelected() {
        if (this.CU.type == 'AD' || this.CU.type == 'AC') {
            this.fileInput.nativeElement.click();
        }
    }

    openFileUpload(event: any, doc: any) {
        if (this.CU.type == 'AD' || this.CU.type == 'AC') {
            this.selectedFile = event.target.files[0];
            const formData = new FormData();
            formData.append('file', this.selectedFile);
            formData.append('APIKEY', this.readService.APIKEY);
            formData.append('id_type', doc.slug);
            formData.append('for', 'deal');
            formData.append('refID', this.id);
            formData.append('title', doc.title);
            this.readService.uploadManual(formData).subscribe({
                complete: () => { },
                next: (res) => {
                    if (res.status == 'success') {
                        this.getDealView(this.id, 'silent');
                        this.doc_reload = Date.now()
                    }
                }
            });
        }
    }

    viewInvoice(id: any) {
        let sendData = {
            invoiceID: id
        }
        const dialogRef = this.matDialog.open(InvoiceviewComponent, {
            disableClose: true,
            data: sendData,
            width: '30vw',
            hasBackdrop: false,
            position: { right: 0 + 'px', top: 0 + 'px' },
            panelClass: 'big-modal'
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

    agree() {
        let sendData = {
            deal_details: this.deal_details, fp: this.first_party,
            sp: this.second_party
        }
        const dialogRef = this.matDialog.open(SalesagrComponent, {
            disableClose: true,
            data: sendData,
            width: '50vw',
            hasBackdrop: false,
            position: { right: 5 + 'px', top: 0 + 'px' },
            panelClass: 'big-modal'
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



    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
