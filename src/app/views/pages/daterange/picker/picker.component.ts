import { Component, OnInit, Output, EventEmitter, Input } from '@angular/core';
import { NgbDate, NgbCalendar, NgbDateParserFormatter, NgbDateStruct } from '@ng-bootstrap/ng-bootstrap';


@Component({
    selector: 'app-picker',
    templateUrl: './picker.component.html',
    styleUrls: ['./picker.component.scss']
})
export class PickerComponent implements OnInit {


    @Output() Daterange: EventEmitter<any> = new EventEmitter();
    @Input() start: any;
    @Input() end: any;
    @Input() placeholder: any;



    hoveredDate: NgbDate | null = null;
    fromDate: NgbDate | null;
    toDate: NgbDate | null;

    constructor(private calendar: NgbCalendar, public formatter: NgbDateParserFormatter) {


    }

    ngOnInit(): void {


        if (this.end) {
            let ss = this.convertStringToNgbDate(this.start)
            let ee = this.convertStringToNgbDate(this.end)
            this.fromDate = ss;
            this.toDate = ee;
        } else {

        }
    }


    convertStringToNgbDate(dateString: string): NgbDateStruct | any {
        try {
            const date: Date = new Date(dateString);
            const year: number = date.getFullYear();
            const month: number = date.getMonth() + 1; // JavaScript months are zero-based
            const day: number = date.getDate();
            const ngbDate: NgbDateStruct = { year, month, day };
            return ngbDate;
        } catch (error) {
            console.error('Error converting string to NgbDateStruct:', error);
            return null;
        }
    }

    onDateSelection(date: NgbDate) {
        if (!this.fromDate && !this.toDate) {
            this.fromDate = date;
        } else if (this.fromDate && !this.toDate && date && date.after(this.fromDate)) {
            this.toDate = date;
        } else {
            this.toDate = null;
            this.fromDate = date;
        }
        if (this.toDate && this.fromDate) {
            this.Daterange.emit({ start: this.fromDate, end: this.toDate });
        }
    }

    isHovered(date: NgbDate) {
        return this.fromDate && !this.toDate && this.hoveredDate && date.after(this.fromDate) && date.before(this.hoveredDate);
    }

    isInside(date: NgbDate) {
        return this.toDate && date.after(this.fromDate) && date.before(this.toDate);
    }

    isRange(date: NgbDate) {
        return date.equals(this.fromDate) || (this.toDate && date.equals(this.toDate)) || this.isInside(date) || this.isHovered(date);
    }

    validateInput(currentValue: NgbDate | null, input: string): NgbDate | null {
        const parsed = this.formatter.parse(input);
        return parsed && this.calendar.isValid(NgbDate.from(parsed)) ? NgbDate.from(parsed) : currentValue;
    }


}
