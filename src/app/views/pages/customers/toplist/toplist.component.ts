import { Component, OnInit, ViewChild, ElementRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { merge, of as observableOf, Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap } from 'rxjs/operators';
import { CustomerviewComponent } from './../customerview/customerview.component';
import { GeneralService } from '../../../../_services/general.service';


@Component({
  selector: 'app-toplist',
  templateUrl: './toplist.component.html',
  styleUrls: ['./toplist.component.scss']
})
export class ToplistComponent implements OnInit {


  private sub: Subscription = new Subscription();
  @ViewChild('contextmenu', { read: ElementRef, static: false })
  menuPopup!: ElementRef;


  displayedColumns: string[] = ['rank', 'name', 'deal_count', 'total_value', 'total_commission','external_share', 'gross_commission', 'net_indus', 'customer_type', 'agent', 'nationality', 'date_of_birth'];
  data: any = [];
  resultsLength: any = 0;
  customer_list: any = [];
  loader: boolean = true;
  pageSize: any = 50
  filter: any = {}
  sort: any = 'DESC'
  searchval: any = '';
  sort_by: any = 'date'
  country_array: any = []
  CU: any = {}
  financial_year: any = ''
  top: any = '50'
  active: any = 'second_party'

  constructor(

    public read: ReadService,
    public generalService: GeneralService,
    private router: Router,
    public route: ActivatedRoute,
    private matdialog: MatDialog

  ) { }

  ngOnInit(): void {

    this.read.checkPermiss('customer_read')


    this.route.queryParams.subscribe(params => {
      this.filter = params;
      if (this.filter.search) {
        this.searchval = this.filter.search
      }
      if (this.filter.fy) {
        this.financial_year = this.filter.fy
      }
      if (this.filter.top) {
        this.top = this.filter.top
      }
      if (this.filter.customer_category) {
        this.active = this.filter.customer_category
      }

    });
    this.router.routeReuseStrategy.shouldReuseRoute = () => false;
    this.country_array = this.generalService.getCountryListJSON()

  }


  ngAfterViewInit() {
    this.loadData();
  }


  loadData(mode?: any) {

    merge().pipe(startWith({}), switchMap(() => {
      if (mode != 'silent') {
        this.loader = true;
      }
      return this.read!.getTopCustomers(this.filter, this.sort, this.sort_by);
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
    const queryParams: { [key: string]: any } = { ...this.filter };
    queryParams[mode] = value;
    this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
  }

  clearParam(mode: string) {
    if (mode == 'search') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  openCustomerDetails(row: any, tab: any) {
    const dialogRef = this.matdialog.open(CustomerviewComponent, {
      disableClose: true,
      data: { id: row, tab: tab },
      width: '95vw',
      closeOnNavigation: true,
      panelClass: 'big-modal'
    });
    this.router.events
      .subscribe(() => {
        dialogRef.close();
      });
    dialogRef.afterClosed().subscribe(result => {
      if (result == 'success') {
        this.loadData()
      }
    });

  }

  setTopValue(topvalue: any) {
    this.top = topvalue;
    this.navigateTo('top', this.top)
  }

  sortData(type: any) {
    this.sort_by = type
    if (this.sort == 'DESC') { this.sort = 'ASC' } else { this.sort = 'DESC' }
    this.loadData();
  }

  changeTab(tab: any) {
    this.active = tab
    this.navigateTo('customer_category', tab)
  }


  ngOnDestroy() {
    this.sub.unsubscribe();
  }






}
