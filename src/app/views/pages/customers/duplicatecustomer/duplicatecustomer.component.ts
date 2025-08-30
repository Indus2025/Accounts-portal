import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';

@Component({
    selector: 'app-duplicatecustomer',
    templateUrl: './duplicatecustomer.component.html',
    styleUrls: ['./duplicatecustomer.component.scss']
})
export class DuplicatecustomerComponent implements OnInit {


    
    existing_customer: any = []




    constructor(public read: ReadService) { }

    ngOnInit(): void {
    }



  

    readAnything(sendData: any) {
        let send = sendData;
        this.read.generalReadAPI(send)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.existing_customer = res.duplicates
                    }
                }
            });
    }



}
