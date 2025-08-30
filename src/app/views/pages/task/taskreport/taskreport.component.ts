import { Component, OnInit, } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { GeneralService } from '../../../../_services/general.service';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { Subscription } from 'rxjs';
import Chart from 'chart.js/auto';



@Component({
    selector: 'app-taskreport',
    templateUrl: './taskreport.component.html',
    styleUrls: ['./taskreport.component.scss']
})
export class TaskreportComponent implements OnInit {



    private sub: Subscription = new Subscription();
    loader: boolean = false
    status_group: any = []
    total_task: any = 0
    assignee_count: any = 0
    created_count: any = 0
    utb_count: any = 0
    high_count: any = 0
    pending_count: any = 0
    public chart: any;
    chart_loop: any = []
    barChartData: any = []
    days_list: any = []
    final_all: any = []
    final_done: any = []
    barChartDataDone: any = []
    chart_loop_done: any = []
    barChartDataPending: any = []
    chart_loop_pending: any = []
    chart_loop_open: any = []
    final_pending: any = []
    day_list_formatted: any = []
    final_open: any = []
    barChartDataOpen: any = []
    utb_group: any = []
    tag_count: any = 0

    constructor(
        public read: ReadService,
        private router: Router,
        private route: ActivatedRoute,
        public mdialog: MatDialog,
        public generalService: GeneralService

    ) {


    }

    ngOnInit(): void {

        this.taskReport()

    }


    taskReport() {
        let sendData = { mode: 'task-report-single' }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                this.status_group = res.status_group
                this.total_task = res.total
                this.assignee_count = res.assignee_count
                this.created_count = res.created_count
                this.utb_count = res.utb_count
                this.tag_count = res.tag_count
                this.high_count = res.high_count ? res.high_count : 0
                this.pending_count = res.pending_count ? res.pending_count : 0
                this.chart_loop = res.chart_loop
                this.utb_group = res.utb_group
                this.chart_loop = this.chart_loop.reverse()

                this.chart_loop_done = res.chart_loop_done
                this.chart_loop_done = this.chart_loop_done.reverse()

                this.chart_loop_pending = res.chart_loop_pending
                this.chart_loop_pending = this.chart_loop_pending.reverse()

                this.chart_loop_open = res.chart_loop_open
                this.chart_loop_open = this.chart_loop_open.reverse()

                this.days_list = this.getLast15Days()

                this.days_list.forEach((element: any) => {

                    let day_list_formatted_temp = this.read.getFormattedDateShort(element)
                    this.day_list_formatted.push(day_list_formatted_temp)

                    let all = this.chart_loop.find((obj: { date: any; }) => obj.date === element);
                    let done = this.chart_loop_done.find((obj: { date: any; }) => obj.date === element);
                    let pending = this.chart_loop_pending.find((obj: { date: any; }) => obj.date === element);
                    let open = this.chart_loop_open.find((obj: { date: any; }) => obj.date === element);

                    let tempcount_all = 0;
                    if (all) { tempcount_all = all.count }
                    let temp_array_all = { date: element, count: tempcount_all }
                    this.final_all.push(temp_array_all)

                    let tempcount_done = 0;
                    if (done) { tempcount_done = done.count }
                    let temp_array_done = { date: element, count: tempcount_done }
                    this.final_done.push(temp_array_done)

                    let tempcount_pending = 0;
                    if (pending) { tempcount_pending = pending.count }
                    let temp_array_pending = { date: element, count: tempcount_pending }
                    this.final_pending.push(temp_array_pending)

                    let tempcount_open = 0;
                    if (open) { tempcount_open = open.count }
                    let temp_array_open = { date: element, count: tempcount_open }
                    this.final_open.push(temp_array_open)

                });

                this.barChartData = this.final_all.map((item: { count: any }) => item.count);
                this.barChartDataDone = this.final_done.map((item: { count: any }) => item.count);
                this.barChartDataPending = this.final_pending.map((item: { count: any }) => item.count);
                this.barChartDataOpen = this.final_open.map((item: { count: any }) => item.count);


                this.updateChart()

            }
        });
    }


    getLast15Days(): string[] {
        const dates: string[] = [];
        const today: Date = new Date();
        for (let i = 0; i < 7; i++) {
            const date: Date = new Date(today);
            date.setDate(today.getDate() - i);
            const formattedDate: string = date.toISOString().slice(0, 10);
            dates.push(formattedDate);
        }
        return dates.reverse();
    }

    updateChart() {
        if (this.chart) {
            this.chart.destroy();
        }
        this.chart = new Chart("MyChart", {
            type: 'line',
            data: {
                labels: this.day_list_formatted,
                datasets: [
                    {
                        label: "All Tasks",
                        data: this.barChartData
                    },
                    {
                        label: "Finished Tasks",
                        data: this.barChartDataDone,
                        backgroundColor: 'green'
                    },
                    {
                        label: "Unfinished Tasks",
                        data: this.barChartDataPending,
                        backgroundColor: 'orange'
                    },
                    {
                        label: "Working Tasks",
                        data: this.barChartDataOpen,
                        backgroundColor: 'blue'
                    }
                ]
            },

            options: {

                aspectRatio: 2.5,
                responsive: true,
                maintainAspectRatio: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }


    ngOnDestroy() { this.sub.unsubscribe(); }

}
