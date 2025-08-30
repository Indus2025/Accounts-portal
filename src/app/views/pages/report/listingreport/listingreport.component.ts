import { Component, OnInit, ViewChild, ElementRef, ChangeDetectionStrategy, ChangeDetectorRef } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { merge, of as observableOf, Subscription, Subject } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog } from '@angular/material/dialog';
import { catchError, map, startWith, switchMap, debounceTime, distinctUntilChanged } from 'rxjs/operators';
import { GeneralService } from '../../../../_services/general.service';
import { AgentlistingComponent } from '../agentlisting/agentlisting.component';
import { CdkDragDrop, moveItemInArray } from '@angular/cdk/drag-drop';



@Component({
  selector: 'app-listingreport',
  templateUrl: './listingreport.component.html',
  styleUrls: ['./listingreport.component.scss']
})
export class ListingreportComponent implements OnInit {


  private sub: Subscription = new Subscription();
  @ViewChild('contextmenu', { read: ElementRef, static: false })
  menuPopup!: ElementRef;

  private _combinedDataCache: any[] = [];
  private _lastDataHash: string = '';
  private _lastExpandedRowsHash: string = '';
  private _lastPortalFilterHash: string = '';

  displayedColumns: string[] = ['agent', 'total_listings', 'total_credit_used', 'total_expenses', 'leads', 'closure_deals', 'property_value', 'gross_commission', 'net_indus'];
  expandedData: any[] = [];
  new_columns: any = [];
  askto_save: boolean = false;
  pref_loader: boolean = false;
  columns_settings: boolean = false;
    data: any = [];
  resultsLength: any = 0;
  customer_list: any = [];
  loader: boolean = true;
  dataDateRange: any = { start_date: null, end_date: null };
  pageSize: any = 50
  filter: any = {}
  sort: any = 'DESC'
  searchval: any = '';
  sort_by: any = 'date'
  country_array: any = []
  CU: any = {}
  active: any = 'pf'
  is_cost_filter: boolean = false
  is_listing_filter: boolean = false
  credit_filter: boolean = false
  is_lead_filter: boolean = false
  is_deal_filter: boolean = false
  is_price_filter: boolean = false
  is_gross_filter: boolean = false
  is_net_filter: boolean = false
  is_pf_filter: boolean = false
  is_by_filter: boolean = false
  agent_select: boolean = false
  selectedItems: any = []
  users_list: any = []
  users_list_bkp: any = []
  ag_arr: any = []
  expandedUsers: string[] = []
  expandedRows: Set<string> = new Set()
  selectedFinancialYears: string[] = []
  leadSourceMapping: any = {}
  selectedPortals: string[] = []
  availablePortals: any[] = [
    { value: 'pf', label: 'Property Finder' },
    { value: 'by', label: 'Bayut' }
  ]



  constructor(

    public read: ReadService,
    public generalService: GeneralService,
    private router: Router,
    public route: ActivatedRoute,
    private matdialog: MatDialog,
    private cdr: ChangeDetectorRef

  ) {

  }

  ngOnInit(): void {
    this.read.checkPermiss('employee_read')

    console.log('=== ngOnInit started ===');
    this.initializeFinancialYears();
    this.initializePortalFilter();
    this.handleInitialUrlParams();

    this.route.queryParams.subscribe(params => {
      console.log('Route params changed:', params);

      if (params['fy'] !== undefined) {
        console.log('FY parameter changed:', params['fy']);

        if (params['fy'] === null) {
          this.selectedFinancialYears = [];
        } else if (typeof params['fy'] === 'string') {
          this.selectedFinancialYears = params['fy'].split(',');
        } else {
          this.selectedFinancialYears = params['fy'];
        }

        console.log('Updated selectedFinancialYears:', this.selectedFinancialYears);
        this.cdr.detectChanges();
      }

      this.filter = { ...this.filter, ...params };
    });

    this.sub.add(
      this.route.queryParams.pipe(
        debounceTime(300),
        distinctUntilChanged((prev, curr) => JSON.stringify(prev) === JSON.stringify(curr))
      ).subscribe(params => {
        console.log('=== Query params subscription triggered ===');
        console.log('Raw params:', params);

        this.filter = params;
        console.log('Filter object set to:', this.filter);

        if (this.filter.search) {
          this.searchval = this.filter.search
        }
        if (this.filter.portal) {
          this.active = this.filter.portal
        }
        if (this.filter.agent) {
          this.ag_arr = this.filter.agent
        }

        console.log('=== Financial Year Processing ===');
        console.log('Filter object:', this.filter);
        console.log('FY parameter:', this.filter.fy);
        console.log('FY parameter type:', typeof this.filter.fy);

        if (this.filter.fy) {
          console.log('FY parameter exists, processing...');
          if (typeof this.filter.fy === 'string') {
            this.selectedFinancialYears = this.filter.fy.split(',');
            console.log('FY is string, split result:', this.selectedFinancialYears);
          } else {
            this.selectedFinancialYears = this.filter.fy;
            console.log('FY is already array:', this.selectedFinancialYears);
          }
        } else {
          this.selectedFinancialYears = [];
          console.log('No FY parameter found, set to empty array');
        }

        console.log('Selected financial years after initialization:', this.selectedFinancialYears);
        console.log('=== Date Range Processing ===');
        console.log('Start date parameter:', this.filter.start_date);
        console.log('End date parameter:', this.filter.end_date);

        console.log('Final filter object for API call:', this.filter);
        this.cdr.detectChanges();
      })
    );

    this.router.routeReuseStrategy.shouldReuseRoute = () => false;
    this.country_array = this.generalService.getCountryListJSON()
    this.new_columns = this.displayedColumns;

    console.log('=== ngOnInit completed ===');
  }

