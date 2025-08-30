import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { Router } from '@angular/router';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { AddinternalshareComponent } from '../addinternalshare/addinternalshare.component';



@Component({
    selector: 'app-internalshare',
    templateUrl: './internalshare.component.html',
    styleUrls: ['./internalshare.component.scss']
})
export class InternalshareComponent implements OnInit {


    private sub: Subscription = new Subscription();
    dealID: any = '';
    loader: boolean = false;
    dummy_agents: any = []
    property_value: any = 0
    total_commission: any = 0
    gross_commission: any = 0
    saved_agent_array: any = []
    remaining_percent: any = 100
    dummy_agents_length: any = 0
    total_percentage_AA: any = 0
    total_amount_AA: any = 0
    total_amount_AI: any = 0
    total_amount_I: any = 0
    error_obj: any = { status: false }
    current_data: any = []
    mode: any = 'add'
    addLoader: boolean = false
    deal_data: any = ''

    constructor(
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private selRef: MatDialogRef<InternalshareComponent>,
        private router: Router,
        public read: ReadService,
        private matDialog: MatDialog
    ) {


    }

    ngOnInit(): void {

        this.dealID = this.input_data.dealID
        this.deal_data = this.input_data.deal_data
        this.gross_commission = this.input_data.gross_commission
        this.gross_commission = this.gross_commission.toFixed(10)
        this.total_commission = this.input_data.total_commission
        this.property_value = this.input_data.property_value
        this.getDealAgents()

        if (this.input_data.current_data.length > 0) {
            this.mode = 'edit'
        }

    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }


    getDealAgents() {
        let sendData = { mode: 'internal-sharing-data', dealID: this.dealID }
        this.read.generalReadAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.dummy_agents = res.dummy_agents
                    this.dummy_agents_length = res.dummy_agents.length

                    if (this.input_data.current_data) {
                        this.current_data = this.input_data.current_data

                        this.current_data.forEach((element: any) => {

                            let agent_details = this.dummy_agents.filter((person: { agentID: string; }) => person.agentID === element.agent);
                            let indus_percentage = 100 - element.percentage_A_I
                            let amount_AI = ((element.percentage_A_I * element.amount_A) / 100).toFixed(10)
                            let temp = {
                                agent: element.agent,
                                agent_details: agent_details[0],
                                percentage_AA: element.percentage_A_A,
                                amount_AA: element.amount_A,
                                agent_commission: element.agent_commission,
                                agent_commission_amount: element.agent_commission_amount,
                                incentive: element.incentive,
                                incentive_amount: element.incentive_amount,
                                percentage_AI: element.percentage_A_I,
                                amount_AI: amount_AI,
                                percentage_I: indus_percentage,
                                amount_I: element.amount_I,
                                comment:element.comment
                            }
                            this.saved_agent_array.push(temp)

                            this.total_percentage_AA = parseFloat(temp.percentage_AA) + parseFloat(this.total_percentage_AA);
                            this.total_amount_AA = ((this.total_percentage_AA * this.gross_commission) / 100).toFixed(10);

                            this.total_amount_AI = parseFloat(temp.amount_AI) + parseFloat(this.total_amount_AI);
                            this.total_amount_AI = this.total_amount_AI.toFixed(10)

                            this.total_amount_I = parseFloat(element.amount_I) + parseFloat(this.total_amount_I);
                            this.total_amount_I = this.total_amount_I.toFixed(10)

                        });

                    }

                }
            }
        });
    }

    addPercentage(agent: any) {
        const exist = this.saved_agent_array.some((person: { agent: string; }) => person.agent === agent.agentID);
        let sendData = { dummy_size: this.dummy_agents_length, exist: false, agent: agent, dealID: this.dealID, gross_commission: this.gross_commission, alrdy_added: this.saved_agent_array, remaining_percent: this.remaining_percent, deal_data: this.deal_data }
        if (exist) {
            let agentFound = this.saved_agent_array.filter((person: { agent: string; }) => person.agent === agent.agentID);
            sendData = { dummy_size: this.dummy_agents_length, exist: agentFound[0], agent: agent, dealID: this.dealID, gross_commission: this.gross_commission, alrdy_added: this.saved_agent_array, remaining_percent: this.remaining_percent, deal_data: this.deal_data }
            this.remaining_percent = parseInt(this.remaining_percent) + parseInt(agentFound[0].percentage_AA)
        }

        this.total_percentage_AA = 0
        this.total_amount_AA = 0
        this.total_amount_AI = 0
        this.total_amount_I = 0

        const dialogRef = this.matDialog.open(AddinternalshareComponent, {
            minHeight: '400px',
            width: '500px',
            disableClose: true,
            data: sendData,
            closeOnNavigation: true,
            panelClass: 'small-modal',
        });
        this.router.events.subscribe(() => { dialogRef.close(); });
        dialogRef.afterClosed().subscribe(result => {
            if (result && result.status == 'success') {
                if (this.saved_agent_array.length <= this.dummy_agents_length) {
                    this.remaining_percent = this.remaining_percent - result.percentage_AA
                    if (this.remaining_percent >= 0) {
                        if (exist) {
                            let index = this.saved_agent_array.findIndex((person: { agent: string; }) => person.agent === agent.agentID);
                            if (index !== -1) {
                                this.saved_agent_array.splice(index, 1);
                            }
                        }
                        this.saved_agent_array.push(result)
                        let index2 = this.dummy_agents.findIndex((person: { agentID: string; }) => person.agentID === agent.agentID);
                        if (index2 !== -1) {
                            this.dummy_agents.splice(index2, 1);
                        }
                        this.syncCalc()
                    } else {
                        this.remaining_percent = parseFloat(this.remaining_percent) + parseFloat(result.percentage_AA)
                        this.error_obj = { status: true, message: 'Percentage exceed.' }
                    }
                } else {
                    this.error_obj = { status: true, message: 'Percentage exceed.' }
                }
            }
        });
    }


    syncCalc() {

        this.saved_agent_array.forEach((element: any) => {
            this.total_percentage_AA = parseFloat(element.percentage_AA) + parseFloat(this.total_percentage_AA);
            this.total_amount_AA = (this.total_percentage_AA * this.gross_commission) / 100;
            this.total_amount_AA = this.total_amount_AA.toFixed(10)
            this.total_amount_AI = parseFloat(element.amount_AI) + parseFloat(this.total_amount_AI);
            this.total_amount_AI = this.total_amount_AI.toFixed(10)
            this.total_amount_I = parseFloat(element.amount_I) + parseFloat(this.total_amount_I);
            this.total_amount_I = this.total_amount_I.toFixed(10)
        });
    }


    addSubmit() {
        this.addLoader = true
        let sendData = {
            mode: 'add_internal_share',
            dealID: this.dealID,
            array: JSON.stringify(this.saved_agent_array)
        }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.addLoader = false
                if (res.status == 'success') {
                    this.selRef.close({ status: 'success', id: res.id });
                    this.read.alertMe('Done', 'Transaction updated successfully', 'success');
                }
            }
        });

    }

    calculatePercentage(percent: any) {
        return (percent * this.gross_commission) / 100;
    }



}
