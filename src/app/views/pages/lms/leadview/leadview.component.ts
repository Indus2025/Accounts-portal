import { Component, OnInit, Input } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { UpdateleadComponent } from '../updatelead/updatelead.component';

@Component({
    selector: 'app-leadview',
    templateUrl: './leadview.component.html',
    styleUrls: ['./leadview.component.scss']
})
export class LeadviewComponent implements OnInit {


    @Input() id: any;
    @Input() from: any;
    lead_details: any = {}
    loader: boolean = false
    lead_profile: any = {}
    assign_history: any = []
    agent_updates: any = []
    active_assign: any = {}
    agent_data: any = {}
    current_update_history: any = []
    selected_chat: any = ''
    duplicates: any = []

    constructor(
        public read: ReadService,
        private router: Router,
        public mdialog: MatDialog
    ) {



    }

    ngOnInit(): void {
        this.loadView();
    }


    loadView() {
        this.loader = true
        let sendData = { mode: 'leadview', id: this.id }
        this.read.getLMSReadAny(sendData)
            .subscribe({
                complete: () => { },
                next: (res) => {
                    this.loader = false
                    if (res.status == 'success') {
                        this.lead_details = res.lead_data
                        this.lead_profile = res.lead_profile
                        this.assign_history = res.assign_history
                        this.agent_updates = res.agent_updates
                        this.active_assign = res.active_assign
                        this.agent_data = res.agent_data
                        this.duplicates = res.duplicates
                    }
                }
            });

    }

    showRespons(updates: any) {
        this.selected_chat = updates.id
        this.current_update_history = updates.updates
    }

    updateLead() {
        const dialogRef = this.mdialog.open(UpdateleadComponent, {
            disableClose: true,
            hasBackdrop: true,
            data: {},
            width: '450px',
            closeOnNavigation: true,
            position: { top: 10 + 'vh', },
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
        });

    }

}
