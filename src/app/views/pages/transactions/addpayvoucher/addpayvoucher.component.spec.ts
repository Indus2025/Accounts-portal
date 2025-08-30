import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddpayvoucherComponent } from './addpayvoucher.component';

describe('AddpayvoucherComponent', () => {
  let component: AddpayvoucherComponent;
  let fixture: ComponentFixture<AddpayvoucherComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddpayvoucherComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddpayvoucherComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
