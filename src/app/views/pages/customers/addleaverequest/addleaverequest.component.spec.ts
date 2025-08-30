import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddleaverequestComponent } from './addleaverequest.component';

describe('AddleaverequestComponent', () => {
  let component: AddleaverequestComponent;
  let fixture: ComponentFixture<AddleaverequestComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddleaverequestComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddleaverequestComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