  ngAfterViewInit() {
    this.loadData();
    this.loadAssets()
  }

  private handleInitialUrlParams(): void {
    console.log('=== Handling Initial URL Params ===');
    const currentParams = this.route.snapshot.queryParams;
    console.log('Current URL params:', currentParams);

    this.filter = { ...currentParams };
    if (currentParams['fy']) {
      console.log('Found FY in initial URL params:', currentParams['fy']);

      if (typeof currentParams['fy'] === 'string') {
        this.selectedFinancialYears = currentParams['fy'].split(',');
        console.log('Set selectedFinancialYears from initial URL:', this.selectedFinancialYears);
      } else {
        this.selectedFinancialYears = currentParams['fy'];
        console.log('Set selectedFinancialYears from initial URL (array):', this.selectedFinancialYears);
      }
      this.cdr.detectChanges();
    }
  }


            loadData(mode?: any) {
    if (mode != 'silent') {
      this.loader = true;
    }

    console.log('Loading data with filter:', this.filter, 'sort:', this.sort, 'sort_by:', this.sort_by);
    console.log('Financial year filter check:', {
      has_fy: !!this.filter.fy,
      fy_value: this.filter.fy,
      selectedFinancialYears: this.selectedFinancialYears
    });

    console.log('Date filter check:', {
      has_start_date: !!this.filter.start_date,
      has_end_date: !!this.filter.end_date,
      start_date: this.filter.start_date,
      end_date: this.filter.end_date
    });


    this.sub.unsubscribe();
    this.sub = new Subscription();

    this.sub.add(
      this.read!.getAgentListing(this.filter, this.sort, this.sort_by).subscribe({
        next: (data) => {
          this.loader = false;
          console.log('Received data:', data);
          console.log('Debug info:', data.debug);
          this.resultsLength = data.count;
          this.CU = data.CU;
          this.leadSourceMapping = data.debug?.lead_source_mapping || {};
          if (!this.filter.agent) {
            this.generateAgents()
          } else {
            this.generateAgents2()
          }
          this.data = data.list;
          this.expandedData = [];
          this.expandedRows.clear();

          this._combinedDataCache = [];
          this._lastDataHash = '';
          this._lastExpandedRowsHash = '';
          this._lastPortalFilterHash = '';
          this._portalRowsCache.clear();

          console.log('Processed data:', this.data);
          console.log('Available lead sources:', data.debug?.available_lead_sources);
          console.log('First row keys:', this.data.length > 0 ? Object.keys(this.data[0]) : 'No data');
          console.log('Debug info:', data.debug);

          this.extractDataDateRange();
        },
        error: (error) => {
          this.loader = false;
          console.error('Error loading data:', error);
          this.data = [];
        }
      })
    );
  }


