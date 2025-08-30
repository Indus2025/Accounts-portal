import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OtherinternalexpensesComponent } from './otherinternalexpenses.component';

describe('OtherinternalexpensesComponent', () => {
  let component: OtherinternalexpensesComponent;
  let fixture: ComponentFixture<OtherinternalexpensesComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ OtherinternalexpensesComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(OtherinternalexpensesComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
