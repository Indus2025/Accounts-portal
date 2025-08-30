import { Component, HostListener, OnInit, Inject, TemplateRef, ViewChild } from '@angular/core';
import { Subscription } from 'rxjs';
import { NgbModal } from '@ng-bootstrap/ng-bootstrap';
import { ReadService } from '../../../../_services/read.service';
import { MatDialogRef, MAT_DIALOG_DATA, MatDialog } from '@angular/material/dialog';
import { FormGroup, FormBuilder, Validators } from '@angular/forms';


@Component({
    selector: 'app-parameter',
    templateUrl: './parameter.component.html',
    styleUrls: ['./parameter.component.scss']
})
export class ParameterComponent implements OnInit {

    @ViewChild('smModal') smModal: any;
    private sub: Subscription = new Subscription();
    paramForm: FormGroup;
    next_page_reload: any = 'success'
    loader: boolean = false
    default_param: any = 'customer_profile'
    param_list: any = []
    param_list_bkp: any = []
    temp_list: any = []
    error_return: any = null
    total_percent: any = 0
    edit_item: any = {}
    column_names: any = []

    @HostListener('document:keydown', ['$event'])

    handleKeyboardEvent(event: KeyboardEvent) {
        if (event.ctrlKey && event.altKey && event.key === 'n') {
            event.preventDefault();
            this.openBasicModal(this.smModal)
        }
    }


    constructor(
        public read: ReadService,
        public mdialog: MatDialog,
        private formBuilder: FormBuilder,
        private modalService: NgbModal,
        private selRef: MatDialogRef<ParameterComponent>,
        @Inject(MAT_DIALOG_DATA) public data: any
    ) {

        this.default_param = this.data.param

    }

    ngOnInit(): void {

        this.paramData()

        this.paramForm = this.formBuilder.group({
            title: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(60)]],
            percent: ['', [Validators.required, Validators.minLength(1), Validators.maxLength(3)]],
        });

    }




    paramData() {
        this.loader = true;
        let sendData = {
            mode: 'get_param_data',
            param: this.default_param
        }
        this.read.SettingsAPI(sendData).subscribe({
            complete: () => { },
            next: (res) => {
                this.loader = false;
                if (res.status == 'success') {
                    this.param_list = res.list
                    this.param_list_bkp = res.list
                    this.column_names = res.options


                    this.param_list.forEach((element: any) => {
                        let param_obj: any = { title: element.title, score: element.score }
                        this.temp_list.push(param_obj)
                    });
                    this.findTotal()
                }
            }
        });
    }




    saveNow() {
        let sendData = { loop: JSON.stringify(this.temp_list), param: this.default_param, mode: 'save_parameter' }
        this.read.SettingsAPI(sendData).subscribe({
            complete: () => { this.loader = false; },
            next: res => {
                this.loader = false;
                if (res.status == 'success') {
                    this.closeNicely()
                }
            }
        });
    }


    openEdit(item: any) {
        this.edit_item = item
        this.formP?.['title'].patchValue(this.edit_item.title)
        this.formP?.['percent'].patchValue(this.edit_item.score)
        this.deleteItem(item)
        const modalRef = this.modalService.open(this.smModal, { size: 'md' }); modalRef.result.then(
            (result) => {
            },
            (reason) => {
            }
        );
    }

    openBasicModal(content: TemplateRef<any>) {
        this.modalService.open(content, {}).result.then((result) => {
            if (result == 'save') {
            }
        }).catch((res) => { });
    }


    get formP() {
        return this.paramForm.controls;
    }


    saveParam() {

        let title_key = this.formP?.['title'].value
        const exists = this.temp_list.some((obj: { title: any; }) => obj.title === title_key);
        if (!exists) {
            if (this.paramForm.invalid || this.formP?.['percent'].value > 100) {
                this.error_return = "invalid data provided";
                return
            }
            else {

                if (parseInt(this.total_percent) + parseInt(this.formP?.['percent'].value) <= 100) {

                    let param_obj: any = { title: this.formP?.['title'].value, score: this.formP?.['percent'].value }
                    this.temp_list.push(param_obj)
                    this.paramForm.reset()
                    this.error_return = null;
                    this.modalService.dismissAll()
                    this.findTotal()


                } else {
                    this.error_return = "Maximum percentage used"
                }
            }
        } else {
            this.error_return = "Maximum percentage used"
        }
    }

    findTotal() {
        this.total_percent = 0
        this.temp_list.forEach((element: any) => {
            this.total_percent = parseInt(this.total_percent) + parseInt(element.score)
        });
    }


    deleteItem(item: any) {
        let afterdel = this.temp_list.filter((param: { title: any; }) => param.title !== item.title);
        this.temp_list = afterdel
        this.findTotal()
    }



    closeNicely() {
        this.selRef.close(this.next_page_reload)
    }

    ngOnDestroy() { this.sub.unsubscribe(); }


}
