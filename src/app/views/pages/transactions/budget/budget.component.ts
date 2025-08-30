import { Component, OnInit, Input } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';

@Component({
    selector: 'app-budget',
    templateUrl: './budget.component.html',
    styleUrls: ['./budget.component.scss']
})
export class BudgetComponent implements OnInit {

    @Input() commission: any;
    @Input() reload: any
    final_actual_profit: any = 0

    public pieChartOptions: any = {};
    obj = {
        primary: "#6571ff",
        secondary: "#7987a1",
        success: "#05a34a",
        info: "#66d1d1",
        warning: "#fbbc06",
        danger: "#ff3366",
        light: "#e9ecef",
        dark: "#060c17",
        muted: "#7987a1",
        gridBorder: "rgba(77, 138, 240, .15)",
        bodyColor: "#000",
        cardBg: "#fff",
        fontFamily: "'Roboto', Helvetica, sans-serif"
    }
    indus_net: any = 0
    personal_staff: any = 0
    ads_marketing: any = 0
    other_operations: any = 0


    constructor(
        public read: ReadService
    ) { }

    ngOnInit(): void {

        this.final_actual_profit = this.commission
        this.indus_net = this.read.decodePercentage(30, this.final_actual_profit)
        this.personal_staff = this.read.decodePercentage(35, this.final_actual_profit)
        this.ads_marketing = this.read.decodePercentage(20, this.final_actual_profit)
        this.other_operations = this.read.decodePercentage(15, this.final_actual_profit)
        this.pieChartOptions = this.getPieChartOptions(this.obj);
    }


    /**
    * Pie chart options
    */
    getPieChartOptions(obj: any) {
        return {
            series: [parseInt(this.indus_net), parseInt(this.personal_staff), parseInt(this.ads_marketing), parseInt(this.other_operations)],
            chart: {
                width: '600',
                height: '300',
                type: "pie",
                foreColor: obj.bodyColor,
                background: obj.cardBg,
                toolbar: {
                    show: true
                },

            },
            colors: [obj.primary, obj.warning, obj.danger, obj.info, obj.secondary],
            labels: ['Indus Profit', 'Personal Staff Exp.', 'Ads & Marketing', 'Other Operational Exp.'],
            stroke: {
                colors: ['rgba(0,0,0,0)']
            },
            legend: {
                show: false,
                position: "bottom",
                horizontalAlign: 'center',
                fontFamily: obj.fontFamily,
                itemMargin: {
                    horizontal: 8,
                    vertical: 5
                },
                markers: {
                    width: 15,
                    height: 15,
                    radius: 2,
                    customHTML: undefined,
                    onClick: undefined,
                    offsetX: 0,
                    offsetY: 0
                }

            },
            dataLabels: {
                enabled: false
            }

        }
    };



}
