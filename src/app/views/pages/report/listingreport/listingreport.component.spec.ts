import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ListingreportComponent } from './listingreport.component';

describe('ListingreportComponent', () => {
  let component: ListingreportComponent;
  let fixture: ComponentFixture<ListingreportComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ListingreportComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ListingreportComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
