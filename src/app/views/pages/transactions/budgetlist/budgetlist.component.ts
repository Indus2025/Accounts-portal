import { Component, ElementRef, ViewChild, OnInit } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import * as jsPDF from 'jspdf';



@Component({
    selector: 'app-budgetlist',
    templateUrl: './budgetlist.component.html',
    styleUrls: ['./budgetlist.component.scss']
})
export class BudgetlistComponent implements OnInit {


    budget_list: any = []
    loader: boolean = false
    selected: any = {}




    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public generalService: GeneralService

    ) {

        this.read.checkPermiss('report')

    }

    ngOnInit(): void {

        this.budgetList()

    }


    budgetList() {
        this.loader = true
        let send_ = { mode: 'get-budget-list' }
        this.read.generalReadAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.budget_list = res.list
                }
                this.loader = false
            }
        });
    }

    toggleStatus(id: any, value: any) {
        let send = { mode: 'update-budget-status', value: value, id: id }
        this.updateAny(send);
    }

    deleteBudget(id: any) {
        let send = {
            mode: 'delete-budget', id: id
        }
        this.updateAny(send);
    }

    updateAny(send: any) {
        let send_ = send
        this.read.updateAnyAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.budgetList()
                }
            }
        });
    }

    openBudget(data: any) {
        if (this.selected.id != data.id) {
            this.selected = data
        } else {
            this.selected = {}
        }
    }

    downloadPresent(id: any) {
        let URL = this.read.getURLs().base_url + 'plugins/pdf/try/budget.php?id=' + id
        window.open(URL, 'New Window', 'width=1000,height=1000,status=no,menubar=no')
    }

}
