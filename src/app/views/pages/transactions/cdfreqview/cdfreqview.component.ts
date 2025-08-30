import { Component, OnInit, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { Router } from '@angular/router';
import { ConvertdealComponent } from '../convertdeal/convertdeal.component';


@Component({
    selector: 'app-cdfreqview',
    templateUrl: './cdfreqview.component.html',
    styleUrls: ['./cdfreqview.component.scss']
})
export class CdfreqviewComponent implements OnInit {

    private sub: Subscription = new Subscription();
    id: any = '';
    loader: boolean = false;
    cdf_details: any = {};
    current_tab: any = 'overview'
    next_page_reloader: any = ''
    internal_array: any = []
    external_array: any = []
    total_external_sum: any = 0
    total_internal_sum: any = 0
    gross_commission: any = 0
    cdf_status_details: any = {}

    constructor(
        @Inject(MAT_DIALOG_DATA) public data: any,
        private dialogRef: MatDialogRef<CdfreqviewComponent>,
        public readService: ReadService,
        public generalService: GeneralService,
        private matdialog: MatDialog,
        private router: Router
    ) {


    }

    ngOnInit(): void {


        if (this.data.id && this.data.id != '') {
            this.id = this.data.id;
            this.getCDFDataCall(this.id);
        }

    }



    getCDFDataCall(id: any) {
        this.loader = true;
        let sendData = { id: id, mode: 'view-cdf' }
        this.readService.accessCDFData(sendData).subscribe({
            next: (resc) => {
                if (resc.status == 'success') {
                    this.cdf_details = resc.CDF;
                    this.internal_array = resc.cdf_internal
                    this.external_array = resc.cdf_external

                    this.total_internal_sum = resc.internal_sum
                    this.total_external_sum = resc.external_sum
                    this.gross_commission = resc.gross_commission
                    this.cdf_status_details = this.generalService.checkCDFStatus(this.cdf_details.status);
                }
                this.loader = false;
            }
        });
    }


    manualDismiss() {
        this.dialogRef.close(this.next_page_reloader);
    }

    changeTab(tab: any) {
        this.current_tab = tab
    }

    approveCDF(type: any) {
        const dialogRef = this.matdialog.open(ConvertdealComponent, {
            disableClose: false,
            data: { id: this.id, cdf_data: this.cdf_details, type: type },
            minWidth: '30vw',
            maxWidth: '35vw',
            hasBackdrop: true,
            closeOnNavigation: true,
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
