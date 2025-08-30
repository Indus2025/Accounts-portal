import { Component, OnInit } from '@angular/core';
import { MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Subscription } from 'rxjs';

@Component({
  selector: 'app-viewexpenstrans',
  templateUrl: './viewexpenstrans.component.html',
  styleUrls: ['./viewexpenstrans.component.scss']
})
export class ViewexpenstransComponent implements OnInit {

  private sub: Subscription = new Subscription();
  loader: boolean = false
  next_page_reload: boolean = false

  constructor(private dialogRef: MatDialogRef<ViewexpenstransComponent>,
    private matDialog: MatDialog
  ) { }

  ngOnInit(): void {
  }


  ngOnDestroy() {
    this.sub.unsubscribe();
  }

  manualDismiss() {
    this.dialogRef.close(this.next_page_reload)
  }

}
