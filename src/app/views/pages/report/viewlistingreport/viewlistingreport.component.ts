import { Component, Inject, OnInit } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { GeneralService } from 'src/app/_services/general.service';
import { ReadService } from 'src/app/_services/read.service';

@Component({
  selector: 'app-viewlistingreport',
  templateUrl: './viewlistingreport.component.html',
  styleUrls: ['./viewlistingreport.component.scss']
})
export class ViewlistingreportComponent implements OnInit {


  loader: boolean = false
  next_page_reloader: boolean = false
  user: any = ''
  agent_details: any = {}
  listings: any = {}
  finance: any = {}

  constructor(
    @Inject(MAT_DIALOG_DATA) public data: any,
    private dialogRef: MatDialogRef<ViewlistingreportComponent>,
    public readService: ReadService,
    public genService: GeneralService,
    private matDialog: MatDialog,
    private router: Router
  ) { }

  ngOnInit(): void {

    this.user = this.data.userID;
    this.loadReport();

  }


  closeNicely() {
    this.dialogRef.close();
  }

  loadReport() {
    this.loader = true
    let sendData = { userID: this.user }
    this.readService.viewListingReport(sendData).subscribe({
      complete: () => { },
      next: (res) => {
        if (res.status == 'success') {
          this.agent_details = res.agent_details
          this.listings = res.listings
          this.finance = res.finance

        }
        this.loader = false
      }
    });
  }




}
