import { Component, OnInit, Inject, HostListener } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';
import { TaskaddComponent } from '../taskadd/taskadd.component';
import { ActivatedRoute, Router } from '@angular/router';
import { TransferComponent } from '../transfer/transfer.component';




@Component({
    selector: 'app-viewtask',
    templateUrl: './viewtask.component.html',
    styleUrls: ['./viewtask.component.scss']
})
export class ViewtaskComponent implements OnInit {

    private sub: Subscription = new Subscription();


    priority: any = 'low'
    loader: boolean = false
    next_page_reload: any = ''
    complexity_list: any = []
    taskID: any = ''
    current_data: any = {}
    comment: any = '';
    task_data: any = {}
    assign_by: any = {}
    added_by: any = {}
    utb_data: any = {}
    modified_by: any = {}
    doc_reloader: any = ''
    postLoader: boolean = false
    CU: any = {}
    show_sub_comment: any = null
    comments_list: any = []
    tab_mode: any = 'list'
    tag_list: any = []
    selected_user: any;
    minLengthTerm: any = 1
    assign_history: any = []
    utb_list: any = []
    assign_list: any = []
    current_tab: any = 'basic'

    constructor(
        public generalService: GeneralService,
        public read: ReadService,
        public mdialog: MatDialog,
        private router: Router,
        public route: ActivatedRoute,
        private selRef: MatDialogRef<ViewtaskComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

    }

    ngOnInit(): void {




        this.complexity_list = this.generalService.complexityList()

        if (this.data.current_data) {
            this.current_data = this.data.current_data
            this.taskID = this.current_data.id
            this.getTaskData('')
        }


    }

    getTaskData(shout: any) {
        if (shout != 'silent') {
            this.loader = true
        }
        let sendData = { mode: 'view_task', id: this.taskID }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    this.task_data = res.task_data
                    this.assign_by = res.assign_by
                    this.added_by = res.added_by
                    this.modified_by = res.modified_by
                    this.utb_data = res.utb_data
                    this.comments_list = res.comments
                    this.tag_list = res.tag_list
                    this.utb_list = res.task_utb
                    this.assign_list = res.task_assign
                    this.assign_history = res.assign_history
                    this.CU = res.CU
                }
            }
        });
    }

    docCheck(event: any) {
        if (event == 'success') {
            this.doc_reloader = Date.now()

        }
    }

    submitComment(comment: any, mode: any, id: any) {
        if (comment.length >= 2) {
            this.postLoader = false
            let sendData = { mode: mode, id: id, comment: comment }
            this.read.TaskAPI(sendData).subscribe({
                complete: () => { },
                next: (res) => {
                    this.postLoader = false;
                    if (res.status == 'success') {
                        this.next_page_reload = 'success'
                        this.getTaskData('silent')
                    }
                }
            });
        }
    }


    editTask() {
        let sendData: any = { action: 'edit', current_data: this.task_data }
        const dialogRef = this.mdialog.open(TaskaddComponent, {
            disableClose: true,
            data: sendData,
            width: '600px',
            position: { bottom: 0 + 'px', right: 0 + 'px' },
            closeOnNavigation: true,
            panelClass: 'regular-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.next_page_reload = 'success'
                this.getTaskData('silent')
            }
        });
    }

    transferOpen() {
        let sendData: any = { current_data: this.task_data }
        const dialogRef = this.mdialog.open(TransferComponent, {
            disableClose: true,
            data: sendData,
            width: '400px',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result == 'success') {
                this.next_page_reload = 'success'
                this.getTaskData('silent')
            }
        });
    }

    removeTag(user: any) {

        this.postLoader = false
        let sendData = { mode: 'remove_tag', id: user.id }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.postLoader = false;
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.getTaskData('silent')
                }
            }
        });

    }

    removeutb(utb_item: any) {
        this.postLoader = false
        let sendData = { mode: 'remove_utb', id: utb_item.id }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.postLoader = false;
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.getTaskData('silent')
                }
            }
        });
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }


    @HostListener('document:keydown.escape', ['$event']) // Listen to the escape key press
    handleEscape(): void {
        this.closeNicely()
    }


    changeTab(tab: any) {
        this.current_tab = tab
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
