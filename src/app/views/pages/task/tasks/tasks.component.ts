import { Component, OnInit, HostListener, ViewChild, ElementRef } from '@angular/core';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { MatPaginator } from '@angular/material/paginator';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { TaskaddComponent } from '../taskadd/taskadd.component';
import { ViewtaskComponent } from '../viewtask/viewtask.component';
import { TaskupdateComponent } from '../taskupdate/taskupdate.component';
import { GeneralService } from '../../../../_services/general.service';
import { AddtobucketComponent } from '../addtobucket/addtobucket.component';


@Component({
    selector: 'app-tasks',
    templateUrl: './tasks.component.html',
    styleUrls: ['./tasks.component.scss']
})
export class TasksComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;
    CU: any = {}
    loader: boolean = true;

    active: any = 'mytask'
    type: any = 'mytask'
    today_list: any = []
    old_list: any = []
    counter: any = []
    old_count: any = 0
    page: any = 1

    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        public generalServices: GeneralService,
        private matdialog: MatDialog
    ) {




    }

    ngOnInit(): void {

        this.loadData()

    }


    loadData() {
        let sendData = { mode: 'today_task', type: this.type }
        this.read.TaskAPI(sendData)
            .subscribe({
                complete: () => { this.loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.today_list = res.list
                        this.counter = res.counter
                        this.oldData();
                    }
                }
            });
    }

    oldData() {
        this.loader=true
        let sendData = { type: this.type, page: this.page }
        this.read.TaskOldAPI(sendData)
            .subscribe({
                complete: () => { this.loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        this.old_list = res.list
                        this.old_count = res.count
                    }
                    this.loader=false
                }
            });
    }

    changeTab(tab: any) {
        this.page=1
        this.active = tab
        this.type = tab
        this.loadData();
    }

    paginateMe(e: any) {        
        this.page = parseInt(e.pageIndex) + 1
        this.oldData();

    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
