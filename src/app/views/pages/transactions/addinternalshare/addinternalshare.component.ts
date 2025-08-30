import { Component, OnInit, Inject } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { FormGroup } from '@angular/forms';


@Component({
    selector: 'app-addinternalshare',
    templateUrl: './addinternalshare.component.html',
    styleUrls: ['./addinternalshare.component.scss']
})
export class AddinternalshareComponent implements OnInit {


    private sub: Subscription = new Subscription();
    loader: boolean = false
    dealID: any = ''
    agent: any = {}
    gross_commission: any = 0
    percForm: FormGroup;
    percentage_AA: any = 0
    amount_AA: any = 0
    percentage_AI: any = 0
    amount_AI: any = 0
    percentage_I: any = 0
    amount_I: any = 0
    dummy_size: any = 0
    alrdy_added: any = []
    existing_data: any = {}
    incentive: any = 0
    incentive_amount: any = 0
    agent_commission: any = 0
    agent_commission_amount: any = 0
    deal_data: any = {}
    active_package: any = {}
    comment_internal: any = ''


    constructor(
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private selRef: MatDialogRef<AddinternalshareComponent>,
        public read: ReadService,
        private router: Router,
        public route: ActivatedRoute
    ) {




    }



    ngOnInit(): void {


        let fff = this.read.checkPermiss('transaction_write')
        this.dealID = this.input_data.dealID
        this.deal_data = this.input_data.deal_data
        this.gross_commission = this.input_data.gross_commission
        this.agent = this.input_data.agent
        this.alrdy_added = this.input_data.alrdy_added
        this.existing_data = this.input_data.exist
        this.dummy_size = this.input_data.dummy_size




        if (this.input_data.exist == false) {
            this.getData()
        }

        if (this.input_data.exist != false) {
            this.percentage_AA = this.input_data.exist.percentage_AA
            this.amount_AA = this.input_data.exist.amount_AA
            this.agent_commission = this.input_data.exist.agent_commission
            this.agent_commission_amount = this.input_data.exist.agent_commission_amount
            this.incentive = this.input_data.exist.incentive
            this.incentive_amount = this.input_data.exist.incentive_amount
            this.percentage_AI = this.input_data.exist.percentage_AI
            this.amount_AI = this.input_data.exist.amount_AI
            this.percentage_I = this.input_data.exist.percentage_I
            this.amount_I = this.input_data.exist.amount_I
            this.comment_internal = this.input_data.exist.comment ? this.input_data.exist.comment : ''
        }

        if (this.dummy_size == 1) {
            this.percentage_AA = 100
            this.calculatePercent_AA(100)
            if (this.agent.commission_percentage && this.agent.commission_percentage != '') {
                this.percentage_AI = this.agent.commission_percentage
                this.calculatePercent_AI(this.percentage_AI)
                this.amount_AI = this.amount_AI = ((this.percentage_AI * this.amount_AA) / 100).toFixed(10)
            }
        }

    }

    getData() {

        // let sendData = { mode: 'get-active-package', dealID: this.dealID, agent: this.agent.agentID }
        // this.read.generalReadAPI(sendData).subscribe({
        //     next: (res) => {
        //         if (res.status == 'success') {

        //             this.active_package = res.package.package
        //             if (this.active_package.incentive) {
        //                 this.incentive = this.active_package.incentive
        //                 this.incentive_amount = (this.incentive * this.amount_AA) / 100
        //             }
        //         }
        //     }
        // });
    }


    calculatePercent_AA(percent: any) {
        if (percent && percent > 0) {
            this.percentage_AA = percent
            this.amount_AA = ((percent * this.gross_commission) / 100).toFixed(10)
        } else {
            this.amount_AA = 0
        }
        this.setCommissionPercent(this.agent_commission)
    }

    calculateAmount_AA(amount: any) {
        if (amount && amount > 0) {
            this.amount_AA = amount
            this.percentage_AA = ((amount / this.gross_commission) * 100).toFixed(10)
            if (this.agent_commission > 0) {
                this.agent_commission_amount = ((this.agent_commission * this.amount_AA) / 100).toFixed(10)
            }
            if (this.incentive > 0) {
                this.incentive_amount = ((this.incentive * this.amount_AA) / 100).toFixed(10)
                console.log(this.incentive_amount, this.agent_commission_amount)
                this.amount_AI = parseFloat(this.incentive_amount) + parseFloat(this.agent_commission_amount)
                this.calculateIndus(this.percentage_AI)
            }

        } else {
            this.percentage_AA = 0
            this.amount_AA = 0
        }
    }

