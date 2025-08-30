import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';




@Component({
    selector: 'app-whatsmissing',
    templateUrl: './whatsmissing.component.html',
    styleUrls: ['./whatsmissing.component.scss']
})
export class WhatsmissingComponent implements OnChanges {

    @Input() type: any;
    @Input() ref: any;

    private sub: Subscription = new Subscription();
    loader: boolean = false
    missing_data: any = {}


    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private mDialog: MatDialog
    ) { }

    ngOnChanges(): void {

        console.log(this.ref)
        if (this.ref) {
            this.readAny();
        }


    }

    readAny() {
        this.loader = true;
        let sendData = { mode: 'whatsmissing', ref: this.ref, type: this.type };
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                console.log(res)

                if (res.status == 'success') {
                    this.missing_data = res.list                    
                }
                this.loader = false;
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
