import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddinternaluserComponent } from './addinternaluser.component';

describe('AddinternaluserComponent', () => {
  let component: AddinternaluserComponent;
  let fixture: ComponentFixture<AddinternaluserComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddinternaluserComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddinternaluserComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
