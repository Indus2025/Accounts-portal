import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddchequerequestComponent } from './addchequerequest.component';

describe('AddchequerequestComponent', () => {
  let component: AddchequerequestComponent;
  let fixture: ComponentFixture<AddchequerequestComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddchequerequestComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddchequerequestComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
