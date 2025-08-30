import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ViewexternaluserComponent } from './viewexternaluser.component';

describe('ViewexternaluserComponent', () => {
  let component: ViewexternaluserComponent;
  let fixture: ComponentFixture<ViewexternaluserComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ViewexternaluserComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ViewexternaluserComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
