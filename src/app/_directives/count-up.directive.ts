import { Directive, ElementRef, Input, OnInit, OnDestroy } from '@angular/core';

@Directive({
  selector: '[appCountUp]'
})
export class CountUpDirective implements OnInit, OnDestroy {
  @Input() countTo!: number;
  @Input() interval: number = 10;

  private count: number = 0;
  private intervalId: any;

  constructor(private el: ElementRef) {}

  ngOnInit(): void {
    const step = this.calculateStepSize(this.countTo);
    this.intervalId = setInterval(() => {
      this.count += step;
      if (this.count >= this.countTo) {
        this.count = this.countTo;
        clearInterval(this.intervalId);
      }
      this.el.nativeElement.innerText = this.formatNumber(this.count);
    }, this.interval);
  }

  ngOnDestroy(): void {
    if (this.intervalId) {
      clearInterval(this.intervalId);
    }
  }

  private calculateStepSize(target: number): number {
    if (target > 1000000) {
      return target / 500; // Adjust this divisor as needed
    } else if (target > 100000) {
      return target / 800; // Adjust this divisor as needed
    } else if (target > 10000) {
      return target / 1000; // Adjust this divisor as needed
    } else if (target > 1000) {
      return target / 1500; // Adjust this divisor as needed
    }
    return 1; // Default step size
  }

  private formatNumber(value: number): string {
    return value.toFixed(1).toLocaleString(); // Formats the number to 1 decimal place
  }
}
