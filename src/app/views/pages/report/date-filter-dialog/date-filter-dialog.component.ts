import { Component, OnInit, Inject } from '@angular/core';
import { MatDialogRef, MAT_DIALOG_DATA } from '@angular/material/dialog';

@Component({
  selector: 'app-date-filter-dialog',
  templateUrl: './date-filter-dialog.component.html',
  styleUrls: ['./date-filter-dialog.component.scss']
})
export class DateFilterDialogComponent implements OnInit {

  start_date: string = '';
  end_date: string = '';

  constructor(
    public dialogRef: MatDialogRef<DateFilterDialogComponent>,
    @Inject(MAT_DIALOG_DATA) public data: any
  ) {
    if (data) {
      this.start_date = data.start_date || '';
      this.end_date = data.end_date || '';
    }
  }

  ngOnInit(): void {
  }

  applyFilter() {
    if (this.start_date && this.end_date) {
      this.dialogRef.close({
        start_date: this.start_date,
        end_date: this.end_date
      });
    }
  }

  clearFilter() {
    this.start_date = '';
    this.end_date = '';
  }

  cancel() {
    this.dialogRef.close();
  }
}
