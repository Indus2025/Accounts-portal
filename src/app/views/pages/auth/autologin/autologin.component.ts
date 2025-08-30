import { Component, OnInit } from '@angular/core';
import { ReadService } from '../../../../_services/read.service';
import { AuthService } from '../../../../_services/auth.service';
import { ActivatedRoute, Router } from '@angular/router';

@Component({
  selector: 'app-autologin',
  templateUrl: './autologin.component.html',
  styleUrls: ['./autologin.component.scss']
})
export class AutologinComponent implements OnInit {

  filter_stored: any = {}
  dec_token: any = {}
  is_verified:any='UN'
  

  constructor(public read: ReadService, public auth: AuthService, private router: Router,
    public route: ActivatedRoute) { }

  ngOnInit(): void {


    this.route.queryParams.subscribe(params => {
      this.filter_stored = params;
      let dec_token_ = this.filter_stored.f
      this.dec_token = dec_token_
      this.lmsLogin()

    });
    this.router.routeReuseStrategy.shouldReuseRoute = () => false;


  }



  lmsLogin() {

    let sendData = { extAppID: this.dec_token };
    this.read.AccountsLogin(sendData).subscribe({
      complete: () => { },
      next: (res: { status: string; }) => {
        if (res.status == 'YES') {
          this.is_verified='YES'
          this.auth.autoLogin(res)
        }
        if(res.status == 'NO'){
          this.is_verified='NO'
        }
      }
    });


  }



}
