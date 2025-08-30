import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddexternaluserComponent } from './addexternaluser.component';

describe('AddexternaluserComponent', () => {
  let component: AddexternaluserComponent;
  let fixture: ComponentFixture<AddexternaluserComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddexternaluserComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddexternaluserComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
