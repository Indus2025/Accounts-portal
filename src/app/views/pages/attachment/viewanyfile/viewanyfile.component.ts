import { Component, Inject, OnInit } from '@angular/core';
import { DomSanitizer } from '@angular/platform-browser';
import { GeneralService } from '../../../../_services/general.service';
import { ReadService } from '../../../../_services/read.service';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';

@Component({
  selector: 'app-viewanyfile',
  templateUrl: './viewanyfile.component.html',
  styleUrls: ['./viewanyfile.component.scss']
})
export class ViewanyfileComponent implements OnInit {


  next_page_reload: any = ''
  private sub: Subscription = new Subscription();
  loader: boolean = false
  doc_data: any = {}
  downloadnow: boolean = false
  load_iframe: boolean = false;
  sanitized: any = '';
  dealID: any = ''



  constructor(

    public sanitizer: DomSanitizer,
    public generalService: GeneralService,
    public read: ReadService,
    private selRef: MatDialogRef<ViewanyfileComponent>,
    @Inject(MAT_DIALOG_DATA) public data: any

  ) { }

  ngOnInit(): void {

    this.dealID = this.data.dealID
    this.doc_data = this.data.doc_data
    if (this.read.checkFile(this.doc_data.file_format) == 'doc' || this.doc_data.file_format == 'xlsx' || this.doc_data.file_format == 'msg' || this.doc_data.file_format == 'pdf') {
      this.load_iframe = true
      this.openFile(this.doc_data)
    }

  }

  openFile(file: any) {
    let url = this.read.getURLs().base_url + 'uploads/' + file.file_1
    this.sanitizerFun(url);
  }

  sanitizerFun(url: any) {
    this.sanitized = this.sanitizer.bypassSecurityTrustResourceUrl(url);
  }

  closeClean() {
    this.selRef.close(this.next_page_reload)
  }

  ngOnDestroy() {
    this.sub.unsubscribe();
  }



}
