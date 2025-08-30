import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { AddchequerequestComponent } from '../addchequerequest/addchequerequest.component';
import { ViewchequeComponent } from '../viewcheque/viewcheque.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
    selector: 'app-chequerequest',
    templateUrl: './chequerequest.component.html',
    styleUrls: ['./chequerequest.component.scss']
})
export class ChequerequestComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;


    displayedColumns: string[] = ['to', 'ref', 'amount', 'date', 'requested_by', 'status'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
    status_list: any = []

    constructor(
        public generalService: GeneralService,
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) { }

    ngOnInit(): void {

        this.read.checkPermiss('voucher_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
        });
        this.router.routeReuseStrategy.shouldReuseRoute = () => false;
        this.status_list = this.generalService.chequeRequestStatusList()

    }


    ngAfterViewInit() {
        this.loadData();
    }


    loadData(mode?: any) {

        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.chequerequestAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                return data.list;
            }),
            catchError((ee) => {
                console.log(ee)
                this.loader = false;
                return observableOf([]);
            })
        ).subscribe(data => this.data = data);
    }


    searchData(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }

    navigate(mode: any, value: any) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }




    openUserDetails(id: any) {

    }


    newRequest() {
        let sendData = {}
        const dialogRef = this.matdialog.open(AddchequerequestComponent, {
            disableClose: true,
            data: sendData,
            width: '600px',
            closeOnNavigation: true,
            panelClass: 'big-modal'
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


    viewRequest(row: any) {

        const dialogRef = this.matdialog.open(ViewchequeComponent, {
            disableClose: true,
            data: row,
            width: '40vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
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

    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
