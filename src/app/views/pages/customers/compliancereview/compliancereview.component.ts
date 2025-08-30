import { Component, OnInit, Input, Output, EventEmitter, OnChanges } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-compliancereview',
    templateUrl: './compliancereview.component.html',
    styleUrls: ['./compliancereview.component.scss']
})
export class CompliancereviewComponent implements OnChanges {


    @Input() customerID: any;
    @Input() reload: any;
    @Input() risk_score: any;

    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = '';
    kyc_data: any = {}
    cob: any = {}
    cor: any = {}
    passport_details: any = {}
    nationalID_details: any = {}
    screening_details: any = {}
    other_details: any = 'N/A'
    comp_date: any = ''

    constructor(
        public read: ReadService,
        public generalService: GeneralService,
        private router: Router,
        public route: ActivatedRoute,
        private mDialog: MatDialog
    ) { }

    ngOnChanges(): void {
        this.readAny();
    }


    readAny() {
        this.loader = true;
        let sendData = { mode: 'kyc', id: this.customerID };
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.kyc_data = res.kyc_data
                    if (this.kyc_data.designation) {
                        this.other_details = this.kyc_data.designation
                    }
                    if (this.kyc_data.current_employer) {
                        this.other_details = this.other_details + ' @ ' + this.kyc_data.current_employer
                    }
                    this.cob = res.cob
                    this.cor = res.cor
                    this.passport_details = res.passport_details

                    if (this.passport_details) {
                        this.comp_date = this.passport_details.created_date
                    }
                    this.nationalID_details = res.nationalID_details
                    if (res.screening_details) {
                        this.screening_details = res.screening_details
                    }

                }
                this.loader = false;
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