    setCommissionPercent(percent: any) {
        if (percent && percent > 0 && percent <= 100) {
            this.calculatePercent_AI(percent)
            this.agent_commission = percent
            this.calculateAgentTotal();
            this.amount_AA = parseFloat(this.amount_AA)
            this.agent_commission_amount = ((percent * this.amount_AA) / 100).toFixed(10)
            this.setIncentivePercent(this.incentive)
        } else {
            this.agent_commission_amount = 0
        }
    }

    setCommissionAmount(amount: any) {
        if (amount && amount > 0) {
            this.agent_commission_amount = amount
            this.agent_commission = ((amount / this.amount_AA) * 100).toFixed(10)
            this.setIncentivePercent(this.incentive)
        } else {
            this.agent_commission = 0
            this.agent_commission_amount = 0
        }
    }

    calculateAgentTotal() {
        if (parseFloat(this.incentive) > 0) {
            this.percentage_AI = parseFloat(this.agent_commission) + parseInt(this.incentive)
        } else {
            this.percentage_AI = this.agent_commission
        }
        this.calculatePercent_AI(this.percentage_AI);
    }

    calculatePercent_AI(percent: any) {
        if (percent && percent > 0 && percent <= 100) {
            this.calculateIndus(percent)
            this.percentage_AI = percent
            this.amount_AA = parseFloat(this.amount_AA)
            this.amount_AI = ((percent * this.amount_AA) / 100).toFixed(10)
        } else {
            this.amount_AI = 0
        }
    }



    // calculateAmount_AI(amount: any) {
    //     if (amount && amount > 0) {
    //         this.amount_AI = amount
    //         this.percentage_AI = ((amount / this.amount_AA) * 100).toFixed(10)
    //     } else {
    //         this.percentage_AI = 0
    //         this.amount_AI = 0
    //     }
    // }

    calculateIndus(agent_percent: any) {
        if (agent_percent && agent_percent > 0 && agent_percent <= 100) {
            let indus_percent = 100 - agent_percent
            this.percentage_I = indus_percent
            this.amount_I = ((this.percentage_I * this.amount_AA) / 100).toFixed(10)
        }
    }


    setIncentivePercent(percent: any) {
        let rem_perc = 100 - parseFloat(this.percentage_AI)

        if (percent && percent > 0 && percent <= rem_perc) {
            this.incentive = percent
            console.log(this.incentive)

            this.incentive_amount = ((percent * this.amount_AA) / 100).toFixed(10)
            this.percentage_AI = parseFloat(this.incentive) + parseFloat(this.agent_commission)
            this.amount_AI = parseFloat(this.incentive_amount) + parseFloat(this.agent_commission_amount)

            this.calculateIndus(this.percentage_AI)

        } else {
            this.incentive = 0
            this.incentive_amount = 0
            // this.percentage_AI = 0
            // this.amount_AI = 0
            // this.percentage_I = 0
            // this.amount_I = 0
        }
    }


    setIncentiveAmount(amount: any) {

        if (amount && amount > 0) {
            this.incentive_amount = amount
            this.incentive = ((amount / this.amount_AA) * 100).toFixed(10)

            this.percentage_AI = parseFloat(this.incentive) + parseFloat(this.agent_commission)
            this.amount_AI = parseFloat(this.incentive_amount) + parseFloat(this.agent_commission_amount)
            // this.percentage_I = 0
            // this.amount_I = 0            
            this.calculateIndus(this.percentage_AI)

        }
    }


    saveData() {
        let sendbackdata = {
            percentage_AA: this.percentage_AA,
            amount_AA: this.amount_AA,
            agent_commission: this.agent_commission,
            agent_commission_amount: this.agent_commission_amount,
            incentive: this.incentive,
            incentive_amount: this.incentive_amount,
            percentage_AI: this.percentage_AI,
            amount_AI: this.amount_AI,
            percentage_I: this.percentage_I,
            amount_I: this.amount_I,
            agent: this.agent.agentID,
            agent_details: this.agent,
            comment: this.comment_internal,
            status: 'success'
        }
        this.selRef.close(sendbackdata)
    }

    setCOmment(comment: any) {
        this.comment_internal = comment
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }


}
