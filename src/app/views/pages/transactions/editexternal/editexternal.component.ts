import { Component, OnInit, Inject, } from '@angular/core';
import { Subscription } from 'rxjs';
import { } from '@angular/router';
import { MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';


@Component({
    selector: 'app-editexternal',
    templateUrl: './editexternal.component.html',
    styleUrls: ['./editexternal.component.scss']
})
export class EditexternalComponent implements OnInit {

    private sub: Subscription = new Subscription();
    external_item: any = {}
    percentage: any = 0
    share_actual_commission_amount: any = 0
    parent_actual_commission_amount: any = 0
    child_vat_percentage: any = 0
    child_vat_amount: any = 0
    child_total_amount: any = 0
    external_person_type: any = ''
    selected_user: any = ''
    selected_user_ob: any = {}
    total_percentage: any = 0
    user_edit: boolean = false
    new_user_added: boolean = false
    error_obj: any = { state: false }
    mode: any = ''
    user_name: any = '';
    child_ext_comment: any = ''

    constructor(

        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private selRef: MatDialogRef<EditexternalComponent>,
        public read: ReadService
    ) { }

    ngOnInit(): void {

        this.mode = this.input_data.mode
        if (this.input_data.user_type) {
            this.setSharingType(this.input_data.user_type)
        }

        this.parent_actual_commission_amount = this.input_data.deal_commission
        if (this.input_data.mode == 'edit') {

            
            this.external_item = this.input_data.edit_item;
            this.percentage = this.external_item.percentage
            this.child_vat_percentage = this.external_item.VAT
            this.external_person_type = this.external_item.user_type
            this.setExtShare(this.percentage)
            this.setSharingType(this.external_person_type)
            this.selected_user = this.external_item.user
            this.user_name = this.external_item.user_name
            this.child_ext_comment = this.external_item.comment
            this.selected_user_ob = { name: this.user_name, id: this.selected_user }
            console.log(this.external_item)

        } else {
            this.setSharingType(this.external_person_type)
        }
    }

    setExtShare(event: any) {
        let percentage = event
        this.percentage = percentage;
        this.share_actual_commission_amount = ((percentage * this.parent_actual_commission_amount) / 100)
        this.calculateVAT(this.child_vat_percentage)
    }

    reverseAmount(amount: any) {
        this.share_actual_commission_amount = amount
        this.percentage = (amount / this.parent_actual_commission_amount) * 100
        this.percentage = this.percentage
        this.calculateVAT(this.child_vat_percentage)
    }

    calculateVAT(event: any) {
        let percentage = event
        this.child_vat_percentage = percentage
        this.child_vat_amount = ((percentage * this.share_actual_commission_amount) / 100)
        this.child_total_amount = parseFloat(this.child_vat_amount) + parseFloat(this.share_actual_commission_amount)
        this.child_total_amount = this.child_total_amount
    }

    reverseVATAmount(amount: any) {
        this.child_vat_amount = amount
        this.child_vat_percentage = (amount / this.share_actual_commission_amount) * 100
        this.child_vat_percentage = this.child_vat_percentage
        this.child_total_amount = parseFloat(this.child_vat_amount) + parseFloat(this.share_actual_commission_amount)
        this.child_total_amount = this.child_total_amount
    }

    setSharingType(type?: any) {
        this.external_person_type = type;
    }

    saveTemp() {
        if (this.percentage > 0 && this.percentage <= 100 && this.share_actual_commission_amount > 0 && this.selected_user) {
            if (this.percentage <= 100) { this.total_percentage = parseFloat(this.percentage) + parseFloat(this.total_percentage); }
            let temp = {
                percentage: this.percentage,
                comment: this.child_ext_comment,
                amount: this.share_actual_commission_amount,
                user_type: this.external_person_type,
                user: this.selected_user,
                VAT: this.child_vat_percentage,
                VAT_amount: this.child_vat_amount,
                net_amount: this.child_total_amount,
                uniq: this.read.randomID(8),
                user_name: this.user_name
            }
            this.error_obj = { type: 'incomplete', status: false, message: '' }
            this.selRef.close(temp)
        } else { this.error_obj = { type: 'incomplete', status: true, message: 'Please provide all the required data' } }
    }

    setUser(user: any) {

        if (user.name != '' && user.id != '') {
            this.new_user_added = true
            this.selected_user = user.id;
            this.user_name = user.name;
        }
    }

    setExtShareComment(comment: any) {
        if (comment != '') {
            this.child_ext_comment = comment
        }
    }

    ngOnDestroy() {
        this.sub.unsubscribe();
    }

}
