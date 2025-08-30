import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';





@Component({
    selector: 'app-viewbox',
    templateUrl: './viewbox.component.html',
    styleUrls: ['./viewbox.component.scss']
})
export class ViewboxComponent implements OnInit {

    private sub: Subscription = new Subscription();
    leadID: any = ''
    next_page_reload: any = ''

    constructor(
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        public mdialog: MatDialog,
        private selRef: MatDialogRef<ViewboxComponent>,
        @Inject(MAT_DIALOG_DATA) public input_data: any
    ) {



    }

    ngOnInit(): void {

        if (this.input_data.leadID) {
            this.leadID = this.input_data.leadID
            console.log(this.leadID)
        }

    }



    detectChange(status: any) {
        if (status == 'success') {
            this.leadID = null
            this.leadID = this.input_data.leadID
            this.next_page_reload = 'success'
        }
    }





    closeNicely() {

        this.selRef.close(this.next_page_reload)

    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
