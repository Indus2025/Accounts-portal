import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';

@Component({
    selector: 'app-branchreport',
    templateUrl: './branchreport.component.html',
    styleUrls: ['./branchreport.component.scss']
})
export class BranchreportComponent implements OnInit {

    constructor(public read:ReadService) { }

    ngOnInit(): void {

        this.read.checkPermiss('report')
    }

}
