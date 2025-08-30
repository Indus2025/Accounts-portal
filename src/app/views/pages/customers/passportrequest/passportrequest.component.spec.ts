import { ComponentFixture, TestBed } from '@angular/core/testing';

import { PassportrequestComponent } from './passportrequest.component';

describe('PassportrequestComponent', () => {
  let component: PassportrequestComponent;
  let fixture: ComponentFixture<PassportrequestComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ PassportrequestComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(PassportrequestComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