  searchCustomer(event: any) {
    let search = event.target.value
    if (search.length >= 1) {
      this.router.navigate([], { relativeTo: this.route, queryParams: { search: search }, queryParamsHandling: 'merge', skipLocationChange: false });
    } else if (search.length === 0) {
      this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  private searchSubject = new Subject<string>();

  navigateTo(mode: any, value: any) {
    const queryParams: { [key: string]: any } = { ...this.filter };

    if (value === null) {
      queryParams[mode] = null;
      this.filter[mode] = null;
    } else {
      const paramValue = Array.isArray(value) ? value.join(',') : value;
      queryParams[mode] = paramValue;
      this.filter[mode] = paramValue;
    }

    console.log('Updated filter object:', this.filter);
    console.log('Navigating with query params:', queryParams);

    this.filter = { ...this.filter, ...queryParams };
    this.loadData('silent');
    this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
  }

  navigateToMultiple(params: { [key: string]: any }) {
    const queryParams: { [key: string]: any } = { ...this.filter };

    Object.keys(params).forEach(key => {
      if (params[key] === null) {
        queryParams[key] = null;
        this.filter[key] = null;
      } else {
        const paramValue = Array.isArray(params[key]) ? params[key].join(',') : params[key];
        queryParams[key] = paramValue;
        this.filter[key] = paramValue;
      }
    });

    console.log('Updated filter object with multiple params:', this.filter);

    this.loadData('silent');

    this.router.navigate([], { relativeTo: this.route, queryParams, queryParamsHandling: 'merge', skipLocationChange: false });
  }

  clearParam(mode: string) {
    if (mode == 'search') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { search: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'date') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: null, end_date: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'fy') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { fy: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'cost') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_cost: null, end_cost: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'listing') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_listing: null, end_listing: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'credit') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_credit_used: null, end_credit_used: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'lead') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_lead: null, end_lead: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'deal') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_deal: null, end_deal: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'price') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: null, end_price: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'gross') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: null, end_gross: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'net_indus') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_net: null, end_net: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'pf') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_pf: null, end_pf: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
    if (mode == 'by') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_by: null, end_by: null }, queryParamsHandling: 'merge', skipLocationChange: false });
    }


  }


  sortData(type: any) {
    this.sort_by = type
    if (this.sort == 'DESC') { this.sort = 'ASC' } else { this.sort = 'DESC' }
    this.loadData();
  }


  changeTab(tab: any) {
    this.active = tab
    this.navigateTo('portal', tab)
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

  dateRange(date1: any, date2: any) {
    this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: date1, end_date: date2 }, queryParamsHandling: 'merge', skipLocationChange: false });
  }

  filterCost(start: any, end: any) {
    let startCost = start
    let endCost = end
    if (startCost != '' && endCost != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_cost: startCost, end_cost: endCost }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }
  filterListing(start: any, end: any) {
    let startListing = start
    let endListing = end
    if (startListing != '' && endListing != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_listing: startListing, end_listing: endListing }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }
  filterCreditUsed(start: any, end: any) {
    let startcredit = start
    let endcredit = end
    if (startcredit != '' && endcredit != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_credit_used: startcredit, end_credit_used: endcredit }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }
  filterLead(start: any, end: any) {
    let startLead = start
    let endLead = end
    if (startLead != '' && endLead != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_lead: startLead, end_lead: endLead }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  filterDeal(start: any, end: any) {
    let startDeal = start
    let endDeal = end
    if (startDeal != '' && endDeal != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_deal: startDeal, end_deal: endDeal }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  filterDate(start: any, end: any) {
    let startDate = start
    let endDate = end
    if (startDate != '' && endDate != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_date: startDate, end_date: endDate }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }




  filterPrice(start: any, end: any) {
    let startPrice = start
    let endPrice = end
    if (startPrice != '' && endPrice != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_price: startPrice, end_price: endPrice }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  filterGross(start: any, end: any) {
    let startPrice = start
    let endPrice = end
    if (startPrice != '' && endPrice != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_gross: startPrice, end_gross: endPrice }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }
    filternet(start: any, end: any) {
    let startNet = start
    let endNet = end
    if (startNet != '' && endNet != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_net: startNet, end_net: endNet }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  filterPF(start: any, end: any) {
    let startPF = start
    let endPF = end
    if (startPF != '' && endPF != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_pf: startPF, end_pf: endPF }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }

  filterBayut(start: any, end: any) {
    let startBy = start
    let endBy = end
    if (startBy != '' && endBy != '') {
      this.router.navigate([], { relativeTo: this.route, queryParams: { start_by: startBy, end_by: endBy }, queryParamsHandling: 'merge', skipLocationChange: false });
    }
  }



  toggleUserExpansion(userID: string, event: Event): void {
    event.stopPropagation();
    const index = this.expandedUsers.indexOf(userID);
    if (index > -1) {
      this.expandedUsers.splice(index, 1);
    } else {
      this.expandedUsers.push(userID);
    }
  }




    openSelect() {
    this.agent_select = !this.agent_select
  }

  searchAgent(event: any) {
    let key = event.target.value
    if (key.length > 0) {
      this.users_list = this.users_list_bkp.filter((location: { name: string; }) => {
        return location.name.toLowerCase().indexOf(key.toLowerCase()) > -1;
      });
    }
  }

  generateAgents() {
    this.selectedItems = []
  }

  selectAllAgents() {
    this.selectedItems = []
    if (this.users_list && this.users_list.length > 0) {
      this.users_list.forEach((element_agent: any) => {
        this.selectedItems.push(element_agent.userID);
      });
    }
  }
  generateAgents2() {
    this.selectedItems = []
    if (this.ag_arr && this.ag_arr.length > 0) {
      this.ag_arr.forEach((element_agent: any) => {
        this.selectedItems.push(element_agent);
      });
    }
  }

  agent() {
    this.router.navigate([], { relativeTo: this.route, queryParams: { agent: this.selectedItems }, queryParamsHandling: 'merge', skipLocationChange: false });
  }

  checkisSelected(id: any) {
    console.log(id)
    return this.selectedItems.includes(id)
  }
  selectAgent(id: any) {
    if (!this.checkisSelected(id)) {
      this.selectedItems.push(id)
    }
    else {
      const index = this.selectedItems.indexOf(id, 0);
      if (index > -1) {
        this.selectedItems.splice(index, 1);
      }
    }
  }

  loadAssets() {
    let fields = new Array('internal_agent');
    this.sub.add(
      this.read.assetList(fields).subscribe({
        next: (res) => {
          if (res.status == 'success') {
            this.users_list = res.data_out.internal_agent
            this.users_list_bkp = res.data_out.internal_agent
            console.log('Loaded agents:', this.users_list);
          } else {
            console.error('Failed to load assets:', res);
          }
        },
        error: (error) => {
          console.error('Error loading assets:', error);
        }
      })
    );
  }

  openAgent(row: any) {
    let sendData = {
      ...row,
      start_date: this.filter.start_date,
      end_date: this.filter.end_date,
      fy: this.filter.fy
    }
    const dialogRef = this.matdialog.open(AgentlistingComponent, {
      disableClose: true,
      data: sendData,
      width: '100vw',
      height: '70vh',
      closeOnNavigation: true,
      panelClass: 'regular-modal'
    });
    this.router.events
      .subscribe(() => {
        dialogRef.close();
      });
    dialogRef.afterClosed().subscribe(result => {
      if (result == 'success') {
      }
    });
  }



    ngOnDestroy() {
    this.sub.unsubscribe();
  }

  forceRefresh() {
    console.log('Force refreshing data...');
    this.loadData('force');
  }

  trackByFn(index: number, item: any): any {
    return item.userID || index;
  }

  getLeadSourceName(shortName: string): string {
    return this.leadSourceMapping[shortName] || shortName.charAt(0).toUpperCase() + shortName.slice(1);
  }

  initializeFinancialYears(): void {

    const fyList = this.generalService.fyList();
    console.log('Available financial years:', fyList);
  }

  initializePortalFilter(): void {
    const storedPortals = sessionStorage.getItem('selectedPortals');
    if (storedPortals) {
      this.selectedPortals = JSON.parse(storedPortals);
      console.log('Loaded selected portals from session storage:', this.selectedPortals);
    }
  }

  persistPortalFilter(): void {
    sessionStorage.setItem('selectedPortals', JSON.stringify(this.selectedPortals));
    console.log('Persisted selected portals to session storage:', this.selectedPortals);
  }

  get availableFinancialYears(): number[] {
    const years = this.generalService.fyList();
    console.log('Available financial years:', years);
    return years;
  }

    getFinancialYearDisplay(): string {
    console.log('=== getFinancialYearDisplay called ===');
    console.log('selectedFinancialYears:', this.selectedFinancialYears);
    console.log('selectedFinancialYears type:', typeof this.selectedFinancialYears);
    console.log('selectedFinancialYears length:', this.selectedFinancialYears?.length);

    if (this.selectedFinancialYears && this.selectedFinancialYears.length > 0) {
      const display = this.selectedFinancialYears.join(', ');
      console.log('Returning display:', display);
      return display;
    }
    console.log('Returning "All Years"');
    return 'All Years';
  }

  isYearSelected(year: string): boolean {
    const isSelected = this.selectedFinancialYears.includes(year);
    console.log(`Checking if year ${year} is selected:`, isSelected);
    return isSelected;
  }

    onFinancialYearCheckboxChange(year: string) {
    console.log('Financial year checkbox changed:', year);
    console.log('Current selectedFinancialYears:', this.selectedFinancialYears);

    if (this.selectedFinancialYears.includes(year)) {
      this.selectedFinancialYears = this.selectedFinancialYears.filter(y => y !== year);
      console.log('Removed year:', year);
    } else {
      this.selectedFinancialYears.push(year);
      console.log('Added year:', year);
    }

    console.log('Updated selectedFinancialYears:', this.selectedFinancialYears);

    this.cdr.detectChanges();
  }

  applyFinancialYearFilter() {
    console.log('Applying financial year filter:', this.selectedFinancialYears);
    this.navigateTo('fy', this.selectedFinancialYears);
  }

  clearFinancialYearFilter() {
    console.log('Clearing financial year filter');
    this.selectedFinancialYears = [];
    this.navigateTo('fy', null);
  }



  togglePortal(portal: string) {
    if (this.selectedPortals.includes(portal)) {
      this.selectedPortals = [];
    } else {
      this.selectedPortals = [portal];
    }

    this._combinedDataCache = [];
    this._lastDataHash = '';
    this._lastExpandedRowsHash = '';
    this._lastPortalFilterHash = '';
    this._portalRowsCache.clear();
    this.persistPortalFilter();
  }

  clearPortalFilter() {
    this.selectedPortals = [];
    this._combinedDataCache = [];
    this._lastDataHash = '';
    this._lastExpandedRowsHash = '';
    this._lastPortalFilterHash = '';
    this._portalRowsCache.clear();
    this.persistPortalFilter();
  }

    getDataDateRange(): string {
    if (this.filter.start_date && this.filter.end_date) {
      const startDate = new Date(this.filter.start_date);
      const endDate = new Date(this.filter.end_date);
      console.log('Using filtered date range:', { start_date: this.filter.start_date, end_date: this.filter.end_date });
      return `${startDate.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })} - ${endDate.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}`;
    }

    if (this.dataDateRange.start_date && this.dataDateRange.end_date) {
      const startDate = new Date(this.dataDateRange.start_date);
      const endDate = new Date(this.dataDateRange.end_date);
      console.log('Using database date range:', this.dataDateRange);
      return `${startDate.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })} - ${endDate.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}`;
    }

    const today = new Date();
    const startOfYear = new Date(today.getFullYear(), 0, 1);
    const endOfYear = new Date(today.getFullYear(), 11, 31);
    console.log('Using fallback date range (current year)');
    return `${startOfYear.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })} - ${endOfYear.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })}`;
  }

  extractDataDateRange(): void {
    if (this.data && this.data.length > 0) {
      const dates: string[] = [];

      this.data.forEach((item: any) => {
        if (item.start_date) {
          dates.push(item.start_date);
        }
        if (item.end_date) {
          dates.push(item.end_date);
        }
      });

      if (dates.length > 0) {
        const sortedDates = dates.sort();
        this.dataDateRange = {
          start_date: sortedDates[0],
          end_date: sortedDates[sortedDates.length - 1]
        };
        console.log('Extracted date range from data:', this.dataDateRange);
      }
    }
  }



  customColumn(event: any, item: any) {
    let key = this.new_columns.indexOf(item)
    if (key == -1) {
      this.new_columns.push(item);
    } else { this.new_columns.splice(key, 1); }
    this.displayedColumns = this.new_columns
    this.askto_save = true;
  }

  columnExist(item: any) {
    return this.new_columns.indexOf(item) > -1
  }

  droptoProgress(event: CdkDragDrop<string[]>) {
    moveItemInArray(this.new_columns, event.previousIndex, event.currentIndex);
    this.displayedColumns = this.new_columns
    this.askto_save = true;
  }

  save_preference() {
    this.pref_loader = true;
    setTimeout(() => {
      this.pref_loader = false;
      this.askto_save = false;
      this.columns_settings = false;
    }, 1000);
  }

  toggleExpansion(row: any, event: Event) {
    event.stopPropagation();
    const rowId = row.userID || row.id || row.email;
    console.log('Toggle expansion called for row:', rowId, row);

    if (this.expandedRows.has(rowId)) {
      console.log('Collapsing row:', rowId);
      this.expandedRows.delete(rowId);
      this.expandedData = this.expandedData.filter(item => item.parentId !== rowId);
      this._portalRowsCache.delete(rowId);
    } else {
      console.log('Expanding row:', rowId);
      this.expandedRows.add(rowId);
      this.addPortalBreakdownRows(row, rowId);
    }

    this._combinedDataCache = [];
    this._lastDataHash = '';
    this._lastExpandedRowsHash = '';
    this._lastPortalFilterHash = '';

    console.log('Expanded rows after toggle:', Array.from(this.expandedRows));
    console.log('Expanded data after toggle:', this.expandedData);
  }

  get combinedData(): any[] {
    const dataHash = JSON.stringify(this.data);
    const expandedRowsHash = JSON.stringify(Array.from(this.expandedRows));
    const portalFilterHash = JSON.stringify(this.selectedPortals);

    if (dataHash === this._lastDataHash && expandedRowsHash === this._lastExpandedRowsHash && portalFilterHash === this._lastPortalFilterHash) {
      return this._combinedDataCache;
    }

    this._lastDataHash = dataHash;
    this._lastExpandedRowsHash = expandedRowsHash;
    this._lastPortalFilterHash = portalFilterHash;

    const estimatedSize = this.data.length + (this.expandedRows.size * 3);
    const result: any[] = [];
    result.length = estimatedSize;
    let resultIndex = 0;

    for (let i = 0; i < this.data.length; i++) {
      const row = this.data[i];
      if (row.userID && !row.isPortalRow) {
        if (this.shouldIncludeRowByPortalFilter(row)) {
          const filteredRow = this.filterRowBySelectedPortals(row);
          result[resultIndex++] = filteredRow;

          const rowId = row.userID || row.id || row.email;
          if (this.expandedRows.has(rowId)) {
            const portalRows = this.getPortalRowsForParent(rowId);
            for (let j = 0; j < portalRows.length; j++) {
              const portalRow = portalRows[j];
            if (this.shouldIncludePortalRowByFilter(portalRow)) {
                result[resultIndex++] = portalRow;
              }
            }
          }
        }
      }
    }

    result.length = resultIndex;

    console.log('Combined data length:', result.length);
    return this._combinedDataCache = result;
  }

  private _portalRowsCache: Map<string, any[]> = new Map();

  private getPortalRowsForParent(parentId: string): any[] {
    if (this._portalRowsCache.has(parentId)) {
      return this._portalRowsCache.get(parentId)!;
    }

    const portalRows = this.expandedData.filter(item => item.parentId === parentId);
    this._portalRowsCache.set(parentId, portalRows);
    return portalRows;
  }

  addPortalBreakdownRows(parentRow: any, parentId: string) {
    const portalRows: any[] = [];

    console.log('Parent row data for expansion:', parentRow);
    console.log('Parent row keys:', Object.keys(parentRow));

    let availableLeadSources: string[] = [];

    if (this.leadSourceMapping && Object.keys(this.leadSourceMapping).length > 0) {
      availableLeadSources = Object.keys(this.leadSourceMapping);
    } else {
      const dynamicFields = Object.keys(parentRow).filter(key =>
        key.includes('_deals') && key !== 'total_deals'
      );

      availableLeadSources = dynamicFields.map(field => {
        const parts = field.split('_');
        return parts[0];
      });
    }



    console.log('Available lead sources for expansion:', availableLeadSources);

    let totalLeadSourceDeals = 0;
    const leadSourceDealsBreakdown: any = {};

    availableLeadSources.forEach(leadSource => {
      let deals = 0;
      let value = 0;
      let commission = 0;
      let net = 0;
      let listings = 0;
      let leads = 0;
      let cost = 0;
      let credit_used = 0;

      if (leadSource === 'pf') {
        deals = parseFloat(parentRow.property_finder_deals) || 0;
        value = parseFloat(parentRow.property_finder_value) || 0;
        commission = parseFloat(parentRow.property_finder_commission) || 0;
        net = parseFloat(parentRow.property_finder_net) || 0;
        listings = parseFloat(parentRow.property_finder_listings) || 0;
        leads = parseFloat(parentRow.property_finder_leads) || 0;
        cost = parseFloat(parentRow.property_finder_cost) || 0;
        credit_used = parseFloat(parentRow.property_finder_credit_used) || 0;
      } else if (leadSource === 'by') {
        deals = parseFloat(parentRow.bayut_deals) || 0;
        value = parseFloat(parentRow.bayut_value) || 0;
        commission = parseFloat(parentRow.bayut_commission) || 0;
        net = parseFloat(parentRow.bayut_net) || 0;
        listings = parseFloat(parentRow.bayut_listings) || 0;
        leads = parseFloat(parentRow.bayut_leads) || 0;
        cost = parseFloat(parentRow.bayut_cost) || 0;
        credit_used = parseFloat(parentRow.bayut_credit_used) || 0;
      } else {
        const lowerLeadSource = leadSource.toLowerCase();
        const upperLeadSource = leadSource.toUpperCase();

        deals = parseFloat(parentRow[`${lowerLeadSource}_deals`]) || parseFloat(parentRow[`${upperLeadSource}_deals`]) || 0;
        value = parseFloat(parentRow[`${lowerLeadSource}_value`]) || parseFloat(parentRow[`${upperLeadSource}_value`]) || 0;
        commission = parseFloat(parentRow[`${lowerLeadSource}_commission`]) || parseFloat(parentRow[`${upperLeadSource}_commission`]) || 0;
        net = parseFloat(parentRow[`${lowerLeadSource}_net`]) || parseFloat(parentRow[`${upperLeadSource}_net`]) || 0;
        listings = parseFloat(parentRow[`${lowerLeadSource}_listings`]) || parseFloat(parentRow[`${upperLeadSource}_listings`]) || 0;
        leads = parseFloat(parentRow[`${lowerLeadSource}_leads`]) || parseFloat(parentRow[`${upperLeadSource}_leads`]) || 0;
        cost = parseFloat(parentRow[`${lowerLeadSource}_cost`]) || parseFloat(parentRow[`${upperLeadSource}_cost`]) || 0;
        credit_used = parseFloat(parentRow[`${lowerLeadSource}_credit_used`]) || parseFloat(parentRow[`${upperLeadSource}_credit_used`]) || 0;
      }

      const hasData = deals > 0 || value > 0 || commission > 0 || net > 0 || listings > 0 || leads > 0;

      console.log(`Checking ${leadSource}: deals=${deals}, value=${value}, commission=${commission}, net=${net}, listings=${listings}, leads=${leads}, hasData=${hasData}`);

      if (hasData) {
        totalLeadSourceDeals += deals;
        leadSourceDealsBreakdown[leadSource] = deals;

        const portalRow = {
          userID: parentRow.userID,
          email: parentRow.email,
          name: parentRow.name,
          dp: parentRow.dp,
          phone: parentRow.phone,
          gender: parentRow.gender,
          start_date: parentRow.start_date,
          end_date: parentRow.end_date,
          isPortalRow: true,
          parentId: parentId,
          leadSource: leadSource,
          portalName: this.getLeadSourceName(leadSource),
          portalIcon: leadSource === 'pf' ? 'mdi-home-city' : leadSource === 'by' ? 'mdi-home' : 'mdi-web',
          portalClass: leadSource === 'pf' ? 'property-finder' : leadSource === 'by' ? 'bayut' : 'other-portal',
          total_listings: listings,
          total_credit_used: credit_used,
          total_expenses: cost,
          leads: leads,
          closure_deals: deals,
          property_value: value,
          gross_commission: commission,
          net_indus: net
        };

        portalRows.push(portalRow);
        console.log(`Added portal row for ${leadSource}:`, portalRow);
      }
    });

    const totalDeals = parseFloat(parentRow.total_deals) || 0;
    const missingDeals = totalDeals - totalLeadSourceDeals;

    console.log('=== DEALS BREAKDOWN DEBUG ===');
    console.log(`Total deals from main row: ${totalDeals}`);
    console.log(`Total deals from lead sources: ${totalLeadSourceDeals}`);
    console.log(`Missing deals: ${missingDeals}`);
    console.log('Lead source deals breakdown:', leadSourceDealsBreakdown);

    if (missingDeals > 0) {
      console.log(`⚠️ WARNING: ${missingDeals} deals are missing from the breakdown!`);
      console.log('This could be due to:');
      console.log('1. Deals with lead sources not in the mapping');
      console.log('2. Deals with null/empty lead sources');
      console.log('3. Data inconsistency in the database');
    }

    this.expandedData.push(...portalRows);

    console.log('Total portal rows added:', portalRows.length);
    console.log('Total expanded data:', this.expandedData.length);
  }

  isExpanded(row: any): boolean {
    const rowId = row.userID || row.id || row.email;
    return this.expandedRows.has(rowId);
  }

  private shouldIncludeRowByPortalFilter(row: any): boolean {
    if (this.selectedPortals.length === 0) {
      return true;
    }

    for (const portal of this.selectedPortals) {
      if (this.hasPortalData(row, portal)) {
        return true;
      }
    }
    return false;
  }

  private shouldIncludePortalRowByFilter(portalRow: any): boolean {
    if (this.selectedPortals.length === 0) {
      return true;
    }

    return this.selectedPortals.includes(portalRow.leadSource);
  }

  private hasPortalData(row: any, portal: string): boolean {
    if (portal === 'pf') {
      return (parseFloat(row.property_finder_deals) || 0) > 0 ||
             (parseFloat(row.property_finder_value) || 0) > 0 ||
             (parseFloat(row.property_finder_commission) || 0) > 0 ||
             (parseFloat(row.property_finder_listings) || 0) > 0 ||
             (parseFloat(row.property_finder_leads) || 0) > 0;
    } else if (portal === 'by') {
      return (parseFloat(row.bayut_deals) || 0) > 0 ||
             (parseFloat(row.bayut_value) || 0) > 0 ||
             (parseFloat(row.bayut_commission) || 0) > 0 ||
             (parseFloat(row.bayut_listings) || 0) > 0 ||
             (parseFloat(row.bayut_leads) || 0) > 0;
    }

    return false;
  }

  private filterRowBySelectedPortals(row: any): any {
    if (this.selectedPortals.length === 0) {
      return row;
    }

    const filteredRow = { ...row };

    let totalListings = 0;
    let totalCreditUsed = 0;
    let totalExpenses = 0;
    let totalLeads = 0;
    let totalDeals = 0;
    let totalPropertyValue = 0;
    let totalGrossCommission = 0;
    let totalNetIndus = 0;

    for (const portal of this.selectedPortals) {
      if (portal === 'pf') {
        const pfListings = parseFloat(row.property_finder_listings) || 0;
        const pfCreditUsed = parseFloat(row.property_finder_credit_used) || 0;
        const pfExpenses = parseFloat(row.property_finder_cost) || 0;
        const pfLeads = parseFloat(row.property_finder_leads) || 0;
        const pfDeals = parseFloat(row.property_finder_deals) || 0;
        const pfValue = parseFloat(row.property_finder_value) || 0;
        const pfCommission = parseFloat(row.property_finder_commission) || 0;
        const pfNet = parseFloat(row.property_finder_net) || 0;

        totalListings += pfListings;
        totalCreditUsed += pfCreditUsed;
        totalExpenses += pfExpenses;
        totalLeads += pfLeads;
        totalDeals += pfDeals;
        totalPropertyValue += pfValue;
        totalGrossCommission += pfCommission;
        totalNetIndus += pfNet;
      } else if (portal === 'by') {
        const byListings = parseFloat(row.bayut_listings) || 0;
        const byCreditUsed = parseFloat(row.bayut_credit_used) || 0;
        const byExpenses = parseFloat(row.bayut_cost) || 0;
        const byLeads = parseFloat(row.bayut_leads) || 0;
        const byDeals = parseFloat(row.bayut_deals) || 0;
        const byValue = parseFloat(row.bayut_value) || 0;
        const byCommission = parseFloat(row.bayut_commission) || 0;
        const byNet = parseFloat(row.bayut_net) || 0;

        totalListings += byListings;
        totalCreditUsed += byCreditUsed;
        totalExpenses += byExpenses;
        totalLeads += byLeads;
        totalDeals += byDeals;
        totalPropertyValue += byValue;
        totalGrossCommission += byCommission;
        totalNetIndus += byNet;
      }
    }

    filteredRow.total_listings = totalListings;
    filteredRow.total_credit_used = totalCreditUsed;
    filteredRow.total_expenses = totalExpenses;
    filteredRow.total_leads = totalLeads;
    filteredRow.total_deals = totalDeals;
    filteredRow.property_value = totalPropertyValue;
    filteredRow.gross_commission = totalGrossCommission;
    filteredRow.net_indus = totalNetIndus;

    return filteredRow;
  }

}
