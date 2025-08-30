import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';


@Component({
  selector: 'app-agentlisting',
  templateUrl: './agentlisting.component.html',
  styleUrls: ['./agentlisting.component.scss']
})
export class AgentlistingComponent implements OnInit {

  private sub: Subscription = new Subscription();

  loader: boolean = false
  next_page_reload: any = ''
  agent_details: any = {}
  listing_data: any = []
  totalAddition: any = 0
  totalListings: any = 0
  totalCreditsUsed: any = 0
  totalLeads: any = 0
  totalDeals: any = 0
  totalValue: any = 0
  totalCommission: any = 0
  totalGross: any = 0
  totalAgentAmount: any = 0
  totalNetIndus: any = 0
  totalProfitability: any = 0
  totalListingsCost: any = 0
  show_basic_cost: boolean = false
  show_listing_type:any='pf'

  totalPropertyFinderListings: any = 0
  totalBayutListings: any = 0

  expandedRows: Set<string> = new Set();
  leadSourceMapping: any = {};
  portalRows: any[] = [];

  constructor(
    public read: ReadService,
    public mdialog: MatDialog,
    private selRef: MatDialogRef<AgentlistingComponent>,
    @Inject(MAT_DIALOG_DATA) public data: any
  ) {

    this.agent_details = this.data

    this.getListingData()

  }

  ngOnInit(): void {



  }

      getLeadSourceName(shortName: string): string {
    if (this.leadSourceMapping[shortName]) {
      return this.leadSourceMapping[shortName];
    }
    return shortName.charAt(0).toUpperCase() + shortName.slice(1);
  }

  toggleRowExpansion(rowId: string) {
    if (this.expandedRows.has(rowId)) {
      this.expandedRows.delete(rowId);
      this.portalRows = this.portalRows.filter(portalRow => portalRow.parentId !== rowId);
    } else {
      this.expandedRows.add(rowId);
      this.addPortalBreakdownRows(rowId);
    }
  }

  isRowExpanded(rowId: string): boolean {
    return this.expandedRows.has(rowId);
  }

