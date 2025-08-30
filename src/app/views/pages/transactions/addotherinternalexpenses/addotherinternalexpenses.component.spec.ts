import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddotherinternalexpensesComponent } from './addotherinternalexpenses.component';

describe('AddotherinternalexpensesComponent', () => {
  let component: AddotherinternalexpensesComponent;
  let fixture: ComponentFixture<AddotherinternalexpensesComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddotherinternalexpensesComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddotherinternalexpensesComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
