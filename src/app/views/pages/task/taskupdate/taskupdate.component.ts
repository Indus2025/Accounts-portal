import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';
import { MatSnackBar } from '@angular/material/snack-bar';


@Component({
    selector: 'app-taskupdate',
    templateUrl: './taskupdate.component.html',
    styleUrls: ['./taskupdate.component.scss']
})
export class TaskupdateComponent implements OnInit {

    private sub: Subscription = new Subscription();

    next_page_reload: any = ''
    submitLoader: boolean = false;
    taskID: any = ''
    current_data: any = {}
    current_percent: any = ''
    current_status: any = ''
    task_data: any = {}
    comment: any = ''
    percent_color: any = 'dark'
    task_start_date: any = ''
    task_finish_date: any = ''
    required_time: any = null
    required_time_date: any = null
    required_time_unit: any = ''


    constructor(
        public generalService: GeneralService,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<TaskupdateComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any,
        private snackbar: MatSnackBar,
    ) {




    }

    ngOnInit(): void {

        this.current_data = this.data.current_data
        this.task_data = this.data.task_data
        this.taskID = this.task_data.id
        this.current_status = this.data.status
        this.comment = this.data.comment
        this.setStatus(this.current_status)


    }




    addSubmit() {
        this.submitLoader = true;
        let sendData = {
            id: this.taskID, mode: 'update_task', status: this.current_status,
            percentage: this.current_percent,
            comment: this.comment, start_date: this.task_start_date, finish_date: this.task_finish_date
        }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.submitLoader = false;
                if (res.status == 'success') {
                    this.read.alertMe('Done', 'data updated succesfully!', 'success')
                    this.selRef.close('success');
                }
            }
        });
    }


    setPercent(percent: any) {
        if (percent == 100) {
            this.current_status = 'DONE'
        }
        if (percent <= 100) {
            this.current_percent = percent
        } else {
            this.current_percent = 100
        }
        this.percent_color = this.generalService.colorTest(this.current_percent)
    }
    setStatus(status: any) {
        this.current_status = status
        if (this.current_status == 'DONE') {
            this.current_percent = 100
        } else {
            this.current_percent = 0
        }
        this.percent_color = this.generalService.colorTest(this.current_percent)
    }

    setDate(date: any, type: any) {
        let is_future = this.read.checkDateTimePast(date)

        if (!is_future) {
            if (type == 'finish_date') {
                this.task_finish_date = date.replace("T", " ");
            }
            if (type == 'start_date') {
                this.task_start_date = date.replace("T", " ");
            }
        } else {
            if (type == 'finish_date') {
                this.task_finish_date = '';
            }
            if (type == 'start_date') {
                this.task_start_date = '';
            }
            this.snackbar.open('Invalid Date, You cannot select a date in future', 'OK');
        }
        let hh = this.read.check2Date(this.task_start_date, this.task_finish_date)
        if (!hh && this.task_start_date != '' && this.task_finish_date != '') {
            this.snackbar.open('Invalid Date, Task start date is greater than finish date ', 'OK');
        }
    }



    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
