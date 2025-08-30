import { Component, OnInit, Inject } from '@angular/core';
import { FormBuilder, FormGroup, Validators } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { MatSnackBar } from '@angular/material/snack-bar';

@Component({
    selector: 'app-adddatatype',
    templateUrl: './adddatatype.component.html',
    styleUrls: ['./adddatatype.component.scss']
})
export class AdddatatypeComponent implements OnInit {


    next_page_reload: any = 'success'
    data_list: any = []
    data_type: any = ''
    Form1: FormGroup;
    newdata: any = {}
    loader: boolean = false

    constructor(
        private formBuilder: FormBuilder,
        public read: ReadService,
        private snackbar: MatSnackBar,
        private selRef: MatDialogRef<AdddatatypeComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any

    ) {

        if (data.data_list) {
            this.data_list = data.data_list
        }
        this.data_type = data.type
        this.dataTypeAPI()
    }

    ngOnInit(): void {

        this.Form1 = this.formBuilder.group({
            name: ['', [Validators.required]],
            // type: [this.data_type, [Validators.required]]
        })

    }

    get form1() {
        return this.Form1.controls;
    }

    form1Submit() {
        if (this.Form1.invalid) {
            return;
        }
        this.loader = true
        let sendData = { mode: 'add-datatype', name: this.form1.name.value, type: this.data_type }
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false
                if (res.status == 'success') {
                    this.newdata = { id: res.id.toString(), name: this.form1.name.value }
                    this.data_list.push(this.newdata)
                    this.snackbar.open('Datatype added successfully', 'OK');
                    this.form1?.['name'].reset()
                } else {
                    this.snackbar.open(res.message, 'OK');
                }
            }
        });
    }

    deleteData(id: any) {
        let sendData = { mode: 'delete-datatype', id: id }
        this.read.updateAnyAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                if (res.status == 'success') {
                    this.data_list = this.data_list.filter((item: { id: any; }) => item.id !== id);
                    this.snackbar.open('Datatype removed successfully', 'OK');
                } else {
                    this.snackbar.open('operation failed', 'OK');
                }
            }
        });
    }


    dataTypeAPI() {
        let sendData = { mode: 'get_datatype', type: this.data_type }
        this.read.datatypeAPI(sendData).subscribe({
            next: (res) => {
                if (res.status == 'success') {
                    this.data_list = res.list
                }
            }
        });

    }




    closeNicely() {
        this.selRef.close({ status: this.next_page_reload, newdata: this.newdata })
    }


}
