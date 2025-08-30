import { Component, OnInit, Inject, } from '@angular/core';
import { Subscription } from 'rxjs';
import { ActivatedRoute, Router } from '@angular/router';
import { MatDialog, MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import Swal from 'sweetalert2/dist/sweetalert2.js';


@Component({
    selector: 'app-addotherinternalexpenses',
    templateUrl: './addotherinternalexpenses.component.html',
    styleUrls: ['./addotherinternalexpenses.component.scss']
})
export class AddotherinternalexpensesComponent implements OnInit {


    private sub: Subscription = new Subscription();

    loader: boolean = false;
    addLoader: boolean = false;

    dealID: any = ''
    final_gross_commission: any = 0
    other_array: any = [];
    add_mode: boolean = true
    error_obj: any = { status: false, message: '' }
    calculated_total_amount: any = 0

    purpose: any = ''
    amount: any = 0
    gross_commission: any = 0;
    current_data: any = {}
    edit_item: any = {}
    edit_mode: boolean = false;

    constructor(
        @Inject(MAT_DIALOG_DATA) public input_data: any,
        private selRef: MatDialogRef<AddotherinternalexpensesComponent>,
        private router: Router,
        private route: ActivatedRoute,
        public read: ReadService,
        private matDialog: MatDialog

    ) {




    }

    ngOnInit(): void {

        // incoming data
        let fff = this.read.checkPermiss('transaction_write')
        this.dealID = this.input_data.dealID
        this.gross_commission = this.input_data.gross_commission
        this.final_gross_commission = this.gross_commission


        if (this.input_data.current_data) {
            this.current_data = this.input_data.current_data

            this.current_data.forEach((element: { purpose: any; amount: string; }) => {
                let temp = {
                    purpose: element.purpose,
                    amount: element.amount,
                    uniq: this.read.randomID(8)
                }
                this.calculated_total_amount = parseFloat(element.amount) + parseFloat(this.calculated_total_amount);
                this.other_array.push(temp)
                this.syncAmount();
                this.add_mode = false


            });

            this.syncAmount();
            if (this.current_data.length > 0) { this.add_mode = false; }
        }


    }



    setPurpose(event: any) {
        if (event.length >= 2) {
            this.purpose = event
        }
    }

    setAmount(event: any) {
        if (event > 0 && event < parseFloat(this.gross_commission)) {
            this.amount = event;
        }
    }



    saveTemp() {

        let temp = {
            purpose: this.purpose,
            amount: this.amount,
            uniq: this.read.randomID(8)
        }
        if (this.amount < parseFloat(this.gross_commission) && this.amount > 0 && this.purpose != '') {
            this.error_obj = { type: 'incomplete', status: false, message: '' }
            this.calculated_total_amount = parseFloat(this.amount) + parseFloat(this.calculated_total_amount);
            this.other_array.push(temp)
            this.syncAmount();
            this.add_mode = false

        } else { this.error_obj = { type: 'incomplete', status: true, message: 'Please provide all required data' } }

    }

    removeItem(item: any) {
        const objIndex = this.other_array.findIndex((obj: any) => obj === item);
        if (objIndex > -1) {
            this.other_array.splice(objIndex, 1);
            this.calculated_total_amount = parseFloat(this.calculated_total_amount) - parseFloat(item.amount)
        }
        this.syncAmount();
    }

    syncAmount() {
        this.final_gross_commission = parseFloat(this.gross_commission) - parseFloat(this.calculated_total_amount)
    }


    addSubmit() {
        let sendData = {
            mode: 'add_other_internal_expense',
            dealID: this.dealID,
            total: this.calculated_total_amount,
            array: JSON.stringify(this.other_array)
        }

        this.read.updateAnyAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.selRef.close({ status: 'success', id: res.id });
                    Swal.fire('Done', 'Transaction updated succesfully!', 'success')
                }

                this.loader = false;
            }
        });

    }



    editItem(item: any) {
        this.add_mode = false
        this.edit_mode = true
        this.edit_item = item
        this.purpose = item.purpose
        this.amount = item.amount
    }

    cancelEdit() {

        this.edit_mode = false
        this.edit_item = {}
        this.purpose = ''
        this.amount = 0

    }

    saveEdit(item: any) {
        this.saveTemp()
        this.removeItem(item)
        this.cancelEdit()
    }



    ngOnDestroy() {
        this.sub.unsubscribe();
    }




}
