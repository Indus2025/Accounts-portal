import { Component, OnInit, ViewChild } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { AddpayvoucherComponent } from '../addpayvoucher/addpayvoucher.component';


@Component({
    selector: 'app-payvoucher',
    templateUrl: './payvoucher.component.html',
    styleUrls: ['./payvoucher.component.scss']
})
export class PayvoucherComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;


    displayedColumns: string[] = ['from', 'ref', 'amount', 'payment_mode', 'date', 'action', 'created_by'];
    data: any = [];
    resultsLength: any = 0;
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
    rank: any = ''

    constructor(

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


    }


    ngAfterViewInit() {
        this.loadData();
    }


    loadData(mode?: any) {

        merge(this.paginator.page).pipe(startWith({}), switchMap(() => {
            if (mode != 'silent') {
                this.loader = true;
            }
            return this.read!.payListAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                return data.list;
            }),
            catchError((ee) => {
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


    newVoucher(customer: any, mode: any) {
        const dialogRef = this.matdialog.open(AddpayvoucherComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: { type: 'general' },
            width: '50vw',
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




    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
