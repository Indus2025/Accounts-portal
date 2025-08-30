import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ViewchequeComponent } from './viewcheque.component';

describe('ViewchequeComponent', () => {
  let component: ViewchequeComponent;
  let fixture: ComponentFixture<ViewchequeComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ViewchequeComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ViewchequeComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
