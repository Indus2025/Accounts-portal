import { Component, OnInit, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';
import { ReadService } from '../../../../_services/read.service';
import { GeneralService } from '../../../../_services/general.service';
import { Router } from '@angular/router';
import { EditattachmentComponent } from '../editattachment/editattachment.component';
import { DomSanitizer } from '@angular/platform-browser';


@Component({
  selector: 'app-kycview',
  templateUrl: './kycview.component.html',
  styleUrls: ['./kycview.component.scss']
})
export class KycviewComponent implements OnInit {

  private sub: Subscription = new Subscription();
  id: any = '';
  loader: boolean = false;
  kyc_details: any = {};
  current_tab: any = 'overview'
  next_page_reloader: any = ''
  docs: any = []
  docsize: any = 0
  single_attachment: any = {}
  sanitized: any = '';
  load_iframe: boolean = false;
  downloadnow: boolean = false
  kyc_status: any = 'NEW'


  constructor(
    public sanitizer: DomSanitizer,
    @Inject(MAT_DIALOG_DATA) public data: any,
    private dialogRef: MatDialogRef<KycviewComponent>,
    public readService: ReadService,
    public generalService: GeneralService,
    private matdialog: MatDialog,
    private router: Router
  ) {


  }

  ngOnInit(): void {


    if (this.data.id && this.data.id != '') {
      this.id = this.data.id;
      this.getKYCData();
    }

  }

  openFile(file: any) {
    let url = this.readService.getURLs().kyc + 'temp_files/' + file.file_1
    this.sanitizerFun(url);
  }

  sanitizerFun(url: any) {
    this.sanitized = this.sanitizer.bypassSecurityTrustResourceUrl(url);
  }

  getKYCData() {
    let sendData = { mode: 'view_kyc', id: this.id }
    this.readService.KYCdata(sendData).subscribe({
      next: (res) => {
        this.loader = false
        if (res.status == 'success') {
          this.kyc_details = res.kyc_data
          this.kyc_status = this.generalService.checkKYCStatus(this.kyc_details.status)
          console.log(this.kyc_status)
          this.docs = res.docs
          if (res.docs)
            this.docsize = this.docs.length
        }
      }
    });

  }

  actKYC(value: any) {
    let sendData = { mode: 'act_kyc', id: this.id, value: value }
    this.readService.KYCdata(sendData).subscribe({
      next: (res) => {
        this.loader = false
        if (res.status == 'success') {
          this.next_page_reloader = 'success'
          this.getKYCData()
        }
      }
    });
  }

  manualDismiss() {
    this.dialogRef.close(this.next_page_reloader);
  }

  changeTab(tab: any) {
    this.current_tab = tab
  }

  editDoc(attachment: any) {
    this.single_attachment = attachment
    if (this.readService.checkFile(this.single_attachment.file_format) == 'doc' || this.single_attachment.file_format == 'xlsx' || this.single_attachment.file_format == 'msg' || this.single_attachment.file_format == 'pdf') {
      this.load_iframe = true
      this.openFile(this.single_attachment)
    }
  }

  ngOnDestroy() {
    this.sub.unsubscribe();
  }

}
