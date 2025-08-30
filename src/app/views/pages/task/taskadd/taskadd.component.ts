import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';
import { MatSnackBar } from '@angular/material/snack-bar';
import { AdddatatypeComponent } from '../../daterange/adddatatype/adddatatype.component';
import { ActivatedRoute, Router } from '@angular/router';


@Component({
    selector: 'app-taskadd',
    templateUrl: './taskadd.component.html',
    styleUrls: ['./taskadd.component.scss']
})
export class TaskaddComponent implements OnInit {

    private sub: Subscription = new Subscription();


    id: any = ''
    mode: any = 'add';
    action: any = 'add';
    loader: boolean = false
    next_page_reload: any = ''
    taskAdd: FormGroup;
    complexity_list: any = []
    submitLoader: boolean = false;
    taskID: any = ''
    current_data: any = {}
    comment: any = '';
    required_time: any = null
    required_time_date: any = null
    emp_list: any = []
    date_: any = ''
    task_date: any = ''
    tag_list: any = []
    bucket_list: any = []
    utb_list: any = []
    assignees: any = []
    assign_list: any = []
    CU: any = {}
    default_priority: any = ''
    default_complexity: any = ''
    due_date:any=''

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        private router: Router,
        private route: ActivatedRoute,
        public mdialog: MatDialog,
        private snackbar: MatSnackBar,
        public generalService: GeneralService,
        private selRef: MatDialogRef<TaskaddComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {



    }

    ngOnInit(): void {



        this.mode = this.data.mode
        this.action = this.data.action
        this.CU = this.data.CU
        this.getAssetData();
        this.complexity_list = this.generalService.complexityList()

        this.date_ = ''

        if (this.action == 'add') {
            let ff = new Date();
            this.date_ = this.read.convertDate(ff, 'YYYY-MM-DD', 'YYYY-MM-DD')
            this.task_date = this.date_
            this.due_date = this.date_
            this.default_priority = 'low'
            this.default_complexity = 'easy'
            this.assignees = this.CU.userID
        }
        if (this.data.current_data) {
            this.current_data = this.data.current_data
            if (this.action == 'edit') {
                this.taskID = this.current_data.id
                this.task_date = this.current_data.task_date
                this.due_date = this.current_data.due_date
                this.default_priority = this.current_data.priority
                this.assignees = this.current_data.assignee
                this.default_complexity = this.current_data.complexity
            }
            this.getTagsList()
        }
        this.comment = this.current_data.comment
        this.taskAdd = this.formBuilder.group({
            title: [this.current_data.title, [Validators.required]],
            task_date: [this.task_date],
            tag: [],
            due_date: [this.due_date],
            comment: [this.comment, [Validators.required]],
            priority: [this.default_priority, [Validators.required]],
            complexity: [this.default_complexity],
            assignee: [this.assignees],
            utb: [],
            bucket: [this.current_data.bucket],

        });



    }



    get UF() { return this.taskAdd.controls; }

    addSubmit() {

        if (this.taskAdd.invalid) { this.snackbar.open('incomplete task details', 'OK'); return; }
        this.submitLoader = true;

        let sendData = {
            taskID: this.taskID, mode: 'add-task', due_date: this.UF?.['due_date'].value,
            title: this.UF?.['title'].value, complexity: this.UF?.['complexity'].value,
            priority: this.UF?.['priority'].value, comment: this.UF?.['comment'].value,
            utb: this.UF?.['utb'].value, assignee: this.UF?.['assignee'].value,
            task_date: this.UF?.['task_date'].value, action: this.action, tag: this.UF?.['tag'].value, bucket: this.UF?.['bucket'].value
        }

        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.submitLoader = false;
                if (res.status == 'success') {
                    this.read.alertMe('Done', 'data updated succesfully!', 'success')
                    this.next_page_reload = 'success'
                    this.closeNicely()
                }
            }
        });

    }

    getAssetData() {
        let fields = new Array('employees', 'bucket');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.emp_list = res.data_out.employees;
                        this.bucket_list = res.data_out.bucket
                        this.CU = res.CU
                        this.setAssignee(this.CU.userID)
                    }
                }
            });
    }

    getTagsList() {
        let send = { mode: 'tag_list', taskID: this.taskID };
        this.read.TaskAPI(send)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.tag_list = res.tag_list
                        this.utb_list = res.utb_list
                        this.assign_list = res.assign_list
                        let extractedArray: string[] = this.tag_list.map((obj: { userID: any; }) => obj.userID);
                        let extractedUTBArray: string[] = this.utb_list.map((obj: { userID: any; }) => obj.userID);
                        this.UF?.['tag'].patchValue(extractedArray)
                        this.UF?.['utb'].patchValue(extractedUTBArray)
                    }
                }
            });
    }



    calculateETA(unit: any, ETA_value: any) {

        let baseTime: Date = new Date();
        this.required_time = ETA_value + ' ' + unit
        this.required_time_date = this.generalService.calculateExactTime(baseTime, ETA_value, unit)
    }


    createNew(type: any) {
        let sendData = { type: type }
        const dialogRef = this.mdialog.open(AdddatatypeComponent, {
            disableClose: true,
            data: sendData,
            width: '60vw',
            maxHeight: '70vh',
            minHeight: '500px',
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            this.getAssetData()
        });
    }

    setAssignee(event: any) {
        this.assignees = event
    }



    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }





    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
