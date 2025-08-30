import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { AddleaverequestComponent } from '../addleaverequest/addleaverequest.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-request',
    templateUrl: './request.component.html',
    styleUrls: ['./request.component.scss']
})
export class RequestComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;


    displayedColumns: string[] = ['ref_number', 'request_by', 'type', 'request_date', 'leave_date', 'days', 'status'];
    data: any = [];
    resultsLength: any = 0;
    request_list: any = [];
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    searchval: any = '';
    sort_by: any = 'date'
    CU: any = {}

    constructor(

        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog,
        public generalService:GeneralService

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('request_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;

    }


    ngAfterViewInit() {
        this.loadData();
    }

    loadData(mode?: any) {
        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.getRequestList(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                this.CU = data.CU;
                return data.list;
            }),
            catchError((ee) => {
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    searchCustomer(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigateTo(mode: any, value: any) {
        
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'request') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { request: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    openDetails(row: any, mode: any) {
        this.newRequest(row, mode)
    }



    newRequest(id: any, mode: any) {
        let sendData: any = { userID: this.CU.userID, mode: mode, id: id }
        const dialogRef = this.matdialog.open(AddleaverequestComponent, {
            disableClose: true,
            data: sendData,
            width: '700px',
            minHeight: '500px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData();
            }
        });
    }

    readAny(send_: any) {
        this.read.generalReadAPI(send_).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.loadData()
                }
            }
        });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
