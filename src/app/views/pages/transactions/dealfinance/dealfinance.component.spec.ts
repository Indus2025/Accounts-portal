import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DealfinanceComponent } from './dealfinance.component';

describe('DealfinanceComponent', () => {
  let component: DealfinanceComponent;
  let fixture: ComponentFixture<DealfinanceComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DealfinanceComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(DealfinanceComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
