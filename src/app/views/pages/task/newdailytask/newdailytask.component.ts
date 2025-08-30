import { Component, OnInit, Inject } from '@angular/core';
import { Subscription } from 'rxjs';
import { Router } from '@angular/router';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { GeneralService } from '../../../../_services/general.service';

@Component({
  selector: 'app-newdailytask',
  templateUrl: './newdailytask.component.html',
  styleUrls: ['./newdailytask.component.scss']
})
export class NewdailytaskComponent implements OnInit {


  private sub: Subscription = new Subscription();
  loader: boolean = false
  new_item: boolean = false
  CU: any = {}
  addLoader: boolean = false
  next_page_reload: any = ''
  current_tab: any = 'overview'
  dt_list: any = [{ title: 'Google Sign-On Now Available! Faster,', note: 'simpler login using your Google credentials. Simply visit Login & Security and select ‘Continue with Google’ to link to your preferred Google account. Login & Security', dated: '20-07-2025', status: 'PENDING' }, { title: 'Amount includes applicable tax and fee', note: 'Your backup storage for indusr6 is full, and your account will no longer recieve automated backups. We recommend purchasing more backup space or reviewing your current disk usage to ensure it stays under capacity.', dated: '20-07-2025', status: 'PENDING' }]

  constructor(
    private router: Router,
    public read: ReadService,
    public mdialog: MatDialog,
    public generalService: GeneralService,
    private selRef: MatDialogRef<NewdailytaskComponent>,
    @Inject(MAT_DIALOG_DATA) public input_data_: any

  ) { }

  ngOnInit(): void {

    this.getData()
  }



  getData() {
    this.loader = true
    let sendData = { mode: '', id: this.input_data_.id }
    this.read.TaskAPI(sendData).subscribe({
      next: (res) => {
        this.loader = false
        this.CU = res.CU
        this.input_data_ = res.data
      }
    });

  }

  deleteDT(id: any) {

  }

  changeTab(tab: any) {
    this.current_tab = tab
  }

  NewItem() {
    this.new_item = true
  }

  addtoList(date: any, title: any, note: any) {
    if (date && title && note) {
      this.dt_list.push({
        date: date,
        note: note, title: title
      });
    }
  }


  finalSave() {
    this.addLoader = true
    let sendData = {
      mode: 'add_daily_task',
      list: this.dt_list
    }
    console.log(sendData);
    this.read.TaskAPI(sendData).subscribe({
      complete: () => { },
      next: (res) => {
        this.addLoader = false
        if (res.status == 'success') {
          this.selRef.close(this.next_page_reload)
        }
      }
    });
  }




  manualDismiss() {
    this.selRef.close(this.next_page_reload);
  }

  ngOnDestroy() {
    this.sub.unsubscribe();
  }



}
