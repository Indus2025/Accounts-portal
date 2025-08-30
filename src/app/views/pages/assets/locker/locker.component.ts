import { Component, OnInit, HostListener, ViewChild, TemplateRef } from '@angular/core';
import { Subscription } from 'rxjs';
import { MatPaginator } from '@angular/material/paginator';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';
import { MatDialog } from '@angular/material/dialog';

@Component({
    selector: 'app-locker',
    templateUrl: './locker.component.html',
    styleUrls: ['./locker.component.scss']
})
export class LockerComponent implements OnInit {


    search_key: any = ''
    loader: boolean = false;
    subloader: boolean = false
    filter: any = {}
    open_folder: any = {}
    is_filder_open: boolean = false

    private sub: Subscription = new Subscription();



    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog


    ) { }

    ngOnInit(): void {
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.search_key = this.filter.search
            }
        });
        this.getTaskList();
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
    }


    openFolder(folder: any) {
        this.is_filder_open = true
        this.open_folder = folder
    }


    ngAfterViewInit() {

    }

    addNewTask(mode: any) {
        // let sendData: any = { action: mode }
        // const dialogRef = this.matdialog.open(TaskaddComponent, {
        //     disableClose: true,
        //     data: sendData,
        //     width: '600px',
        //     position: { bottom: 0 + 'px', right: 0 + 'px' },
        //     minHeight: '90vh',
        //     closeOnNavigation: true,
        //     panelClass: 'regular-modal'
        // });
        // this.router.events
        //     .subscribe(() => {
        //         dialogRef.close();
        //     });
        // dialogRef.afterClosed().subscribe(result => {
        //     if (result == 'success') {
        //         console.log(result)
        //         this.getTaskList();
        //     }
        // });
    }

    openTask(row: any) {

    }

    getTaskList(mode?: any) {
        // if (mode != 'silent') {
        //     this.loader = true
        // }
        // let sendData = { filter: this.filter }
        // this.read.taskListAPI(sendData).subscribe({
        //     next: (res) => {
        //         if (res.status == 'success') {
        //             this.loader = false
        //         }
        //     }
        // });
    }



    searchCustomer(value: any) {
        let search = value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }



    ngOnDestroy() { this.sub.unsubscribe(); }


}
