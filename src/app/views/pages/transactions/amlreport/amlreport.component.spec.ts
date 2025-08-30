import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AmlreportComponent } from './amlreport.component';

describe('AmlreportComponent', () => {
  let component: AmlreportComponent;
  let fixture: ComponentFixture<AmlreportComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AmlreportComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AmlreportComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
