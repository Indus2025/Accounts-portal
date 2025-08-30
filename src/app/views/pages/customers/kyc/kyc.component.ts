import { Component, Input, OnChanges } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';

@Component({
    selector: 'app-kyc',
    templateUrl: './kyc.component.html',
    styleUrls: ['./kyc.component.scss']
})
export class KycComponent implements OnChanges {


    @Input() customerID: any;
    @Input() reload: any;

    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = '';
    kyc_data: any = {}
    cob: any = {}
    cor: any = {}
    passport_details: any = {}
    nationalID_details: any = {}
    sign: any = {}

    constructor(
        public read: ReadService,
        public route: ActivatedRoute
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
                    this.cob = res.cob
                    this.cor = res.cor
                    this.passport_details = res.passport_details
                    this.nationalID_details = res.nationalID_details
                    //   customer signature
                    this.sign = res.sign

                }
                this.loader = false;
            }
        });
    }

    draftEmail() {

        alert('check me out 116')

    }

    downloadKYC() {
        let URL = this.read.getURLs().base_url + 'plugins/pdf/try/kyc.php?id=' + this.customerID
        window.open(URL, 'New Window', 'width=1000,height=1000,status=no,menubar=no')
    }

    ngOnDestroy() { this.sub.unsubscribe(); }

}
