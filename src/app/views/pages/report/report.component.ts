import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../_services/read.service';

@Component({
    selector: 'app-report',
    templateUrl: './report.component.html',
    styleUrls: ['./report.component.scss']
})
export class ReportComponent implements OnInit {

    public monthlySalesChartOptions: any = {};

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


    constructor(public read:ReadService) { }

    ngOnInit(): void {

        this.read.checkPermiss('report')
        this.monthlySalesChartOptions = this.getMonthlySalesChartOptions(this.obj);



    }

    getMonthlySalesChartOptions(obj: any) {
        return {
            series: [{
                name: 'sales',
                data: [58333333]
            },
            {
                name: 'Budget',
                data: [98333333, 98333333, 98333333, 123333333, 123333333, 123333333, 73333333, 73333333, 73333333, 195000000, 195000000, 195000000]
            }
            ],
            chart: {
                type: 'bar',
                height: '368',
                parentHeightOffset: 0,
                foreColor: obj.bodyColor,
                background: obj.cardBg,
                toolbar: {
                    show: false
                },
            },
            colors: [obj.primary,obj.warning],
            fill: {
                opacity: .9
            },
            grid: {
                padding: {
                    bottom: -4
                },
                borderColor: obj.gridBorder,
                xaxis: {
                    lines: {
                        show: true
                    }
                }
            },
            xaxis: {
                type: 'datetime',
                categories: ['01/01/2023', '02/01/2023', '03/01/2023', '04/01/2023', '05/01/2023', '06/01/2023', '07/01/2023', '08/01/2023', '09/01/2023', '10/01/2023', '11/01/2023', '12/01/2023'],
                axisBorder: {
                    color: obj.gridBorder,
                },
                axisTicks: {
                    color: obj.gridBorder,
                },
            },
            yaxis: {
                title: {
                    text: 'Number of Sales',
                    style: {
                        size: 9,
                        color: obj.muted
                    }
                },
                labels: {
                    offsetX: 0,
                },
            },
            legend: {
                show: true,
                position: "top",
                horizontalAlign: 'center',
                fontFamily: obj.fontFamily,
                itemMargin: {
                    horizontal: 8,
                    vertical: 0
                },
            },
            stroke: {
                width: 0
            },
            dataLabels: {
                enabled: true,
                style: {
                    fontSize: '10px',
                    fontFamily: obj.fontFamily,
                },
                // offsetY: -57
            },
            plotOptions: {
                bar: {
                    columnWidth: "50%",
                    borderRadius: 4,
                    dataLabels: {
                        position: 'center',
                        orientation: 'vertical'                        
                    }
                },
            }
        }
    }




}
