import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DealreportComponent } from './dealreport.component';

describe('DealreportComponent', () => {
  let component: DealreportComponent;
  let fixture: ComponentFixture<DealreportComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DealreportComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(DealreportComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
