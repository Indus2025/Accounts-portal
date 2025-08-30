import { Component, OnChanges, Input, Output, EventEmitter } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { EditattachmentComponent } from '../../transactions/editattachment/editattachment.component';



@Component({
    selector: 'app-attachlist',
    templateUrl: './attachlist.component.html',
    styleUrls: ['./attachlist.component.scss']
})
export class AttachlistComponent implements OnChanges {

    @Input() default_type: any;
    @Input() id: any;
    @Input() doc_for: any;
    @Input() view_type: any
    @Output() changer: EventEmitter<any> = new EventEmitter();
    @Input() reload: any;

    private sub: Subscription = new Subscription();
    doc_list: any = []
    loader: boolean = false
    next_page_reload: any = '';


    constructor(
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute,
        private mDialog: MatDialog
    ) { }

    ngOnChanges(): void {

        if (this.id) {
            this.readAny();
        }


    }

    readAny() {
        this.loader = true;
        let sendData = { mode: 'doc_list', refID: this.id, for: this.doc_for, type: this.default_type, from: 'lister' };
        this.read.attachmentsApi(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.doc_list = res.list
                }
                this.loader = false;
            }
        });
    }


    editDoc(attachment: any, action: any) {
        let sendData: any = { type: this.default_type, for: this.doc_for, ref: attachment.id, attachment: attachment, edit: action }
        const dialogRef = this.mDialog.open(EditattachmentComponent, {
            disableClose: true,
            data: sendData,
            maxWidth: '98vw',
            minWidth: '97vw',
            closeOnNavigation: true,
            panelClass: 'big-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {

            if (result == 'success') {
                this.next_page_reload = 'success'
                this.changer.emit(this.next_page_reload);
                this.readAny()
            }
        });
    }

    updateAny(data: any) {
        let sendData = data
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.read.alertMe('Done', 'Data updated succesfully!', 'success')
                    this.next_page_reload = 'success'
                    this.changer.emit(this.next_page_reload);
                    this.readAny()
                } else {
                    this.read.alertMe('Error', 'Something went wrong , filed to update!', 'error')
                }
            }
        });
    }
    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
