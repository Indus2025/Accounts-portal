import { ComponentFixture, TestBed } from '@angular/core/testing';

import { RecVoucherComponent } from './rec-voucher.component';

describe('RecVoucherComponent', () => {
  let component: RecVoucherComponent;
  let fixture: ComponentFixture<RecVoucherComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ RecVoucherComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(RecVoucherComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
