import { Component, OnInit, Inject } from '@angular/core';
import { FormGroup, FormBuilder } from '@angular/forms';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { AdddatatypeComponent } from '../../daterange/adddatatype/adddatatype.component';


@Component({
  selector: 'app-postincome',
  templateUrl: './postincome.component.html',
  styleUrls: ['./postincome.component.scss']
})
export class PostincomeComponent implements OnInit {

  private sub: Subscription = new Subscription();
  validationForm1: FormGroup;

  next_page_reload: any = ''
  pay_date: any = '';
  max_date: Date = new Date()
  employees: any = []
  userID: any = ''
  addLoader: boolean = false
  action: any = 'add'
  current_data: any = {}
  income_type: any = []

  constructor(
    private formBuilder: FormBuilder,
    public read: ReadService,
    private router: Router,
    public mdialog: MatDialog,
    private selRef: MatDialogRef<PostincomeComponent>,
    @Inject(MAT_DIALOG_DATA) public input_data: any
  ) {

    this.userID = this.input_data.userID
    this.action = this.input_data.action
    if (this.input_data.current_data) {
      this.current_data = this.input_data.current_data
      if (this.current_data.userID) {
        this.userID = this.current_data.userID
      }
    }

  }

  ngOnInit(): void {

    this.getAssetData();
    let dated = ''
    if (this.current_data.dated) {
      dated = this.read.convertDate(this.current_data.dated, 'YYYY-MM-DD', 'DD/MM/YYYY')
    }
    this.validationForm1 = this.formBuilder.group({
      pay_amount: [this.current_data.amount],
      pay_date: [''],
      comment: [this.current_data.comment],
      purpose: [this.current_data.purpose],
      income_type: [this.current_data.purpose],
    });



  }


  getAssetData() {
    let fields = new Array('employees', 'income_type');


    this.read.assetList(fields)
      .subscribe({
        next: (res) => {
          if (res.status == 'success') {
            this.employees = res.data_out.employees;
            this.income_type = res.data_out.income_type;
          }
        }
      });

  }




  get form1() {
    return this.validationForm1.controls;
  }



  form1Submit() {

    console.log(this.userID)

    if (this.form1?.['pay_date'].value != '' && this.form1?.['pay_amount'].value > 0) {

      this.addLoader = true
      let sendData = {
        id: this.current_data.id,
        action: this.action,
        mode: 'add-staff-income',
        pay_amount: this.form1?.['pay_amount'].value,
        comment: this.form1?.['comment'].value,
        purpose: this.form1?.['purpose'].value,
        pay_date: this.form1?.['pay_date'].value,
        income_type: this.form1?.['income_type'].value,
        userid: this.userID
      }


      this.read.updateAnyAPI(sendData).subscribe({
        complete: () => { },
        next: (res) => {
          this.addLoader = false
          if (res.status == 'success') {
            this.next_page_reload = 'success'
            this.selRef.close(this.next_page_reload)
          }
        }
      });
    }
  }



  setDate(event: any) {
    this.pay_date = event.year + '-' + event.month + '-' + event.day
  }

  createNew(type: any) {
    let sendData = { type: type }
    const dialogRef = this.mdialog.open(AdddatatypeComponent, {
      disableClose: true,
      data: sendData,
      width: '60vw',
      maxHeight: '70vh',
      minHeight: '500px',
      panelClass: 'regular-modal'
    });
    this.router.events
      .subscribe(() => {
        dialogRef.close();
      });
    dialogRef.afterClosed().subscribe(result => {
      this.getAssetData()
    });
  }


  closeNicely() {
    this.selRef.close(this.next_page_reload)
  }

  ngOnDestroy() { this.sub.unsubscribe(); }


}
