import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';
import { AdddatatypeComponent } from '../../daterange/adddatatype/adddatatype.component';




@Component({
    selector: 'app-addtobucket',
    templateUrl: './addtobucket.component.html',
    styleUrls: ['./addtobucket.component.scss']
})
export class AddtobucketComponent implements OnInit {

    private sub: Subscription = new Subscription();
    loader: boolean = false
    next_page_reload: any = ''
    selected_tasks: any = []
    current_data: any = {}
    selected_bucket: any = null
    bucket_list: any = []

    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        public route: ActivatedRoute,
        private router: Router,
        private selRef: MatDialogRef<AddtobucketComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

    }

    ngOnInit(): void {


        if (this.data.selected_tasks) {
            this.selected_tasks = this.data.selected_tasks
        }
        this.getAssetData()

    }

    getAssetData() {
        let fields = new Array('bucket');
        this.read.assetList(fields)
            .subscribe({
                next: (res) => {
                    if (res.status == 'success') {
                        this.bucket_list = res.data_out.bucket;
                    }
                }
            });
    }


    setBucket(bucket: any) {
        this.selected_bucket = bucket.slug
        console.log(this.selected_bucket)
    }


    submitSave() {
        this.loader = false
        let sendData = { mode: 'add_to_bucket', task: JSON.stringify(this.selected_tasks), bucket: this.selected_bucket }
        this.read.TaskAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    this.next_page_reload = 'success'
                    this.closeNicely()
                }
            }
        });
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


    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }



    ngOnDestroy() { this.sub.unsubscribe(); }


}
