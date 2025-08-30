import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddrecvoucherComponent } from './addrecvoucher.component';

describe('AddrecvoucherComponent', () => {
  let component: AddrecvoucherComponent;
  let fixture: ComponentFixture<AddrecvoucherComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddrecvoucherComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddrecvoucherComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
