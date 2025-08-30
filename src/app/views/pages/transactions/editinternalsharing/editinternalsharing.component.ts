import { Component, OnInit, Inject, } from '@angular/core';
import { FormGroup } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { AddinternaluserComponent } from '../../customers/addinternaluser/addinternaluser.component';


@Component({
    selector: 'app-editinternalsharing',
    templateUrl: './editinternalsharing.component.html',
    styleUrls: ['./editinternalsharing.component.scss']
})
export class EditinternalsharingComponent implements OnInit {


    private sub: Subscription = new Subscription();
    intForm!: FormGroup;
    loader: boolean = false;
    addLoader: boolean = false;
    dealID: any = '';
    gross_commission: any = 0
    error_obj: any = { status: false }
    agent_percentage_A_A: any = 0
    agent_amount_A_A: any = 0
    indus_percentage_A_I: any = 0
    indus_amount_A_I: any = 0

    agent_array: any = []
    selected_agent: any = ''

    calculated_total_agent_amount: any = 0
    calculated_net_agent_amount: any = 0
    calculated_net_indus_amount: any = 0
    internal_item: any = {}

    internal_agent_list: any = []
    internal_agent_list_bkp: any = []
    searc: boolean = false
    agent_name: any = 'Agent'
    balance: any = 0
    agent_percentage_A_I: any = 0
    agent_amount_A_I: any = 0

    dummy_agents: any = []


    constructor(
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private matDialog: MatDialog,
        private selRef: MatDialogRef<EditinternalsharingComponent>,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
    ) {




    }

    ngOnInit(): void {


        let fff = this.read.checkPermiss('transaction_write')
        console.log(fff)
        this.getAssetData();
        this.getDataforInternalshare();

        this.gross_commission = this.input_data.gross_commission
        this.balance = this.input_data.balance
        // to show sharing info
        this.agent_array = this.input_data.current_agents;
console.log('hide_me')


        if (this.input_data.mode == 'edit') {
            this.internal_item = this.input_data.edit_item;

            this.agent_amount_A_A = this.internal_item.agent_amount_A_A;
            this.agent_percentage_A_A = this.internal_item.agent_percentage_A_A;
            this.indus_amount_A_I = this.internal_item.indus_amount_A_I;
            this.indus_percentage_A_I = this.internal_item.indus_percentage_A_I;
            this.selected_agent = this.internal_item.agent.userID
            this.agent_name = this.internal_item.agent.first_name

            this.balance = parseFloat(this.balance) + parseFloat(this.agent_percentage_A_A)
            this.setPercentage(this.agent_percentage_A_A);
        }


    }



    setPercentage(event: any) {

        if (event <= 100 && event <= this.balance) {
            this.error_obj = { status: false }
            let percentage = event
            this.agent_percentage_A_A = percentage;
            this.agent_amount_A_A = ((percentage * this.gross_commission) / 100)
            this.setIndusPercentage(this.indus_percentage_A_I)
        }
        else {
            this.error_obj = { type: 'agent_percentage', status: true, message: 'Total share percentage exceed.' + ' Available limit is:' + this.balance + "%" }
        }
    }

    setIndusPercentage(event: any) {
        if (event == 0 || !event) {
            this.error_obj = { type: 'indus_percentage', status: false, message: '' }
            let percentage = event
            this.indus_percentage_A_I = percentage;
            this.indus_amount_A_I = ((percentage * this.agent_amount_A_A) / 100)

            this.agent_percentage_A_I = (100 - parseFloat(percentage));
            this.agent_amount_A_I = ((this.agent_percentage_A_I * this.agent_amount_A_A) / 100)

        } else {
            this.error_obj = { type: 'indus_percentage', status: true, message: 'Indus share percentage exceed.' }
        }
    }



    // calculatefrom Indus Percentage & amount
    setAgentPercentage(event: any) {
        if (event == 0 || !event) {
            this.error_obj = { type: 'indus_percentage', status: false, message: '' }
            let percentage = event
            this.agent_percentage_A_I = percentage;
            this.agent_amount_A_I = ((percentage * this.agent_amount_A_A) / 100)

            this.indus_percentage_A_I = 100 - this.agent_percentage_A_I;
            this.indus_amount_A_I = ((this.indus_percentage_A_I * this.agent_amount_A_A) / 100)

        } else {
            this.error_obj = { type: 'indus_percentage', status: true, message: 'Indus share percentage exceed.' }
        }
    }





    selectAgent(event: any) {
        this.selected_agent = event
        this.searc = false
        this.agent_percentage_A_I = event.commission_percentage
    }




    saveTemp() {

        let temp = {
            agent_percentage_A_A: this.agent_percentage_A_A,
            agent_amount_A_A: this.agent_amount_A_A,
            indus_percentage_A_I: this.indus_percentage_A_I,
            indus_amount_A_I: this.indus_amount_A_I,
            agent: { first_name: this.agent_name, userID: this.selected_agent }
        }



        if (this.selected_agent != '' && this.indus_percentage_A_I != '' && this.agent_amount_A_A != '' && this.agent_percentage_A_A != '' && this.indus_amount_A_I != '') {
            this.error_obj = { type: 'incomplete', status: false, message: '' }
            this.selRef.close(temp);
        } else {
            this.error_obj = { type: 'incomplete', status: true, message: 'Please provde all required information' }
        }

    }



    getAssetData() {
        this.loader = true;
        let fields = new Array('internal_agent');
        this.read.assetList(fields)
            .subscribe(res => {
                if (res.status == 'success') {
                    this.internal_agent_list = res.data_out.internal_agent;
                    this.internal_agent_list_bkp = res.data_out.internal_agent;
                }
                this.loader = false;
            },
                err => { this.loader = false; console.log(err); });
    }



    searchAgent(event: any) {
        let search = event.target.value
        if (search.length >= 1) {
            this.searc = true
            this.internal_agent_list = this.internal_agent_list_bkp.filter((location: any) => {
                return location.first_name.toLowerCase().indexOf(search.toLowerCase()) > -1;
            });
        } else { this.internal_agent_list = this.internal_agent_list_bkp; this.searc = false }
    }



    addInternalAgent(mode: any, id: any, step: any) {
        let sendData: any = { from: '' }
        if (mode == 'edit') { sendData = { id: id, from: 'list', step: step } }
        const dialogRef = this.matDialog.open(AddinternaluserComponent, {
            disableClose: true,
            data: sendData,
            width: '50vw',
            // minHeight: '75vh',
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            this.getAssetData();
            if (result == 'success') {

            }
        });
    }

    getDataforInternalshare() {

        let sendData = { mode: 'internal-sharing-data', dealID: this.dealID }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.dummy_agents = res.dummy_agents
                }
            }
        });


    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }







}
