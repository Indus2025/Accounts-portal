import { Component, OnInit, Inject, } from '@angular/core';
import { FormGroup } from '@angular/forms';
import { Subscription } from 'rxjs';
import { Router } from '@angular/router';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { EditexternalComponent } from '../editexternal/editexternal.component';



@Component({
    selector: 'app-externalshare',
    templateUrl: './externalshare.component.html',
    styleUrls: ['./externalshare.component.scss']
})
export class ExternalshareComponent implements OnInit {


    private sub: Subscription = new Subscription();
    extForm!: FormGroup;
    loader: boolean = false;
    addLoader: boolean = false;
    parent_actual_commission_amount: any = 0
    dealID: any = '';

    // child
    share_actual_commission_percentage: any = 0
    share_actual_commission_amount: any = 0
    child_vat_percentage: any = 0
    child_vat_amount: any = 0
    child_total_amount: any = 0
    child_ext_comment: any = ''
    external_person_type: any = ''


    agent_array: any = []
    total_commission: any = 0
    error_obj: any = { status: false }
    total_percentage: any = 0
    selected_user: any = {}
    calculated_net_external_amount: any = 0
    calculated_total_vat: any = 0
    calculated_vat_percentage: any = 0
    calculated_amount: any = 0
    current_data: any = []
    property_value: any = 0
    selected_user_name: any = ''
    edit_item: any = {}

    constructor(
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private selRef: MatDialogRef<ExternalshareComponent>,
        private router: Router,
        public read: ReadService,
        private matDialog: MatDialog

    ) {




    }

    ngOnInit(): void {


        this.read.checkPermiss('transaction_write')
        this.parent_actual_commission_amount = this.input_data.actual_commission_amount;
        this.dealID = this.input_data.dealID;
        this.property_value = this.input_data.property_value
        this.total_percentage = 0;
        if (this.input_data.current_data) {
            this.current_data = this.input_data.current_data

            this.current_data.forEach((element: any) => {

                this.total_percentage = parseFloat(element.percentage) + parseFloat(this.total_percentage);
                let temp = {
                    percentage: element.percentage,
                    amount: element.share_amount,
                    user_type: element.user_type,
                    comment: element.comment,
                    user: element.userID,
                    user_name: element.user_name,
                    VAT: element.VAT,
                    VAT_amount: element.vat_amount,
                    net_amount: parseFloat(element.vat_amount) + parseFloat(element.share_amount),
                    uniq: this.read.randomID(8)
                }
                this.error_obj = { type: 'incomplete', status: false, message: '' }
                this.agent_array.push(temp)


            });

            this.syncAmount();
        }

    }





    removeAgent(agent: { amount: string; }) {

        const objIndex = this.agent_array.findIndex((obj: any) => obj === agent);
        if (objIndex > -1) {
            this.agent_array.splice(objIndex, 1);
            if (objIndex >= 0) { this.total_percentage = parseFloat(this.total_percentage) - parseFloat(agent.amount) }
            if (objIndex === 0) { this.total_percentage = 0; this.calculated_net_external_amount = 0; this.calculated_amount = 0; this.calculated_total_vat = 0; this.calculated_vat_percentage = 0; }
            this.syncAmount()
        }

    }


    syncAmount() {

        this.calculated_net_external_amount = 0;
        this.calculated_total_vat = 0; this.calculated_amount = 0;
        this.calculated_vat_percentage = 0;
        this.total_percentage = 0;
        this.agent_array.forEach((element: any) => {
            this.total_percentage = parseFloat(element.percentage) + parseFloat(this.total_percentage);
            this.total_percentage = this.total_percentage.toString()

            this.calculated_total_vat = parseFloat(element.VAT_amount) + parseFloat(this.calculated_total_vat)
            this.calculated_vat_percentage = parseFloat(element.VAT) + parseFloat(this.calculated_vat_percentage)
            this.calculated_amount = parseFloat(element.amount) + parseFloat(this.calculated_amount)
            this.calculated_net_external_amount = parseFloat(element.net_amount) + parseFloat(this.calculated_net_external_amount)
        });


    }


    cancel() {
        this.selected_user = {};
        this.share_actual_commission_percentage = 0;
        this.share_actual_commission_amount = 0;
        this.child_vat_percentage = 0;
        this.child_vat_amount = 0;
        this.child_total_amount = 0;
    }


    get ExF() { return this.extForm.controls; }
    addSubmit() {
        // if (this.extForm.invalid) { return; }
        let sendData = {
            amount_balance: parseFloat(this.parent_actual_commission_amount) - parseFloat(this.calculated_amount),
            dealID: this.dealID,
            total_VAT: this.calculated_total_vat,
            array: JSON.stringify(this.agent_array),
            mode: 'add_external_share'
        }
        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    this.selRef.close({ status: 'success' });
                }
            }
        });

    }


    editItem(item: any, mode: string, user_type: any) {

        this.edit_item = item

        const dialogRef = this.matDialog.open(EditexternalComponent, {
            width: '500px',
            disableClose: true,
            data: { edit_item: this.edit_item, deal_commission: this.parent_actual_commission_amount, mode: mode, user_type: user_type },
            closeOnNavigation: true,
            panelClass: 'small-modal'
        });
        this.router.events
            .subscribe(() => {
                dialogRef.close();
            });
        dialogRef.afterClosed().subscribe(result => {
            if (result) {
                let exist = false;
                if (mode == 'add') {
                    exist = this.agent_array.find((obj: { user: any; }) => {
                        if (obj.user === result.user) {
                            return true
                        }
                        else { return false; }
                    });
                }
                if (!exist) {
                    let final_percentage = parseFloat(result.percentage) + parseFloat(this.total_percentage)
                    if (mode == 'edit') {
                        final_percentage = final_percentage - parseFloat(item.percentage)
                    }
                    if (final_percentage <= 100) {
                        if (mode == 'edit') {
                            this.removeAgent(item)
                        }
                        this.share_actual_commission_percentage = (result.percentage).toString()
                        this.share_actual_commission_amount = result.amount
                        this.external_person_type = result.user_type
                        this.selected_user = result.user
                        this.selected_user_name = result.user_name
                        this.child_vat_percentage = result.VAT
                        this.child_vat_amount = result.VAT_amount
                        this.child_ext_comment = result.comment
                        this.child_total_amount = result.net_amount
                        this.saveTemp()

                    } else { this.error_obj = { type: 'incomplete', status: true, message: 'Share percentage exceeded' } }
                } else { this.error_obj = { type: 'already added', status: true, message: 'User already added' } }
            }
        });

    }


    saveTemp() {
        if (this.share_actual_commission_percentage > 0 && this.share_actual_commission_percentage <= 100 && this.share_actual_commission_amount > 0 && this.selected_user) {
            let temp = {
                percentage: this.share_actual_commission_percentage,
                amount: this.share_actual_commission_amount,
                user_type: this.external_person_type,
                user: this.selected_user,
                user_name: this.selected_user_name,
                VAT: this.child_vat_percentage,
                VAT_amount: this.child_vat_amount,
                comment: this.child_ext_comment,
                net_amount: this.child_total_amount,
                uniq: this.read.randomID(8)
            }
            this.error_obj = { type: 'incomplete', status: false, message: '' }
            this.agent_array.push(temp)
            this.syncAmount();
            this.share_actual_commission_percentage = 0
            this.share_actual_commission_amount = 0
        } else { this.error_obj = { type: 'incomplete', status: true, message: 'Please provide all required data' } }


    }


    ngOnDestroy() {
        this.sub.unsubscribe();
    }



}
