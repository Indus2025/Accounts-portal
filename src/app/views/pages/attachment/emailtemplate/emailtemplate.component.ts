import { Component, OnInit, Input } from '@angular/core';

@Component({
    selector: 'app-emailtemplate',
    templateUrl: './emailtemplate.component.html',
    styleUrls: ['./emailtemplate.component.scss']
})
export class EmailtemplateComponent implements OnInit {

    @Input() email_data: any;

    constructor() {

        console.log(this.email_data)

    }

    ngOnInit(): void {
    }

}
