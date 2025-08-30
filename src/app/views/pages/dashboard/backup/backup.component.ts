import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';


@Component({
    selector: 'app-backup',
    templateUrl: './backup.component.html',
    styleUrls: ['./backup.component.scss']
})
export class BackupComponent implements OnInit {

    private sub: Subscription = new Subscription();

    loader: boolean = false
    next_page_reload: any = ''
    total_used: any = 0
    customer_used: any = 0
    employee_used: any = 0
    deal_used: any = 0
    deal_percent: any = 0
    customer_percent: any = 0
    employee_percent: any = 0
    invoice_used: any = 0
    attachment_used: any = 0
    attachment_percent: any = 0
    invoice_percent: any = 0
    backLoader: boolean = false

    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<BackupComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {


        this.backupData()

    }

    ngOnInit(): void {



    }




    backupData() {
        this.loader = true;
        let sendData = {
            mode: 'get_backup_data'
        }
        this.read.SettingsAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {

                    this.total_used = res.total
                    this.customer_used = res.customer_total
                    this.employee_used = res.employee_total
                    this.invoice_used = res.invoice_total
                    this.attachment_used = res.attachments_total
                    this.deal_used = res.deal_total

                    this.deal_percent = ((this.deal_used / this.total_used) * 100).toFixed(0)
                    this.customer_percent = ((this.customer_used / this.total_used) * 100).toFixed(0)
                    this.employee_percent = ((this.employee_used / this.total_used) * 100).toFixed(0)
                    this.attachment_percent = ((this.attachment_used / this.total_used) * 100).toFixed(0)
                    this.invoice_percent = ((this.invoice_used / this.total_used) * 100).toFixed(0)

                }
            }
        });
    }


    backupNow() {
        this.backLoader = true;
        this.read.backupAPI().subscribe({
            complete: () => { },
            next: (res) => {
                this.backLoader = false;
                if (res.status == 'success') {



                }
            }
        });
    }


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
