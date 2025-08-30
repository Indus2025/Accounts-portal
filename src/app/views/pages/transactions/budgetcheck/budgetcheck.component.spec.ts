import { ComponentFixture, TestBed } from '@angular/core/testing';

import { BudgetcheckComponent } from './budgetcheck.component';

describe('BudgetcheckComponent', () => {
  let component: BudgetcheckComponent;
  let fixture: ComponentFixture<BudgetcheckComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ BudgetcheckComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(BudgetcheckComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
