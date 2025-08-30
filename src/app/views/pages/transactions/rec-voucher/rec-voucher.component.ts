import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { AddclaimComponent } from '../addclaim/addclaim.component';
import { AddrecvoucherComponent } from '../addrecvoucher/addrecvoucher.component';


@Component({
    selector: 'app-rec-voucher',
    templateUrl: './rec-voucher.component.html',
    styleUrls: ['./rec-voucher.component.scss']
})
export class RecVoucherComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;

    rank: any = ''
    displayedColumns: string[] = ['from', 'ref', 'amount', 'payment_mode', 'date', 'created_by'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 20
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';

    constructor(

        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) {


        this.read.checkPermiss('voucher_read')

    }

    ngOnInit(): void {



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
            return this.read!.recListAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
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
        if (mode == 'ref') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { ref: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'rec_from') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { rec_from: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'payment_mode') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { payment_mode: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'date') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }




    viewVoucher(row: any) {

        let sendData = { action: 'edit', existing_data: row }
        const dialogRef = this.matdialog.open(AddrecvoucherComponent, {
            disableClose: true,
            data: sendData,
            width: '70vw',
            hasBackdrop: false,
            position: { top: 20 + 'px' },
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData('silent')
            }
        });

    }


    newVoucher(customer: any, mode: any) {
        const dialogRef = this.matdialog.open(AddclaimComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: { type: 'general' },
            width: '550px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.loadData('silent')
            }
        });
    }


    setDateRange(event: any) {
        let startD = event.start
        let endD = event.end
        let startDate = startD.year + '-' + startD.month + '-' + startD.day
        let endDate = endD.year + '-' + endD.month + '-' + endD.day

        if (endDate && startDate) {
            this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: startDate, end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
    }




    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