  addPortalBreakdownRows(parentId: string) {
    const parentRow = this.listing_data.find((row: any) => row.portal === parentId);
    if (!parentRow) return;

    const availableLeadSources = Object.keys(this.leadSourceMapping).filter(leadSource => {
      if (leadSource === 'pf') {
        return parseFloat(parentRow.property_finder_deals) > 0 ||
               parseFloat(parentRow.property_finder_value) > 0 ||
               parseFloat(parentRow.property_finder_commission) > 0 ||
               parseFloat(parentRow.property_finder_net) > 0 ||
               parseFloat(parentRow.property_finder_listings) > 0 ||
               parseFloat(parentRow.property_finder_leads) > 0;
      } else if (leadSource === 'by') {
        return parseFloat(parentRow.bayut_deals) > 0 ||
               parseFloat(parentRow.bayut_value) > 0 ||
               parseFloat(parentRow.bayut_commission) > 0 ||
               parseFloat(parentRow.bayut_net) > 0 ||
               parseFloat(parentRow.bayut_listings) > 0 ||
               parseFloat(parentRow.bayut_leads) > 0;
      } else {
        const deals = parseFloat(parentRow[`${leadSource}_deals`]) || 0;
        const value = parseFloat(parentRow[`${leadSource}_value`]) || 0;
        const commission = parseFloat(parentRow[`${leadSource}_commission`]) || 0;
        const net = parseFloat(parentRow[`${leadSource}_net`]) || 0;
        const listings = parseFloat(parentRow[`${leadSource}_listings`]) || 0;
        const leads = parseFloat(parentRow[`${leadSource}_leads`]) || 0;

        return deals > 0 || value > 0 || commission > 0 || net > 0 || listings > 0 || leads > 0;
      }
    });

    console.log(`Available lead sources for ${parentId}:`, availableLeadSources);

    availableLeadSources.forEach(leadSource => {
      let portalRow: any = {
        parentId: parentId,
        portal: leadSource,
        portalName: this.getLeadSourceName(leadSource),
        isLeadSourceRow: true,
        portalClass: 'other-portal',
        portalIcon: 'mdi mdi-source-branch'
      };

      if (leadSource === 'pf') {
        portalRow.listings = parseFloat(parentRow.property_finder_listings) || 0;
        portalRow.leads = parseFloat(parentRow.property_finder_leads) || 0;
        portalRow.sales_count = parseFloat(parentRow.property_finder_deals) || 0;
        portalRow.purchase_price = parseFloat(parentRow.property_finder_value) || 0;
        portalRow.commission_amount = parseFloat(parentRow.property_finder_commission) || 0;
        portalRow.net_indus = parseFloat(parentRow.property_finder_net) || 0;
        portalRow.listing_cost = parseFloat(parentRow.property_finder_cost) || 0;
        portalRow.credit_used = parseFloat(parentRow.property_finder_credit_used) || 0;
        portalRow.addition = parseFloat(parentRow.property_finder_cost) || 0;
        portalRow.gross_commission = parseFloat(parentRow.property_finder_commission) || 0;
        portalRow.agent_amount = parseFloat(parentRow.property_finder_commission) || 0;
        portalRow.profitability = parseFloat(parentRow.property_finder_net) || 0;
        portalRow.portalClass = 'property-finder';
        portalRow.portalIcon = 'mdi mdi-home';
      } else if (leadSource === 'by') {
        portalRow.listings = parseFloat(parentRow.bayut_listings) || 0;
        portalRow.leads = parseFloat(parentRow.bayut_leads) || 0;
        portalRow.sales_count = parseFloat(parentRow.bayut_deals) || 0;
        portalRow.purchase_price = parseFloat(parentRow.bayut_value) || 0;
        portalRow.commission_amount = parseFloat(parentRow.bayut_commission) || 0;
        portalRow.net_indus = parseFloat(parentRow.bayut_net) || 0;
        portalRow.listing_cost = parseFloat(parentRow.bayut_cost) || 0;
        portalRow.credit_used = parseFloat(parentRow.bayut_credit_used) || 0;
        portalRow.addition = parseFloat(parentRow.bayut_cost) || 0;
        portalRow.gross_commission = parseFloat(parentRow.bayut_commission) || 0;
        portalRow.agent_amount = parseFloat(parentRow.bayut_commission) || 0;
        portalRow.profitability = parseFloat(parentRow.bayut_net) || 0;
        portalRow.portalClass = 'bayut';
        portalRow.portalIcon = 'mdi mdi-web';
      } else {

        portalRow.listings = parseFloat(parentRow[`${leadSource}_listings`]) || 0;
        portalRow.leads = parseFloat(parentRow[`${leadSource}_leads`]) || 0;
        portalRow.sales_count = parseFloat(parentRow[`${leadSource}_deals`]) || 0;
        portalRow.purchase_price = parseFloat(parentRow[`${leadSource}_value`]) || 0;
        portalRow.commission_amount = parseFloat(parentRow[`${leadSource}_commission`]) || 0;
        portalRow.net_indus = parseFloat(parentRow[`${leadSource}_net`]) || 0;
        portalRow.listing_cost = parseFloat(parentRow[`${leadSource}_cost`]) || 0;
        portalRow.credit_used = parseFloat(parentRow[`${leadSource}_credit_used`]) || 0;
        portalRow.addition = parseFloat(parentRow[`${leadSource}_cost`]) || 0;
        portalRow.gross_commission = parseFloat(parentRow[`${leadSource}_commission`]) || 0;
        portalRow.agent_amount = parseFloat(parentRow[`${leadSource}_commission`]) || 0;
        portalRow.profitability = parseFloat(parentRow[`${leadSource}_net`]) || 0;
      }

      this.portalRows.push(portalRow);
    });
  }

  getPortalRows(parentId: string): any[] {
    return this.portalRows.filter(row => row.parentId === parentId);
  }

