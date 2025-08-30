import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../_services/read.service';

@Component({
    selector: 'app-lms',
    templateUrl: './lms.component.html',
    styleUrls: ['./lms.component.scss']
})
export class LmsComponent implements OnInit {

    constructor( public read:ReadService ) {

        this.read.checkPermiss('lms_read')


    }

    ngOnInit(): void {
    }

}
