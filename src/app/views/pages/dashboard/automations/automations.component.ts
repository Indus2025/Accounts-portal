import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { CdkDragDrop, moveItemInArray, transferArrayItem } from '@angular/cdk/drag-drop';
import { GeneralService } from '../../../../_services/general.service';

@Component({
    selector: 'app-automations',
    templateUrl: './automations.component.html',
    styleUrls: ['./automations.component.scss']
})
export class AutomationsComponent implements OnInit {

    private sub: Subscription = new Subscription();

    loader: boolean = false
    next_page_reload: any = ''
    users_list: any = []
    users_list_bkp: any = []
    setting_mode: any = ''
    new_columns: any = []
    cron_list: any = []
    displayedColumns: any = []
    pref_loader: boolean = false
    askto_save: boolean = false
    current_tab: any = 'overall_report'

    constructor(
        public read: ReadService,
        public generalService: GeneralService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<AutomationsComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

        this.setting_mode = this.data.mode

    }

    ngOnInit(): void {

        this.autoData()


    }


    searchList(e: any) {
        let smKey = e.target.value;
        if (smKey.length > 1) {
            this.users_list = this.users_list_bkp.filter((location: any) => {
                return location.fullname.toLowerCase().indexOf(smKey.toLowerCase()) > -1;
            });
        } else { this.users_list = this.users_list_bkp; }
    }


    autoData() {
        this.loader = true
        let sendData = {
            mode: this.setting_mode
        }
        this.read.SettingsAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    if (this.setting_mode == 'automations') {
                        this.users_list = res.list
                        this.users_list_bkp = res.list
                        this.cron_list = res.cron
                    } else if (this.setting_mode == 'table_column') {
                        this.displayedColumns = res.column
                        this.new_columns = res.column
                    }
                }
            }
        });
    }


    changeStatus(id: any, status: any) {
        let sendData = {
            mode: 'update_automation_status', id: id, status: status
        }
        this.updateAnyData(sendData);
    }

    customColumn(event: { checked: any; }, item: any) {
        let key = this.new_columns.indexOf(item)
        if (event.checked) {
            this.new_columns.push(item);
        } else { this.new_columns.splice(key, 1); }
        this.displayedColumns = this.new_columns
        this.askto_save = true;
    }

    columnExist(item: any) {
        let key = this.displayedColumns.indexOf(item)
        if (key >= 0) {
            return true;
        } else { return false; }
    }

    droptoProgress(event: CdkDragDrop<string[]>) {

        if (event.previousContainer === event.container) {
            moveItemInArray(event.container.data, event.previousIndex, event.currentIndex);
            this.askto_save = true;
        } else {
            transferArrayItem(event.previousContainer.data,
                event.container.data,
                event.previousIndex,
                event.currentIndex);
            this.askto_save = true;
        }
    }

    save_preference() {
        this.pref_loader = true;
        let data = { mode: 'save_portal_deal_column', module: 'portal_deal', value: JSON.stringify(this.displayedColumns) };
        this.updateAnyData(data);
    }


    updateAnyData(send: any) {
        this.read.SettingsAPI(send)
            .subscribe({
                complete: () => { this.pref_loader = false; },
                next: (res) => {
                    if (res.status == 'success') {
                        if (this.setting_mode == 'portal_deal') {
                            this.askto_save = false;
                        }
                        if (this.setting_mode == 'automations') {
                            this.users_list = res.list
                        }
                    }
                }
            });
    }


    changeTab(tab: any) {
        this.current_tab = tab
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }


    ngOnDestroy() { this.sub.unsubscribe(); }


}