  processListingData() {
    if (!this.listing_data || !this.leadSourceMapping) return;

    if (this.listing_data.length > 0) {
      const firstRow = this.listing_data[0];
      console.log('First row keys:', Object.keys(firstRow));

      const dealFields = Object.keys(firstRow).filter(key => key.endsWith('_deals') && key !== 'total_deals');
      console.log('Deal fields found:', dealFields);

      dealFields.forEach(field => {
        const leadSource = field.replace('_deals', '');
        const deals = parseFloat(firstRow[field]) || 0;
        if (deals > 0) {
          console.log(`${leadSource}: ${deals} deals`);
        }
      });
    }



    const processedData: any[] = [];

    this.listing_data.forEach((item: any) => {
      console.log('Adding portal row:', item.portal, item);
      processedData.push(item);
    });

    const leadSourceDataMap: any = {};
    this.listing_data.forEach((portalRow: any, index: number) => {

      Object.keys(this.leadSourceMapping).forEach(leadSource => {

        if (leadSource === 'pf' || leadSource === 'by') return;

        let deals = parseFloat(portalRow[`${leadSource}_deals`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_deals`]) || 0;
        let value = parseFloat(portalRow[`${leadSource}_value`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_value`]) || 0;
        let commission = parseFloat(portalRow[`${leadSource}_commission`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_commission`]) || 0;
        let net = parseFloat(portalRow[`${leadSource}_net`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_net`]) || 0;
        let listings = parseFloat(portalRow[`${leadSource}_listings`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_listings`]) || 0;
        let leads = parseFloat(portalRow[`${leadSource}_leads`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_leads`]) || 0;
        let cost = parseFloat(portalRow[`${leadSource}_cost`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_cost`]) || 0;
        let creditUsed = parseFloat(portalRow[`${leadSource}_credit_used`]) || parseFloat(portalRow[`${leadSource.toUpperCase()}_credit_used`]) || 0;


        if (portalRow.portal === leadSource) {
          deals = parseFloat(portalRow.sales_count) || 0;
          value = parseFloat(portalRow.purchase_price) || 0;
          commission = parseFloat(portalRow.commission_amount) || 0;
          net = parseFloat(portalRow.net_indus) || 0;
          listings = parseFloat(portalRow.listings) || 0;
          leads = parseFloat(portalRow.leads) || 0;
          cost = parseFloat(portalRow.listing_cost) || 0;
          creditUsed = parseFloat(portalRow.credit_used) || 0;
        }

        if (deals > 0 || value > 0 || commission > 0 || net > 0 || listings > 0 || leads > 0) {
          console.log(`Found data for ${leadSource} in portal ${portalRow.portal}:`, {
            deals, value, commission, net, listings, leads, cost, creditUsed
          });

          if (!leadSourceDataMap[leadSource]) {
            leadSourceDataMap[leadSource] = {
              deals: 0, value: 0, commission: 0, net: 0,
              listings: 0, leads: 0, cost: 0, creditUsed: 0
            };
          }

          const oldDeals = leadSourceDataMap[leadSource].deals;
          leadSourceDataMap[leadSource].deals = Math.max(leadSourceDataMap[leadSource].deals, deals);
          leadSourceDataMap[leadSource].value = Math.max(leadSourceDataMap[leadSource].value, value);
          leadSourceDataMap[leadSource].commission = Math.max(leadSourceDataMap[leadSource].commission, commission);
          leadSourceDataMap[leadSource].net = Math.max(leadSourceDataMap[leadSource].net, net);
          leadSourceDataMap[leadSource].listings = Math.max(leadSourceDataMap[leadSource].listings, listings);
          leadSourceDataMap[leadSource].leads = Math.max(leadSourceDataMap[leadSource].leads, leads);
          leadSourceDataMap[leadSource].cost = Math.max(leadSourceDataMap[leadSource].cost, cost);
          leadSourceDataMap[leadSource].creditUsed = Math.max(leadSourceDataMap[leadSource].creditUsed, creditUsed);
        }
      });
    });

    Object.keys(leadSourceDataMap).forEach(leadSource => {
      const data = leadSourceDataMap[leadSource];
      console.log(`Creating lead source row for ${leadSource}:`, data);

      if (data.deals > 0 || data.value > 0 || data.commission > 0 || data.net > 0 || data.listings > 0 || data.leads > 0) {
        const addit = data.cost * 0.25;
        const addit_2 = addit + data.cost;
        const percent_profit = (addit_2 > 0) ? (data.net / addit_2) * 100 : 0;
        const profitability = data.net - addit_2;
        const agent_amount = data.commission - data.net;

        const leadSourceRow = {
          portal: leadSource,
          portalName: this.getLeadSourceName(leadSource),
          isLeadSourceRow: true,
          portalClass: 'other-portal',
          portalIcon: 'mdi mdi-source-branch',
          listings: data.listings,
          credit_used: data.creditUsed,
          listing_cost: data.cost,
          leads: data.leads,
          sales_count: data.deals,
          purchase_price: data.value,
          commission_amount: data.commission,
          gross_commission: data.commission,
          agent_amount: agent_amount,
          net_indus: data.net,
          addition: addit_2,
          profitability: profitability,
          percent_profit: percent_profit
        };

        processedData.push(leadSourceRow);
      }
    });

    let totalDealsInProcessed = 0;
    let totalValueInProcessed = 0;
    let totalCommissionInProcessed = 0;

    processedData.forEach(row => {
      totalDealsInProcessed += parseFloat(row.sales_count) || 0;
      totalValueInProcessed += parseFloat(row.purchase_price) || 0;
      totalCommissionInProcessed += parseFloat(row.commission_amount) || 0;
    });

    let originalTotalDeals = 0;
    let originalTotalValue = 0;
    let originalTotalCommission = 0;

    this.listing_data.forEach((row: any) => {
      originalTotalDeals += parseFloat(row.sales_count) || 0;
      originalTotalValue += parseFloat(row.purchase_price) || 0;
      originalTotalCommission += parseFloat(row.commission_amount) || 0;
    });
    this.listing_data = processedData;
    this.calculateTotals();
  }


    getListingData() {
    this.loader = true;
    let sendData: any = {
      mode: 'agent_listing_data',
      agent: this.agent_details.userID,
      email: this.agent_details.email
    }

    if (this.agent_details.dateFilter && this.agent_details.dateFilter.start_date && this.agent_details.dateFilter.end_date) {
      sendData.start_date = this.agent_details.dateFilter.start_date;
      sendData.end_date = this.agent_details.dateFilter.end_date;
    }

    if (this.agent_details.fy) {
      sendData.fy = this.agent_details.fy;
    }

    this.read.listingDataAPI(sendData).subscribe({
      complete: () => { },
              next: (res) => {
          this.loader = false;
          if (res.status == 'success') {
            console.log('API Response:', res);
            this.listing_data = res.items

            if (res.lead_source_mapping) {
              this.leadSourceMapping = res.lead_source_mapping;
            }

            console.log('\n=== DYNAMIC FIELDS ANALYSIS ===');
            if (this.listing_data && this.listing_data.length > 0) {
              const firstRow = this.listing_data[0];
              console.log('Sample row keys:', Object.keys(firstRow));

              const dynamicFields = Object.keys(firstRow).filter(key =>
                key.includes('_deals') || key.includes('_value') || key.includes('_commission')
              );
              console.log('Dynamic fields found:', dynamicFields);

              dynamicFields.forEach(field => {
                console.log(`${field}:`, firstRow[field]);
              });
            }

            this.processListingData()
          }
        }
    });
  }

  calculateTotals() {
    this.totalListingsCost = 0;
    this.totalAddition = 0;
    this.totalListings = 0;
    this.totalCreditsUsed = 0;
    this.totalLeads = 0;
    this.totalDeals = 0;
    this.totalValue = 0;
    this.totalCommission = 0;
    this.totalGross = 0;
    this.totalAgentAmount = 0;
    this.totalNetIndus = 0;
    this.totalProfitability = 0;
    this.totalPropertyFinderListings = 0;
    this.totalBayutListings = 0;

    this.listing_data.forEach((item: { listing_cost: any; addition: any; listings: any; credit_used: any; leads: any; sales_count: any; purchase_price: any; commission_amount: any; gross_commission: any; agent_amount: any; net_indus: any; profitability: any; portal: any; }) => {
      this.totalListingsCost += parseFloat(item.listing_cost);
      this.totalAddition += parseFloat(item.addition);
      this.totalListings += parseFloat(item.listings);
      this.totalCreditsUsed += parseFloat(item.credit_used);
      this.totalLeads += parseFloat(item.leads);
      this.totalDeals += parseFloat(item.sales_count);
      this.totalValue += parseFloat(item.purchase_price);
      this.totalCommission += parseFloat(item.commission_amount);
      this.totalGross += parseFloat(item.gross_commission);
      this.totalAgentAmount += parseFloat(item.agent_amount);
      this.totalNetIndus += parseFloat(item.net_indus);
      this.totalProfitability += parseFloat(item.profitability);

      if (item.portal === 'pf') {
        this.totalPropertyFinderListings += parseFloat(item.listings);
      } else if (item.portal === 'by') {
        this.totalBayutListings += parseFloat(item.listings);
      }
    });
  }


  closeNicely() {
    console.log('Close button clicked!');
    this.selRef.close(this.next_page_reload)
  }

  ngOnDestroy() { this.sub.unsubscribe(); }
}
