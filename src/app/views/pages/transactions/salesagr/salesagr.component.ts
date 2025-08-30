import { Component, Inject, OnInit } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { ActivatedRoute, Router } from '@angular/router';
import { ReadService } from 'src/app/_services/read.service';

@Component({
  selector: 'app-salesagr',
  templateUrl: './salesagr.component.html',
  styleUrls: ['./salesagr.component.scss']
})
export class SalesagrComponent implements OnInit {



  loader: boolean = false
  next_page_reload: any = ''
  deal_data: any = {}
  sp: any = {}
  fp: any = {}

  constructor(
    private router: Router,
    private route: ActivatedRoute,
    public read: ReadService,
    public mdialog: MatDialog,
    private selRef: MatDialogRef<SalesagrComponent>,
    @Inject(MAT_DIALOG_DATA) public data: any
  ) {



  }

  ngOnInit(): void {

    this.deal_data = this.data.deal_details
    this.fp = this.data.fp
    this.sp = this.data.sp
    console.log(this.deal_data)
  }

  closeNicely() {
    this.selRef.close({ nextpage: this.next_page_reload })
  }

  edit() {

  }

  download() {

  }

}



