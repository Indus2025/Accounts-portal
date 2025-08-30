import { Component, OnInit, ViewChild, Input, TemplateRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatPaginator } from '@angular/material/paginator';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { NgbModal } from '@ng-bootstrap/ng-bootstrap';


@Component({
    selector: 'app-attendance',
    templateUrl: './attendance.component.html',
    styleUrls: ['./attendance.component.scss']
})
export class AttendanceComponent implements OnInit {


    private sub: Subscription = new Subscription();
    @ViewChild(MatPaginator, { static: false })
    paginator!: MatPaginator;



    displayedColumns: string[] = ['name', 'date', 'in', 'out', 'employee_id', 'branch'];
    data: any = [];
    resultsLength: any = 0;
    list: any = [];
    viewloader: boolean = false
    loader: boolean = true;
    pageSize: any = 50
    filter: any = {}
    sort: any = 'DESC'
    searchval: any = '';
    sort_by: any = 'date'
    punches: any = []
    user_loop: any = []
    punches_list: any = []
    selectedf_user: any = {}
    start_date: any = ''
    end_date: any = ''

    constructor(

        private modalService: NgbModal,
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private matdialog: MatDialog

    ) { }

    ngOnInit(): void {


        this.read.checkPermiss('attendance_read')
        this.route.queryParams.subscribe(params => {
            this.filter = params;
            if (this.filter.search) {
                this.searchval = this.filter.search
            }
            this.start_date = this.filter.start_date
            this.end_date = this.filter.end_date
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
            return this.read!.attendanceAPI(this.paginator.pageIndex + 1, this.paginator.pageSize, this.filter, this.sort);
        }),
            map(data => {
                this.loader = false;
                this.resultsLength = data.count;
                this.user_loop = data.user_loop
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
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'status') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { status: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'branch') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { branch: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }
        if (mode == 'emp_code') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { emp_code: value }, queryParamsHandling: 'merge', skipLocationChange: false });
        }


    }

    clearParam(mode: string) {
        if (mode == 'search') {
            this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
        }

    }


    sortData(type: any) {
        this.sort_by = type
        if (this.sort == 'DESC') { this.sort = 'ASC' } else { this.sort = 'DESC' }
        this.loadData();
    }


    showAllPunch(row: any) {
        this.viewloader = true
        let send = { employee_id: row.employee_id, dated: row.dated }
        this.read.loadAttendancePunch(send).subscribe({
            next: (res) => {
                this.viewloader = false
                if (res.status == 'success') {
                    this.punches_list = res.loop                    
                    this.selectedf_user = row
                    console.log(this.selectedf_user)
                }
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

    clearDate() {
        this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }

    openBasicModal(content: TemplateRef<any>, row: any) {
        this.showAllPunch(row);
        this.modalService.open(content, {}).result.then((result) => {
        }).catch((res) => { });
    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }






}
