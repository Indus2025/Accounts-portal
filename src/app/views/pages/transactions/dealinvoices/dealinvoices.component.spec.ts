import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DealinvoicesComponent } from './dealinvoices.component';

describe('DealinvoicesComponent', () => {
  let component: DealinvoicesComponent;
  let fixture: ComponentFixture<DealinvoicesComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DealinvoicesComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(DealinvoicesComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
