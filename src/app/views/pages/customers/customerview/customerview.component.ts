import { Component, OnInit, Inject, ViewChild, ElementRef } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef, MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { NewbankComponent } from '../newbank/newbank.component';
import { NewcustomerComponent } from '../newcustomer/newcustomer.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-customerview',
    templateUrl: './customerview.component.html',
    styleUrls: ['./customerview.component.scss']
})
export class CustomerviewComponent implements OnInit {

    @ViewChild('fileInput', { static: false }) fileInput: ElementRef;
    @ViewChild('fileInput2', { static: false }) fileInput2: ElementRef;
    private sub: Subscription = new Subscription();
    id: any = '';
    loader: boolean = false;
    customer_details: any = {};
    doc_list: any = [];
    nationality_data: any = {}
    risk_score: any = { color: '', title: '' };
    next_page_reloader: any = ''
    deal_list: any = []
    deal_counts: any = { first_party_count: 0, first_party_sum: 0, second_party_count: 0, second_party_sum: 0, }
    bank: any = []

    fp_count: any = 0
    fp_sum: any = 0
    sp_count: any = 0
    sp_sum: any = 0
    alerts_array: any = []
    expired_docs: any = []
    current_tab: any = ''
    public cloudStorageChartOptions: any = {};
    total_alerts: any = 0
    screening_report: any = []
    invoices: any = []
    birth_place_data: any = {}
    fund_source_risk: any = 0
    work_location_data: any = {}
    screening_risk: any = {}
    current_resident_data: any = {}
    compliance_tab: any = 'KYC'
    kyc_reload: any = 12;
    selectedFile: File;
    upLoader: boolean = false
    doc_type: any = {}
    param_loop: any = []
    screening_score: any = 0
    parameter_mode: boolean = false
    created_by_data: any = {}
    modified_by_data: any = {}
    ref_list: any = []

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<CustomerviewComponent>,
        public readService: ReadService,
        public generalService: GeneralService,
        private matDialog: MatDialog,
        private router: Router
    ) { }

    ngOnInit(): void {


        this.readService.checkPermiss('customer_read')
        this.id = this.data.id;

        this.current_tab = this.data.tab
        if (this.data.id && this.data.id != '') {
            this.getCustomerView(this.id, '');
        }


    }



    getCustomerView(id: any, reload: any) {
        if (reload != 'silent') {
            this.loader = true;
        }
        this.readService.ModalcustomerDetailsAPI(id).subscribe({
            next: (resc) => {
                if (resc.status == 'success') {
                    this.customer_details = resc.data;
                    this.fund_source_risk = resc.fund_source_risk
                    this.screening_risk = resc.screening_risk
                    this.nationality_data = resc.nationality_data;
                    this.birth_place_data = resc.birth_place_data;
                    this.work_location_data = resc.work_location_data;
                    this.current_resident_data = resc.current_resident_data
                    this.param_loop = resc.parameters_done
                    this.screening_score = resc.screening_score

                    this.created_by_data = resc.created_by_data
                    this.modified_by_data = resc.modified_by_data


                    this.doc_list = resc.docs;
                    this.ref_list = resc.ref_list;
                    this.deal_list = resc.deals;
                    this.bank = resc.bank;

                    this.screening_report = this.doc_list.filter((location: { doc_type: string; }) => {
                        return location.doc_type.toLowerCase().indexOf('screening_report') > -1;
                    });

                    this.invoices = resc.invoices


                    this.deal_counts = resc.deal_count;
                    this.fp_count = this.deal_counts.first_party_count;
                    this.fp_sum = this.deal_counts.first_party_sum;
                    this.sp_count = this.deal_counts.second_party_count;
                    this.sp_sum = this.deal_counts.second_party_sum;

                    this.alerts_array = resc.alerts_array
                    this.expired_docs = resc.expired_docs

                    this.total_alerts = parseInt(this.alerts_array.length) + parseInt(this.expired_docs.length)

                    this.risk_score = resc.percentage_risk
                    console.log(this.risk_score)

                    this.cloudStorageChartOptions = this.getCloudStorageChartOptions();

                }
                this.loader = false;
            }
        });
    }


    openEditCustomer(step: any, defualt_type: any) {
        let sendData = { id: this.id, from: 'list', step: step, default_type: defualt_type }

        const dialogRef = this.matDialog.open(NewcustomerComponent, {
            disableClose: true,
            data: sendData,
            width: '65vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.next_page_reloader = 'success'
                this.kyc_reload = this.readService.randomID(5);
                this.getCustomerView(this.id, 'silent');

            }
        });
    }

    manualDismiss() {
        this.dialogRef.close(this.next_page_reloader);
    }


    changeTab(tab: any) {
        this.current_tab = tab
    }



    getCloudStorageChartOptions() {
        return {
            series: [this.risk_score],
            chart: {
                height: 300,
                type: "radialBar",
                background: '#f0f0f0',
            },
            colors: [this.generalService.checkScoreAMLcode(this.risk_score)],
            plotOptions: {
                radialBar: {
                    hollow: {
                        margin: 15,
                        size: '75'
                    },
                    track: {
                        show: true,
                        background: '#ccc',
                        strokeWidth: '100%',
                        opacity: 1,
                        margin: 5,
                    },
                    dataLabels: {
                        showOn: "always",
                        name: {
                            offsetY: -11,
                            show: true,
                            color: '#999',
                            fontSize: "13px"
                        },
                        value: {
                            color: '#000',
                            fontSize: "40px",
                            show: true
                        }
                    }
                }
            },
            fill: {
                opacity: 1
            },
            stroke: {
                lineCap: "round",
            },
            labels: ["Overall Risk Score"]
        }
    };



    newBank(mode: any, id: any, current_data: any) {

        let sendData: any = { mode: mode, userID: this.id, user_type: 'customer', current_data: current_data }
        if (mode == 'edit') { sendData = { mode: mode, id: id, userID: this.id, user_type: 'customer', current_data: current_data } }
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
                this.getCustomerView(this.id, 'silent')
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
                    this.getCustomerView(this.id, 'silent');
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
            this.getCustomerView(this.id, 'silent')

        }
    }


    onFileSelected2(doc: any) {
        this.fileInput2.nativeElement.click();
        this.doc_type = doc
    }

    onFileSelected(doc: any) {
        this.fileInput.nativeElement.click();
        this.doc_type = doc
    }

    openFileUpload(event: any) {
        this.selectedFile = event.target.files[0];

        const formData = new FormData();
        formData.append('file', this.selectedFile);
        formData.append('APIKEY', this.readService.APIKEY);
        formData.append('id_type', this.doc_type.type);
        formData.append('for', 'customer');
        formData.append('refID', this.id);
        formData.append('title', this.doc_type.title);


        this.readService.uploadManual(formData).subscribe({
            complete: () => { },
            next: (res) => {

                if (res.status == 'success') {
                    this.current_tab = 'docs'
                    this.getCustomerView(this.id, 'silent');
                }
            }
        });


    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
