import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DuplicatecustomerComponent } from './duplicatecustomer.component';

describe('DuplicatecustomerComponent', () => {
  let component: DuplicatecustomerComponent;
  let fixture: ComponentFixture<DuplicatecustomerComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DuplicatecustomerComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(DuplicatecustomerComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
