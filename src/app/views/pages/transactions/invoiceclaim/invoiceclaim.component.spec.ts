import { ComponentFixture, TestBed } from '@angular/core/testing';

import { InvoiceclaimComponent } from './invoiceclaim.component';

describe('InvoiceclaimComponent', () => {
  let component: InvoiceclaimComponent;
  let fixture: ComponentFixture<InvoiceclaimComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ InvoiceclaimComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(InvoiceclaimComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
