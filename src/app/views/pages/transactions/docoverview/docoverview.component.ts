import { Component, OnChanges, Input, Output, EventEmitter, ViewChild, ElementRef } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { MatDialog } from '@angular/material/dialog';
import { ReadService } from '../../../../_services/read.service';
import { ViewanyfileComponent } from '../../attachment/viewanyfile/viewanyfile.component';

@Component({
  selector: 'app-docoverview',
  templateUrl: './docoverview.component.html',
  styleUrls: ['./docoverview.component.scss']
})
export class DocoverviewComponent implements OnChanges {


  @Input() dealID: any;
  @Output() changer: EventEmitter<any> = new EventEmitter();
  @Input() reload: any;
  @ViewChild('fileInput', { static: false }) fileInput: ElementRef;
  selectedFile: File

  private sub: Subscription = new Subscription();
  deal_cat_loop: any = []
  loader: boolean = false
  next_page_reload: any = '';
  sp_docs: any = []
  fp_docs: any = []
  deal_data: any = {}
  first_party: any = ''
  second_party: any = ''
  silent_loader: boolean = false

  constructor(
    public read: ReadService,
    private router: Router,
    public route: ActivatedRoute,
    private mDialog: MatDialog
  ) { }

  ngOnChanges(): void {

    if (this.dealID) {
      this.readDocView('');
    }


  }

  readDocView(mode: any) {
    if (mode != 'silent') {
      this.loader = true;
    } else { this.silent_loader = true }
    let sendData = { dealID: this.dealID };
    this.read.docOverview(sendData).subscribe({
      next: (res) => {
        if (res.status == 'success') {
          this.deal_cat_loop = res.deal_cat
          console.log(res.deal_cat)
          this.fp_docs = res.fp_docs
          this.sp_docs = res.sp_docs
          this.deal_data = res.deal_data
          this.deal_data.refID
          this.first_party = this.deal_data.first_party
          this.second_party = this.deal_data.second_party
        }
        this.loader = false;
        this.silent_loader = false
      }
    });
  }



  openFileUpload(event: any, doc_for: any, refID: any, type: any) {
    let title = this.read.slugtoTitleC(type)
    this.selectedFile = event.target.files[0];

    const formData = new FormData();
    formData.append('file', this.selectedFile);
    formData.append('APIKEY', this.read.APIKEY);
    formData.append('id_type', type);
    formData.append('for', doc_for);
    formData.append('refID', refID);
    formData.append('title', title);

    this.read.uploadManual(formData).subscribe({
      complete: () => { },
      next: (res) => {
        if (res.status == 'success') {
          this.next_page_reload = 'success'
          this.read.alertMe('Done', 'Document uploaded successfully', 'success')
          this.readDocView('silent')
          this.changer.emit(this.next_page_reload);
        } else {
          this.read.alertMe('Failed', 'could not upload the document  ', 'error')
        }
      }
    });
  }


  viewFile(doc: any) {

    let sendData = {
      dealID: this.dealID, doc_data: doc
    }
    const dialogRef = this.mDialog.open(ViewanyfileComponent, {
      disableClose: true,
      data: sendData,
      maxWidth: '98vw',
      minWidth: '97vw',
      closeOnNavigation: true,
      panelClass: 'normal-modal'
    });
    this.router.events
      .subscribe(() => {
        dialogRef.close();
      });
    dialogRef.afterClosed().subscribe(result => {
      if (result == 'success') {
      }
    });

  }


  ngOnDestroy() {
    this.sub.unsubscribe();
  }



}
